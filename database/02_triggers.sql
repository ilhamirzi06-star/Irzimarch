USE db_manajemen_irzimart;

-- Hapus trigger lama yang fungsinya akan digantikan.
-- Trigger retur yang sudah berjalan sengaja dipertahankan.
DROP TRIGGER IF EXISTS trg_kartu_stok_masuk;
DROP TRIGGER IF EXISTS trg_penerimaan_masuk_stok;
DROP TRIGGER IF EXISTS trg_kartu_stok_keluar;
DROP TRIGGER IF EXISTS trg_penjualan_keluar_stok;
DROP TRIGGER IF EXISTS trg_validasi_detail_penjualan;

DELIMITER $$

-- Mencatat stok masuk setiap detail penerimaan berhasil ditambahkan.
CREATE TRIGGER trg_kartu_stok_masuk
AFTER INSERT ON detail_penerimaan
FOR EACH ROW
BEGIN
    DECLARE v_stok_terakhir INT DEFAULT 0;

    SELECT COALESCE(
        (
            SELECT stock
            FROM kartu_stok
            WHERE idbarang = NEW.barang_idbarang
            ORDER BY idkartu_stok DESC
            LIMIT 1
        ),
        0
    )
    INTO v_stok_terakhir;

    INSERT INTO kartu_stok (
        jenis_transaksi,
        masuk,
        keluar,
        stock,
        idtransaksi,
        idbarang
    )
    VALUES (
        'M',
        NEW.jumlah_terima,
        0,
        v_stok_terakhir + NEW.jumlah_terima,
        NEW.idpenerimaan,
        NEW.barang_idbarang
    );
END$$


-- Memastikan jumlah penjualan valid sebelum data disimpan.
CREATE TRIGGER trg_validasi_detail_penjualan
BEFORE INSERT ON detail_penjualan
FOR EACH ROW
BEGIN
    IF NEW.jumlah IS NULL OR NEW.jumlah <= 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Jumlah penjualan harus lebih dari 0';
    END IF;

    SET NEW.subtotal = NEW.harga_satuan * NEW.jumlah;
END$$


-- Mencatat stok keluar setiap detail penjualan berhasil ditambahkan.
CREATE TRIGGER trg_kartu_stok_keluar
AFTER INSERT ON detail_penjualan
FOR EACH ROW
BEGIN
    DECLARE v_stok_terakhir INT DEFAULT 0;

    SELECT COALESCE(
        (
            SELECT stock
            FROM kartu_stok
            WHERE idbarang = NEW.idbarang
            ORDER BY idkartu_stok DESC
            LIMIT 1
        ),
        0
    )
    INTO v_stok_terakhir;

    IF NEW.jumlah > v_stok_terakhir THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Stok tidak mencukupi untuk penjualan';
    END IF;

    INSERT INTO kartu_stok (
        jenis_transaksi,
        masuk,
        keluar,
        stock,
        idtransaksi,
        idbarang
    )
    VALUES (
        'K',
        0,
        NEW.jumlah,
        v_stok_terakhir - NEW.jumlah,
        NEW.penjualan_idpenjualan,
        NEW.idbarang
    );
END$$

DELIMITER ;

-- Catatan:
-- Trigger retur trg_retur_keluar_stok tidak dihapus atau diubah
-- karena pada database saat ini proses retur sudah tercatat di kartu stok.
