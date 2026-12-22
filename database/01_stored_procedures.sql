USE db_manajemen_irzimart;

DROP PROCEDURE IF EXISTS sp_buat_pengadaan;
DROP PROCEDURE IF EXISTS sp_tambah_detail_pengadaan;
DROP PROCEDURE IF EXISTS sp_buat_penerimaan;
DROP PROCEDURE IF EXISTS sp_tambah_detail_penerimaan;
DROP PROCEDURE IF EXISTS sp_laporan_penjualan;
DROP PROCEDURE IF EXISTS sp_laporan_pengadaan;
DROP PROCEDURE IF EXISTS sp_laporan_penerimaan;
DROP PROCEDURE IF EXISTS sp_aktifkan_margin_penjualan;
DROP PROCEDURE IF EXISTS sp_buat_penjualan;
DROP PROCEDURE IF EXISTS sp_tambah_detail_penjualan;

DELIMITER $$

CREATE PROCEDURE sp_buat_pengadaan(
    IN p_iduser INT,
    IN p_idvendor INT,
    OUT p_idpengadaan BIGINT
)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM `user` WHERE iduser = p_iduser
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'User tidak ditemukan';
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM vendor
        WHERE idvendor = p_idvendor AND status = 'A'
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Vendor tidak aktif atau tidak ditemukan';
    END IF;

    INSERT INTO pengadaan (
        user_iduser,
        status,
        vendor_idvendor,
        subtotal_nilai,
        ppn,
        total_nilai,
        approval_user_id,
        approval_timestamp,
        catatan_approval
    )
    VALUES (
        p_iduser,
        'P',
        p_idvendor,
        0,
        11,
        0,
        NULL,
        NULL,
        NULL
    );

    SET p_idpengadaan = LAST_INSERT_ID();
END$$


CREATE PROCEDURE sp_tambah_detail_pengadaan(
    IN p_idpengadaan BIGINT,
    IN p_idbarang INT,
    IN p_jumlah INT
)
BEGIN
    DECLARE v_harga DECIMAL(15,2) DEFAULT NULL;
    DECLARE v_subtotal DECIMAL(15,2) DEFAULT 0;
    DECLARE v_total_subtotal DECIMAL(15,2) DEFAULT 0;
    DECLARE v_nominal_ppn DECIMAL(15,2) DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF p_jumlah IS NULL OR p_jumlah <= 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Jumlah harus lebih dari 0';
    END IF;

    START TRANSACTION;

    SELECT harga
    INTO v_harga
    FROM barang
    WHERE idbarang = p_idbarang
      AND status = 1
    FOR UPDATE;

    IF v_harga IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Barang tidak aktif atau tidak ditemukan';
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM pengadaan
        WHERE idpengadaan = p_idpengadaan
          AND status <> 'S'
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Pengadaan tidak ditemukan atau sudah selesai';
    END IF;

    SET v_subtotal = fn_hitung_subtotal(v_harga, p_jumlah);

    INSERT INTO detail_pengadaan (
        harga_satuan,
        jumlah,
        sub_total,
        idbarang,
        idpengadaan
    )
    VALUES (
        v_harga,
        p_jumlah,
        v_subtotal,
        p_idbarang,
        p_idpengadaan
    );

    SELECT COALESCE(SUM(sub_total), 0)
    INTO v_total_subtotal
    FROM detail_pengadaan
    WHERE idpengadaan = p_idpengadaan;

    SET v_nominal_ppn = fn_hitung_ppn(v_total_subtotal);

    UPDATE pengadaan
    SET subtotal_nilai = v_total_subtotal,
        ppn = 11,
        total_nilai = v_total_subtotal + v_nominal_ppn
    WHERE idpengadaan = p_idpengadaan;

    COMMIT;
END$$


CREATE PROCEDURE sp_buat_penerimaan(
    IN p_idpengadaan BIGINT,
    IN p_iduser INT,
    OUT p_idpenerimaan BIGINT
)
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM pengadaan
        WHERE idpengadaan = p_idpengadaan
          AND status <> 'S'
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Pengadaan tidak tersedia untuk penerimaan';
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM `user` WHERE iduser = p_iduser
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'User penerima tidak ditemukan';
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM detail_pengadaan
        WHERE idpengadaan = p_idpengadaan
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Pengadaan belum memiliki detail barang';
    END IF;

    INSERT INTO penerimaan (
        status,
        idpengadaan,
        iduser
    )
    VALUES (
        'P',
        p_idpengadaan,
        p_iduser
    );

    SET p_idpenerimaan = LAST_INSERT_ID();
