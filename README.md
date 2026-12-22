# IrziMart - Final Project (PHP Native + MySQLi)

## Instalasi
1. Ekstrak folder `Irzimarth` ke `C:\laragon\www\Irzimarth`.
2. Pastikan database `db_manajemen_irzimart` sudah diimpor dari dump database yang disediakan dosen/project.
3. Jalankan `database/00_functions.sql`, kemudian `database/01_stored_procedures.sql`, lalu `database/02_triggers.sql` di phpMyAdmin.
4. Sesuaikan kredensial MySQL pada `config/database.php`.
5. Buka `http://localhost/Irzimarth/`.

## Aturan proses
- Pengadaan dibuat sebagai header lebih dahulu, status awal `P`, tanpa approval.
- Setelah header dibuat, beberapa detail barang dapat ditambahkan pada pengadaan yang sama.
- Harga pengadaan diambil dari `barang.harga`; subtotal detail memakai `fn_hitung_subtotal`; PPN tetap 11%.
- Pengadaan berstatus `P` langsung muncul pada pilihan penerimaan jika masih ada sisa pesanan.
- Penerimaan dibuat sebagai header terlebih dahulu. Detail dapat diterima parsial berkali-kali.
- Pengadaan berubah menjadi `S` hanya jika semua kuantitas pada semua detail telah diterima.
- `trg_kartu_stok_masuk` mencatat barang masuk setelah insert detail penerimaan.
- Penjualan dibuat sebagai header terlebih dahulu. Satu margin aktif dipasang pada header; harga jual dihitung dengan `fn_harga_jual`.
- `trg_kartu_stok_keluar` mencatat barang keluar setelah insert detail penjualan.
- `sp_aktifkan_margin_penjualan` memastikan hanya satu margin aktif.

## Objek database yang dipakai
- 10 Stored Procedure
- 3 Function
- 3 Trigger

## Catatan
File SQL dirancang untuk MySQL 8.0.30 dan skema IrziMart yang disertakan. Jalankan di database salinan/demo terlebih dahulu. Backup database sebelum menjalankan ulang skrip karena skrip menghapus lalu membuat ulang routine/trigger terkait.
