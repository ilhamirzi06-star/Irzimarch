IRZIMART - PATCH FINAL UNTUK RESPONSİ PROJECT
=============================================

Folder ini adalah project Irzimarth yang dikirim pengguna, dengan perbaikan
terbatas pada modul transaksi dan SQL pendukung. Struktur folder, layout,
CSS utama, login, master data, dan modul lain dipertahankan.

PENTING:
- Jangan DROP DATABASE.
- Jangan DROP TABLE.
- Jangan menghapus data transaksi.
- Buat backup database melalui HeidiSQL sebelum menjalankan SQL.
- File SQL di folder database mengganti Function, Stored Procedure,
  dan trigger penerimaan/penjualan yang disebutkan di dalam script.

URUTAN MENJALANKAN SQL DI HEIDISQL
----------------------------------
Pilih database db_manajemen_irzimart, lalu jalankan satu file setiap kali:

1. database/00_functions.sql
2. database/03_perbaikan_view_sisa_pengadaan.sql
3. database/01_stored_procedures.sql
4. database/02_triggers.sql
5. database/04_verifikasi_demo.sql

Kenapa urutannya demikian:
- Function dibuat sebelum Stored Procedure memanggilnya.
- View sisa pengadaan diperbarui agar penerimaan parsial ikut mengurangi sisa.
- Stored Procedure dibuat setelah Function dan View tersedia.
- Trigger dibuat terakhir agar pencatatan kartu stok menggunakan trigger yang baru.

OBJEK DATABASE YANG DITUJU
--------------------------
Function:
- fn_hitung_subtotal
- fn_hitung_ppn
- fn_harga_jual

Stored Procedure:
- sp_buat_pengadaan
- sp_tambah_detail_pengadaan
- sp_buat_penerimaan
- sp_tambah_detail_penerimaan
- sp_laporan_penjualan
- sp_laporan_pengadaan
- sp_laporan_penerimaan
- sp_aktifkan_margin_penjualan
- sp_buat_penjualan
- sp_tambah_detail_penjualan

Trigger:
- trg_kartu_stok_masuk (AFTER INSERT detail_penerimaan)
- trg_validasi_detail_penjualan (BEFORE INSERT detail_penjualan)
- trg_kartu_stok_keluar (AFTER INSERT detail_penjualan)
- trg_retur_keluar_stok (trigger retur yang sudah ada; dipertahankan)

CATATAN TRIGGER RETUR:
Script 02 tidak menghapus trg_retur_keluar_stok karena trigger tersebut sudah
berjalan pada database pengguna dan retur telah tercatat pada kartu stok.
Script hanya mengganti trigger penerimaan dan penjualan lama agar tidak
terjadi pencatatan ganda.

ALUR DEMO
---------
1. Buat pengadaan.
2. Pada halaman detail pengadaan, tambahkan barang pertama.
3. Tambahkan barang kedua pada pengadaan yang sama.
4. Periksa subtotal dan total.
5. Buka Penerimaan. Pengadaan dengan sisa barang harus muncul tanpa approval.
6. Buat penerimaan dan terima sebagian jumlah barang.
7. Periksa vw_sisa_pengadaan dan vw_kartu_stok.
8. Terima sisa barang sampai seluruh kuantitas terpenuhi.
9. Status pengadaan berubah menjadi Selesai.
10. Buat penjualan dan tambahkan detail barang. Pastikan stok cukup.
11. Periksa vw_kartu_stok untuk pergerakan masuk dan keluar.

CATATAN PENTING
---------------
- Status pengadaan 'P' berarti masih diproses dan dapat diterima.
- Status pengadaan 'S' berarti seluruh kuantitas sudah diterima.
- Pengadaan lama berstatus selain 'S' tetap dapat diproses penerimaannya.
- Penerimaan parsial dihitung berdasarkan jumlah aktual pada detail_penerimaan,
  tanpa bergantung pada status penerimaan.