END$$


CREATE PROCEDURE sp_tambah_detail_penerimaan(
    IN p_idpenerimaan BIGINT,
    IN p_iddetail_pengadaan BIGINT,
    IN p_jumlah_terima INT
)
BEGIN
    DECLARE v_idpengadaan BIGINT DEFAULT NULL;
    DECLARE v_idbarang INT DEFAULT NULL;
    DECLARE v_harga DECIMAL(15,2) DEFAULT NULL;
    DECLARE v_jumlah_pesanan INT DEFAULT 0;
    DECLARE v_jumlah_diterima INT DEFAULT 0;
    DECLARE v_sisa INT DEFAULT 0;
    DECLARE v_belum_terpenuhi INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF p_jumlah_terima IS NULL OR p_jumlah_terima <= 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Jumlah diterima harus lebih dari 0';
    END IF;

    START TRANSACTION;

    SELECT idpengadaan
    INTO v_idpengadaan
    FROM penerimaan
    WHERE idpenerimaan = p_idpenerimaan
    FOR UPDATE;

    IF v_idpengadaan IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Penerimaan tidak ditemukan';
    END IF;

    SELECT idbarang, harga_satuan, jumlah
    INTO v_idbarang, v_harga, v_jumlah_pesanan
    FROM detail_pengadaan
    WHERE iddetail_pengadaan = p_iddetail_pengadaan
      AND idpengadaan = v_idpengadaan
    FOR UPDATE;

    IF v_idbarang IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Detail bukan bagian dari pengadaan ini';
    END IF;

    SELECT COALESCE(SUM(dp.jumlah_terima), 0)
    INTO v_jumlah_diterima
    FROM detail_penerimaan AS dp
    INNER JOIN penerimaan AS p
        ON p.idpenerimaan = dp.idpenerimaan
    WHERE p.idpengadaan = v_idpengadaan
      AND dp.iddetail_pengadaan = p_iddetail_pengadaan;

    SET v_sisa = v_jumlah_pesanan - v_jumlah_diterima;

    IF p_jumlah_terima > v_sisa THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Jumlah diterima melebihi sisa pesanan';
    END IF;

    INSERT INTO detail_penerimaan (
        idpenerimaan,
        iddetail_pengadaan,
        barang_idbarang,
        jumlah_terima,
        harga_satuan_terima,
        sub_total_terima
    )
    VALUES (
        p_idpenerimaan,
        p_iddetail_pengadaan,
        v_idbarang,
        p_jumlah_terima,
        v_harga,
        fn_hitung_subtotal(v_harga, p_jumlah_terima)
    );

    SELECT COUNT(*)
    INTO v_belum_terpenuhi
    FROM detail_pengadaan AS d
    WHERE d.idpengadaan = v_idpengadaan
      AND d.jumlah > (
          SELECT COALESCE(SUM(x.jumlah_terima), 0)
          FROM detail_penerimaan AS x
          INNER JOIN penerimaan AS px
              ON px.idpenerimaan = x.idpenerimaan
          WHERE px.idpengadaan = v_idpengadaan
            AND x.iddetail_pengadaan = d.iddetail_pengadaan
      );

    IF v_belum_terpenuhi = 0 THEN
        UPDATE pengadaan
        SET status = 'S'
        WHERE idpengadaan = v_idpengadaan;

        UPDATE penerimaan
        SET status = 'S'
        WHERE idpengadaan = v_idpengadaan;
    ELSE
        UPDATE pengadaan
        SET status = 'P'
        WHERE idpengadaan = v_idpengadaan;

        UPDATE penerimaan
        SET status = 'P'
        WHERE idpengadaan = v_idpengadaan;
    END IF;

    COMMIT;
END$$


CREATE PROCEDURE sp_laporan_penjualan(
    IN p_tanggal_awal DATE,
    IN p_tanggal_akhir DATE
)
BEGIN
    SELECT *
    FROM vw_penjualan
    WHERE DATE(created_at) BETWEEN p_tanggal_awal AND p_tanggal_akhir
    ORDER BY created_at;
END$$


CREATE PROCEDURE sp_laporan_pengadaan(
    IN p_tanggal_awal DATE,
    IN p_tanggal_akhir DATE
)
BEGIN
    SELECT *
    FROM vw_pengadaan
    WHERE DATE(`timestamp`) BETWEEN p_tanggal_awal AND p_tanggal_akhir
    ORDER BY `timestamp`;
END$$


