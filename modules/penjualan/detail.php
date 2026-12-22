<?php
session_start();

require_once __DIR__ . '/../../config/Database.php';

// ==========================================
// 1. VALIDASI LOGIN DAN HAK AKSES
// ==========================================

if (!isset($_SESSION['user']['iduser'])) {
    header('Location: ../../login.php');
    exit;
}

$role = $_SESSION['user']['role'] ?? '';

$allowedRoles = [
    'Administrator',
    'Master Admin',
    'Kasir / Staf Penjualan',
    'Manajer Gudang',
    'Auditor'
];

if (!in_array($role, $allowedRoles, true)) {
    http_response_code(403);
    exit('Akses ditolak.');
}

// ==========================================
// 2. VALIDASI ID PENJUALAN
// ==========================================

$idPenjualan = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$idPenjualan || $idPenjualan < 1) {
    header('Location: index.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ==========================================
// 3. KONEKSI DATABASE
// ==========================================

$database = new Database();
$conn = $database->connect();

// ==========================================
// 4. MENGAMBIL DATA PENJUALAN DARI VIEW
// ==========================================

$statement = $conn->prepare(
    'SELECT * FROM vw_penjualan WHERE idpenjualan = ?'
);

$statement->bind_param('i', $idPenjualan);
$statement->execute();

$penjualan = $statement->get_result()->fetch_assoc();

$statement->close();

if (!$penjualan) {
    http_response_code(404);
    exit('Penjualan tidak ditemukan.');
}

// Status transaksi diambil melalui view khusus agar transaksi selesai terkunci.
$statusStatement = $conn->prepare(
    'SELECT status FROM vw_status_penjualan WHERE idpenjualan = ?'
);
$statusStatement->bind_param('i', $idPenjualan);
$statusStatement->execute();
$statusPenjualan = $statusStatement->get_result()->fetch_assoc();
$statusStatement->close();

if (!$statusPenjualan) {
    http_response_code(404);
    exit('Status penjualan tidak ditemukan. Jalankan file migrasi database terlebih dahulu.');
}

$status = $statusPenjualan['status'];
$transaksiProses = ($status === 'P');

// ==========================================
// 5. MENGAMBIL DETAIL PENJUALAN DARI VIEW
// ==========================================

$statement = $conn->prepare(
    'SELECT * FROM vw_detail_penjualan
     WHERE penjualan_idpenjualan = ?
     ORDER BY iddetail_penjualan'
);

$statement->bind_param('i', $idPenjualan);
$statement->execute();

$detailPenjualan = $statement->get_result();

$statement->close();

// ==========================================
// 6. MENGAMBIL MASTER BARANG DAN STOK DARI VIEW
// ==========================================

$barangResult = $conn->query(
    "SELECT *
     FROM (
         SELECT
             b.idbarang,
             b.nama,
             b.harga,
             b.nama_satuan,
             b.status,
             COALESCE(
                 (
                     SELECT ks.stock
                     FROM vw_kartu_stok ks
                     WHERE ks.idbarang = b.idbarang
                     ORDER BY ks.idkartu_stok DESC
                     LIMIT 1
                 ),
                 0
             ) AS stok_tersedia
         FROM vw_barang b
         WHERE b.status = 1
     ) AS barang_aktif
     WHERE stok_tersedia > 0
     ORDER BY nama"
);

if (!$barangResult) {
    die('Gagal mengambil data barang: ' . $conn->error);
}

// ==========================================
// 7. FUNGSI BANTUAN
// ==========================================

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function rupiah($value)
{
    return 'Rp ' . number_format((float) $value, 0, ',', '.');
}

$nominalPpn = round((float) $penjualan['subtotal_nilai'] * 11 / 100);

// ==========================================
// 8. LAYOUT HALAMAN
// ==========================================

require_once __DIR__ . '/../../classes/AppLayout.php';

$layout = new AppLayout('penjualan');

$layout->renderStart(
    'Detail Penjualan #' . $idPenjualan,
    'Harga jual dihitung menggunakan margin aktif yang tersimpan pada transaksi.'
);
?>

<?php if (isset($_SESSION['flash_success'])): ?>

    <div class="alert alert-success">
        <?= e($_SESSION['flash_success']); ?>
        <?php unset($_SESSION['flash_success']); ?>
    </div>

<?php endif; ?>

<?php if (isset($_SESSION['flash_error'])): ?>

    <div class="alert alert-danger">
        <?= e($_SESSION['flash_error']); ?>
        <?php unset($_SESSION['flash_error']); ?>
    </div>

<?php endif; ?>

<!-- RINGKASAN PENJUALAN -->

<div class="card mb-3">
    <div class="card-body d-flex flex-wrap gap-4">

        <div>
            <small class="text-muted">Tanggal</small>
            <div>
                <?= e($penjualan['created_at']); ?>
            </div>
        </div>

        <div>
            <small class="text-muted">Status</small>
            <div>
                <?php if ($transaksiProses): ?>
                    <span class="badge bg-warning text-dark">Dalam Proses</span>
                <?php else: ?>
                    <span class="badge bg-success">Selesai</span>
                <?php endif; ?>
            </div>
        </div>

        <div>
            <small class="text-muted">Kasir</small>
            <div>
                <?= e($penjualan['username']); ?>
            </div>
        </div>

        <div>
            <small class="text-muted">Margin</small>
            <div>
                <?= e($penjualan['margin_persen']); ?>%
            </div>
        </div>

        <div>
            <small class="text-muted">Subtotal</small>
            <div>
                <?= rupiah($penjualan['subtotal_nilai']); ?>
            </div>
        </div>

        <div>
            <small class="text-muted">PPN 11%</small>
            <div>
                <?= rupiah($nominalPpn); ?>
            </div>
        </div>

        <div>
            <small class="text-muted">Total</small>
            <div class="fw-bold">
                <?= rupiah($penjualan['total_nilai']); ?>
            </div>
        </div>

    </div>
</div>

<!-- FORM TAMBAH DETAIL PENJUALAN -->

<?php if ($transaksiProses && in_array($role, [
    'Administrator',
    'Master Admin',
    'Kasir / Staf Penjualan'
], true)): ?>

    <div class="card mb-3">
        <div class="card-body">

            <h5 class="mb-3">Tambah Detail Penjualan</h5>

            <form
                method="POST"
                action="proses.php"
                class="row g-3"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['csrf_token']); ?>"
                >

                <input
                    type="hidden"
                    name="idpenjualan"
                    value="<?= (int) $idPenjualan; ?>"
                >

                <div class="col-md-7">

                    <label for="idbarang" class="form-label">
                        Barang
                    </label>

                    <select
                        name="idbarang"
                        id="idbarang"
                        class="form-select"
                        required
                    >

                        <option value="">-- Pilih Barang --</option>

                        <?php while ($barang = $barangResult->fetch_assoc()): ?>

                            <option value="<?= (int) $barang['idbarang']; ?>">

                                <?= e($barang['nama']); ?>

                                — Harga dasar <?= rupiah($barang['harga']); ?>

                                — Stok <?= (int) $barang['stok_tersedia']; ?>

                                <?= e($barang['nama_satuan']); ?>

                            </option>

                        <?php endwhile; ?>

                    </select>

                </div>

                <div class="col-md-3">

                    <label for="jumlah" class="form-label">
                        Jumlah
                    </label>

                    <input
                        type="number"
                        name="jumlah"
                        id="jumlah"
                        min="1"
                        class="form-control"
                        required
                    >

                </div>

                <div class="col-md-2 d-flex align-items-end">

                    <button type="submit" class="btn btn-primary w-100">
                        Tambah
                    </button>

                </div>

            </form>

            <small class="text-muted">
                Barang yang ditampilkan hanya barang aktif dengan stok tersedia.
                Harga jual dihitung menggunakan Function fn_harga_jual.
                Stok keluar dicatat otomatis melalui trigger.
            </small>

        </div>
    </div>

<?php endif; ?>

<?php if ($transaksiProses && in_array($role, [
    'Administrator',
    'Master Admin',
    'Kasir / Staf Penjualan'
], true)): ?>

    <div class="card mb-3">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <strong>Transaksi belum selesai</strong>
                <div class="text-muted small">
                    Pastikan seluruh barang dan jumlah sudah benar sebelum menyelesaikan transaksi.
                </div>
            </div>

            <form method="POST" action="proses.php"
                  onsubmit="return confirm('Selesaikan transaksi ini? Setelah selesai, transaksi tidak dapat diubah lagi.');">
                <input type="hidden" name="csrf_token"
                       value="<?= e($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="aksi" value="selesaikan">
                <input type="hidden" name="idpenjualan"
                       value="<?= (int) $idPenjualan; ?>">
                <button type="submit" class="btn btn-success"
                    <?= $detailPenjualan->num_rows === 0 ? 'disabled' : ''; ?>>
                    Selesaikan &amp; Cetak Nota
                </button>
            </form>
        </div>
    </div>

<?php else: ?>

    <div class="alert alert-success d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>Transaksi sudah selesai dan dikunci. Detail penjualan tidak dapat diubah.</span>
        <a href="nota.php?id=<?= (int) $idPenjualan; ?>"
           class="btn btn-success">
            <i class="bi bi-printer"></i> Cetak Nota
        </a>
    </div>

<?php endif; ?>

<!-- TABEL DETAIL PENJUALAN -->

<div class="card">
    <div class="card-body table-responsive">

        <table class="table align-middle">

            <thead>
                <tr>
                    <th>Barang</th>
                    <th>Harga Jual</th>
                    <th>Jumlah</th>
                    <th>Subtotal</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($detailPenjualan->num_rows > 0): ?>

                    <?php while ($detail = $detailPenjualan->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <?= e($detail['nama_barang']); ?>
                            </td>

                            <td>
                                <?= rupiah($detail['harga_satuan']); ?>
                            </td>

                            <td>
                                <?= (int) $detail['jumlah']; ?>
                                <?= e($detail['nama_satuan']); ?>
                            </td>

                            <td>
                                <?= rupiah($detail['subtotal']); ?>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4" class="text-center text-muted">
                            Belum ada detail barang.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>
</div>

<div class="mt-3">

    <a href="index.php" class="btn btn-outline-secondary">
        Kembali
    </a>

</div>

<?php
$layout->renderEnd();
?>