- Project menggunakan database db_manajemen_irzimart dan base URL /Irzimarth.
- Uji runtime tetap harus dilakukan di Laragon karena paket ini tidak dapat
  tersambung ke server MySQL lokal pengguna dari lingkungan pembuatan.


Sayang, aku sudah cocokkan dengan file SQL IrziMart yang pernah kamu unggah. Berikut rekap objek database beserta fungsi masing-masing untuk bahan responsi.

# **CHEAT SHEET OBJEK DATABASE IRZIMART**

# **3**

**Function**

FC

# **10**

**Stored Procedure**

SP

# **3**

**Trigger**

TR

Total: 16 objek berdasarkan script Function dan Stored Procedure serta tiga Trigger yang ditemukan dalam SQL dump. Jadi, bukan 4 Trigger seperti target pembahasan sebelumnya.

## **A. FUNCTION (FC) — 3 Function**

Function digunakan untuk melakukan perhitungan dan mengembalikan sebuah nilai (`RETURN`).

| No.  | Nama Function        | Kegunaan                                                             |
| ---- | -------------------- | -------------------------------------------------------------------- |
| FC 1 | `fn_hitung_subtotal` | Menghitung subtotal dari harga satuan dikali jumlah barang.          |
| FC 2 | `fn_hitung_ppn`      | Menghitung nominal PPN berdasarkan subtotal dan persentase PPN.      |
| FC 3 | `fn_harga_jual`      | Menghitung harga jual berdasarkan harga dasar dan margin keuntungan. |

**Contoh pemanggilan:**

```
SELECT fn_hitung_subtotal(19000, 3);
SELECT fn_hitung_ppn(100000, 11);
SELECT fn_harga_jual(19000, 10);
```

Sumber: `03_FUNCTION_IRZIMART.sql`.&#x20;

## **B. STORED PROCEDURE (SP) — 10 Stored Procedure**

Stored Procedure merupakan sekumpulan perintah SQL yang disimpan di database dan dipanggil menggunakan `CALL`.

| No.   | Nama Stored Procedure          | Kegunaan                                                                            |
| ----- | ------------------------------ | ----------------------------------------------------------------------------------- |
| SP 1  | `sp_buat_pengadaan`            | Membuat header transaksi pengadaan baru.                                            |
| SP 2  | `sp_tambah_detail_pengadaan`   | Menambahkan barang ke pengadaan dan memperbarui subtotal serta total.               |
| SP 3  | `sp_buat_penerimaan`           | Membuat header penerimaan berdasarkan pengadaan.                                    |
| SP 4  | `sp_tambah_detail_penerimaan`  | Menambahkan barang yang diterima, memvalidasi sisa pesanan, dan memperbarui status. |
| SP 5  | `sp_laporan_penjualan`         | Menampilkan laporan penjualan berdasarkan rentang tanggal.                          |
| SP 6  | `sp_laporan_pengadaan`         | Menampilkan laporan pengadaan berdasarkan rentang tanggal.                          |
| SP 7  | `sp_laporan_penerimaan`        | Menampilkan laporan penerimaan berdasarkan rentang tanggal.                         |
| SP 8  | `sp_aktifkan_margin_penjualan` | Mengaktifkan margin penjualan yang dipilih dan menonaktifkan margin lainnya.        |
| SP 9  | `sp_buat_penjualan`            | Membuat transaksi induk penjualan dengan margin aktif.                              |
| SP 10 | `sp_tambah_detail_penjualan`   | Menambahkan barang terjual, memeriksa stok, menghitung harga jual, PPN, dan total.  |

**Contoh pemanggilan:**

```
CALL sp_buat_pengadaan(1, 2, @new_po);

CALL sp_tambah_detail_pengadaan(1, 2, 5);

CALL sp_laporan_penjualan('2026-11-01', '2026-11-30');
```

Sumber: `IrziMart_10_Stored_Procedures.sql`.&#x20;

## **C. TRIGGER — 3 Trigger**