CREATE PROCEDURE sp_laporan_penerimaan(
    IN p_tanggal_awal DATE,
    IN p_tanggal_akhir DATE
)
BEGIN
    SELECT *
    FROM vw_penerimaan
    WHERE DATE(created_at) BETWEEN p_tanggal_awal AND p_tanggal_akhir
    ORDER BY created_at;
END$$


CREATE PROCEDURE sp_aktifkan_margin_penjualan(
    IN p_idmargin_penjualan INT
)
BEGIN
    DECLARE v_jumlah INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT COUNT(*)
    INTO v_jumlah
    FROM margin_penjualan
    WHERE idmargin_penjualan = p_idmargin_penjualan
    FOR UPDATE;

    IF v_jumlah = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'ID margin tidak ditemukan';
    END IF;

    UPDATE margin_penjualan
    SET status = 0;

    UPDATE margin_penjualan
    SET status = 1
    WHERE idmargin_penjualan = p_idmargin_penjualan;

    COMMIT;

    SELECT *
    FROM vw_margin_penjualan_aktif;
END$$


CREATE PROCEDURE sp_buat_penjualan(
    IN p_iduser INT
)
BEGIN
    DECLARE v_jumlah_margin INT DEFAULT 0;
    DECLARE v_idmargin INT DEFAULT NULL;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    IF NOT EXISTS (
        SELECT 1 FROM `user` WHERE iduser = p_iduser
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'User tidak ditemukan';
    END IF;

    SELECT COUNT(*), MAX(idmargin_penjualan)
    INTO v_jumlah_margin, v_idmargin
    FROM margin_penjualan
    WHERE status = 1;

    IF v_jumlah_margin <> 1 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Harus ada tepat satu margin aktif';
    END IF;

    INSERT INTO penjualan (
        subtotal_nilai,
        ppn,
        total_nilai,
        iduser,
        idmargin_penjualan
    )
    VALUES (
        0,
        11,
        0,
        p_iduser,
        v_idmargin
    );

    COMMIT;

    SELECT *
    FROM vw_penjualan
    WHERE idpenjualan = LAST_INSERT_ID();
END$$


CREATE PROCEDURE sp_tambah_detail_penjualan(
    IN p_idpenjualan INT,
    IN p_idbarang INT,
    IN p_jumlah INT
)
BEGIN
    DECLARE v_idmargin INT DEFAULT NULL;
    DECLARE v_harga DECIMAL(15,2) DEFAULT NULL;
    DECLARE v_stok INT DEFAULT 0;
    DECLARE v_subtotal_detail DECIMAL(15,2) DEFAULT 0;
    DECLARE v_subtotal DECIMAL(15,2) DEFAULT 0;
    DECLARE v_nominal_ppn DECIMAL(15,2) DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF p_jumlah IS NULL OR p_jumlah <= 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Jumlah harus lebih dari 0';
    END IF;

    START TRANSACTION;

    SELECT idmargin_penjualan
    INTO v_idmargin
    FROM penjualan
    WHERE idpenjualan = p_idpenjualan
    FOR UPDATE;

    IF v_idmargin IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Transaksi penjualan tidak ditemukan';
    END IF;

    SELECT COALESCE(
        (
            SELECT stock
            FROM kartu_stok
            WHERE idbarang = p_idbarang
            ORDER BY idkartu_stok DESC
            LIMIT 1
        ),
        0
    )
    INTO v_stok;

    IF p_jumlah > v_stok THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Stok barang tidak mencukupi';
    END IF;

    SET v_harga = fn_harga_jual(p_idbarang, v_idmargin);
    SET v_subtotal_detail = fn_hitung_subtotal(v_harga, p_jumlah);

    INSERT INTO detail_penjualan (
        harga_satuan,
        jumlah,
        subtotal,
        penjualan_idpenjualan,
        idbarang
    )
    VALUES (
        v_harga,
        p_jumlah,
        v_subtotal_detail,
        p_idpenjualan,
        p_idbarang
    );

    SELECT COALESCE(SUM(subtotal), 0)
    INTO v_subtotal
    FROM detail_penjualan
    WHERE penjualan_idpenjualan = p_idpenjualan;

    SET v_nominal_ppn = fn_hitung_ppn(v_subtotal);

    UPDATE penjualan
    SET subtotal_nilai = v_subtotal,
        ppn = 11,
        total_nilai = v_subtotal + v_nominal_ppn
    WHERE idpenjualan = p_idpenjualan;

    COMMIT;
END$$

DELIMITER ;
