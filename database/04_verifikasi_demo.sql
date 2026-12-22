USE db_manajemen_irzimart;

-- =====================================================
-- A. VERIFIKASI 10 STORED PROCEDURE
-- =====================================================

SELECT ROUTINE_NAME, ROUTINE_TYPE
FROM INFORMATION_SCHEMA.ROUTINES
WHERE ROUTINE_SCHEMA = DATABASE()
  AND ROUTINE_TYPE = 'PROCEDURE'
ORDER BY ROUTINE_NAME;


-- =====================================================
-- B. VERIFIKASI 3 FUNCTION
-- =====================================================

SELECT ROUTINE_NAME, ROUTINE_TYPE
FROM INFORMATION_SCHEMA.ROUTINES
WHERE ROUTINE_SCHEMA = DATABASE()
  AND ROUTINE_TYPE = 'FUNCTION'
ORDER BY ROUTINE_NAME;


-- =====================================================
-- C. VERIFIKASI 4 TRIGGER
-- =====================================================

SELECT
    TRIGGER_NAME,
    EVENT_MANIPULATION,
    EVENT_OBJECT_TABLE,
    ACTION_TIMING
FROM INFORMATION_SCHEMA.TRIGGERS
WHERE TRIGGER_SCHEMA = DATABASE()
ORDER BY TRIGGER_NAME;


-- =====================================================
-- D. MEMASTIKAN SATU MARGIN AKTIF
-- =====================================================

SELECT *
FROM vw_margin_penjualan_aktif;


-- =====================================================
-- E. CONTOH PENGADAAN DENGAN BEBERAPA BARANG
-- Gunakan ID user, vendor, dan barang yang valid.
-- =====================================================

-- SET @id_pengadaan = 0;
-- CALL sp_buat_pengadaan(9, 4, @id_pengadaan);
-- SELECT @id_pengadaan AS id_pengadaan_baru;
--
-- CALL sp_tambah_detail_pengadaan(@id_pengadaan, 2, 10);
-- CALL sp_tambah_detail_pengadaan(@id_pengadaan, 4, 5);
--
-- SELECT *
-- FROM vw_pengadaan
-- WHERE idpengadaan = @id_pengadaan;
--
-- SELECT *
-- FROM vw_detail_pengadaan
-- WHERE idpengadaan = @id_pengadaan;


-- =====================================================
-- F. CONTOH PENERIMAAN PARSIAL
-- =====================================================

-- SET @id_penerimaan = 0;
-- CALL sp_buat_penerimaan(@id_pengadaan, 9, @id_penerimaan);
-- SELECT @id_penerimaan AS id_penerimaan_baru;
--
-- Ganti ID_DETAIL_PENGADAAN dengan ID detail yang benar.
-- CALL sp_tambah_detail_penerimaan(@id_penerimaan, 1, 3);
--
-- SELECT *
-- FROM vw_sisa_pengadaan
-- WHERE idpengadaan = @id_pengadaan;
--
-- SELECT *
-- FROM vw_kartu_stok
-- ORDER BY idkartu_stok DESC
-- LIMIT 10;


-- =====================================================
-- G. CONTOH PENJUALAN
-- Pastikan stok cukup dan tepat satu margin aktif.
-- =====================================================

-- CALL sp_buat_penjualan(9);
-- Hasil prosedur menampilkan data penjualan yang baru dibuat.
--
-- Ganti ID_PENJUALAN dengan ID hasil prosedur.
-- CALL sp_tambah_detail_penjualan(1, 2, 1);
--
-- SELECT *
-- FROM vw_penjualan
-- ORDER BY idpenjualan DESC;
--
-- SELECT *
-- FROM vw_detail_penjualan
-- ORDER BY iddetail_penjualan DESC;
--
-- SELECT *
-- FROM vw_kartu_stok
-- ORDER BY idkartu_stok DESC
-- LIMIT 10;