Trigger merupakan program SQL yang berjalan otomatis ketika terjadi event tertentu pada tabel.

| No.  | Nama Trigger                    | Event                              | Kegunaan                                                                     |
| ---- | ------------------------------- | ---------------------------------- | ---------------------------------------------------------------------------- |
| TR 1 | `trg_kartu_stok_masuk`          | AFTER INSERT — `detail_penerimaan` | Mencatat barang masuk dan memperbarui saldo stok.                            |
| TR 2 | `trg_kartu_stok_keluar`         | AFTER INSERT — `detail_penjualan`  | Mencatat barang keluar dan mengurangi saldo stok.                            |
| TR 3 | `trg_validasi_detail_penjualan` | BEFORE INSERT — `detail_penjualan` | Memvalidasi jumlah dan menghitung subtotal detail penjualan secara otomatis. |

**Cara kerja masing-masing:**

1. **TR 1 — Kartu Stok Masuk:** Ketika barang diterima dan detail penerimaan disimpan, trigger otomatis menambahkan catatan barang masuk (`M`) ke `kartu_stok`.
2. **TR 2 — Kartu Stok Keluar:** Ketika detail penjualan dimasukkan, trigger otomatis mencatat barang keluar (`K`) dan menghitung saldo stok terbaru.
3. **TR 3 — Validasi Penjualan:** Sebelum detail penjualan disimpan, trigger memeriksa jumlah barang dan mengatur subtotal berdasarkan harga satuan dikali jumlah.

Sumber: SQL dump `db irzimart.sql`.&#x20;

## **D. Cara menemukan objek di VS Code / phpMyAdmin**

| Objek   | File SQL                                                                    | Ctrl + F           |
| ------- | --------------------------------------------------------------------------- | ------------------ |
| FC 1–3  | `03_FUNCTION_IRZIMART.sql`                                                  | `CREATE FUNCTION`  |
| SP 1–10 | `01_STORED_PROCEDURE_IRZIMART.sql` atau `IrziMart_10_Stored_Procedures.sql` | `CREATE PROCEDURE` |
| TR 1–3  | `db irzimart.sql`                                                           | `CREATE TRIGGER`   |

Untuk melihat daftar objek yang terpasang di MySQL:

```
SHOW FUNCTION STATUS
WHERE Db = 'db_manajemen_irzimart';

SHOW PROCEDURE STATUS
WHERE Db = 'db_manajemen_irzimart';

SHOW TRIGGERS
FROM db_manajemen_irzimart;
```

## **E. Hafalan untuk menjawab dosen**

- **FC 1:** Menghitung subtotal barang.
- **FC 2:** Menghitung nominal PPN.
- **FC 3:** Menghitung harga jual berdasarkan margin.
- **SP 1–4:** Menangani proses pengadaan dan penerimaan.
- **SP 5–7:** Menghasilkan laporan transaksi.
- **SP 8:** Mengelola margin penjualan aktif.
- **SP 9–10:** Menangani transaksi penjualan.
- **TR 1:** Mencatat barang masuk.
- **TR 2:** Mencatat barang keluar.
- **TR 3:** Memvalidasi detail penjualan.

**Kalimat singkat saat ditanya dosen:**

"Pada database IrziMart terdapat 3 Function, 10 Stored Procedure, dan 3 Trigger. Function digunakan untuk perhitungan, Stored Procedure untuk menjalankan proses transaksi dan laporan, sedangkan Trigger untuk menjalankan proses otomatis ketika terjadi perubahan data pada tabel, terutama pencatatan kartu stok."

**Catatan penting:** SQL dump yang ditemukan hanya memperlihatkan satu Function (`fn_hitung_ppn`) dan tiga Trigger. Tiga Function merupakan isi script Function terpisah. Karena itu, sebelum responsi, pastikan ketiga Function sudah benar-benar terpasang di database aktif menggunakan perintah `SHOW FUNCTION STATUS`.