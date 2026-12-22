USE db_manajemen_irzimart;

DROP FUNCTION IF EXISTS fn_harga_jual;
DROP FUNCTION IF EXISTS fn_hitung_subtotal;
DROP FUNCTION IF EXISTS fn_hitung_ppn;

DELIMITER $$

CREATE FUNCTION fn_hitung_subtotal(
    p_harga_satuan DECIMAL(15,2),
    p_jumlah INT
)
RETURNS DECIMAL(15,2)
DETERMINISTIC
NO SQL
BEGIN
    IF p_harga_satuan IS NULL OR p_harga_satuan < 0
       OR p_jumlah IS NULL OR p_jumlah <= 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Harga dan jumlah harus valid';
    END IF;

    RETURN p_harga_satuan * p_jumlah;
END$$

CREATE FUNCTION fn_hitung_ppn(
    p_subtotal DECIMAL(15,2)
)
RETURNS DECIMAL(15,2)
DETERMINISTIC
NO SQL
BEGIN
    RETURN ROUND(COALESCE(p_subtotal, 0) * 11 / 100);
END$$

CREATE FUNCTION fn_harga_jual(
    p_idbarang INT,
    p_idmargin_penjualan INT
)
RETURNS DECIMAL(15,2)
READS SQL DATA
BEGIN
    DECLARE v_harga DECIMAL(15,2) DEFAULT NULL;
    DECLARE v_persen DECIMAL(5,2) DEFAULT NULL;

    SELECT b.harga, m.persen
    INTO v_harga, v_persen
    FROM barang AS b
    INNER JOIN margin_penjualan AS m
        ON m.idmargin_penjualan = p_idmargin_penjualan
    WHERE b.idbarang = p_idbarang
      AND b.status = 1
    LIMIT 1;

    IF v_harga IS NULL OR v_persen IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Barang atau margin tidak ditemukan';
    END IF;

    RETURN ROUND(v_harga * (1 + (v_persen / 100)));
END$$

DELIMITER ;
