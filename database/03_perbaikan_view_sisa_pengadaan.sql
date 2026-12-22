USE db_manajemen_irzimart;
CREATE OR REPLACE VIEW vw_sisa_pengadaan AS
SELECT dp.iddetail_pengadaan, dp.idpengadaan, p.`timestamp` AS tanggal_pengadaan, p.status AS status_pengadaan,
       p.vendor_idvendor, v.nama_vendor, dp.idbarang, b.nama AS nama_barang, b.idsatuan, s.nama_satuan,
       dp.harga_satuan, dp.jumlah AS jumlah_pesanan, dp.sub_total,
       COALESCE(terima.jumlah_diterima,0) AS jumlah_diterima,
       (dp.jumlah-COALESCE(terima.jumlah_diterima,0)) AS sisa_pesanan
FROM detail_pengadaan dp
JOIN pengadaan p ON p.idpengadaan=dp.idpengadaan
JOIN vendor v ON v.idvendor=p.vendor_idvendor
JOIN barang b ON b.idbarang=dp.idbarang
JOIN satuan s ON s.idsatuan=b.idsatuan
LEFT JOIN (
  SELECT d.iddetail_pengadaan,SUM(d.jumlah_terima) AS jumlah_diterima
  FROM detail_penerimaan d
  GROUP BY d.iddetail_pengadaan
) terima ON terima.iddetail_pengadaan=dp.iddetail_pengadaan;
