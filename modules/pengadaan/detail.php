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
    'Manajer Gudang',
    'Staf Pengadaan',
    'Master Admin'
];

if (!in_array($role, $allowedRoles, true)) {
    http_response_code(403);
    exit('Akses ditolak.');
}

// ==========================================
// 2. VALIDASI ID PENGADAAN
// ==========================================

$idPengadaan = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$idPengadaan || $idPengadaan < 1) {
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
// 4. MENGAMBIL DATA PENGADAAN DARI VIEW
// ==========================================

$statement = $conn->prepare(
    'SELECT * FROM vw_pengadaan WHERE idpengadaan = ?'
);

$statement->bind_param('i', $idPengadaan);
$statement->execute();

$pengadaan = $statement->get_result()->fetch_assoc();
$statement->close();

if (!$pengadaan) {
    http_response_code(404);
    exit('Pengadaan tidak ditemukan.');
}

// ==========================================
// 5. MENGAMBIL DETAIL PENGADAAN DARI VIEW
// ==========================================

$statement = $conn->prepare(
    'SELECT * FROM vw_detail_pengadaan
     WHERE idpengadaan = ?
     ORDER BY iddetail_pengadaan'
);

$statement->bind_param('i', $idPengadaan);
$statement->execute();

$detailPengadaan = $statement->get_result();
$statement->close();

// ==========================================
// 6. MENGAMBIL MASTER BARANG DARI VIEW
// ==========================================

$barangResult = $conn->query(
    'SELECT * FROM vw_barang WHERE status = 1 ORDER BY nama'
);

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

// ==========================================
// 8. LAYOUT HALAMAN
// ==========================================

require_once __DIR__ . '/../../classes/AppLayout.php';

$layout = new AppLayout('pengadaan');

$layout->renderStart(
    'Detail Pengadaan #' . $idPengadaan,
    'Tambahkan beberapa barang ke satu transaksi pengadaan.'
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

<!-- INFORMASI PENGADAAN -->
<div class="card mb-3">
    <div class="card-body row g-3">

        <div class="col-md-3">
            <small class="text-muted">Vendor</small>
            <div class="fw-semibold">
                <?= e($pengadaan['nama_vendor']); ?>
            </div>
        </div>

        <div class="col-md-3">
            <small class="text-muted">Tanggal</small>
            <div>
                <?= e($pengadaan['timestamp']); ?>
            </div>
        </div>

        <div class="col-md-2">
            <small class="text-muted">Status</small>
            <div>
                <?= $pengadaan['status'] === 'S' ? 'Selesai' : 'Diproses'; ?>
            </div>
        </div>

        <div class="col-md-2">
            <small class="text-muted">Subtotal</small>
            <div>
                <?= rupiah($pengadaan['subtotal_nilai']); ?>
            </div>
        </div>

        <div class="col-md-2">
            <small class="text-muted">Total</small>
            <div class="fw-bold">
                <?= rupiah($pengadaan['total_nilai']); ?>
            </div>
        </div>

    </div>
</div>

<!-- FORM TAMBAH DETAIL BARANG -->
<?php if ($pengadaan['status'] === 'P'): ?>

    <div class="card mb-3">
        <div class="card-body">

            <h5 class="mb-3">Tambah Detail Barang</h5>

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
                    name="action"
                    value="add_detail"
                >

                <input
                    type="hidden"
                    name="idpengadaan"
                    value="<?= $idPengadaan; ?>"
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
                                — <?= rupiah($barang['harga']); ?>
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
                        <i class="bi bi-plus-circle me-1"></i>
                        Tambah
                    </button>
                </div>

            </form>

            <small class="text-muted">
                Harga otomatis diambil dari master barang.
                Subtotal, PPN, dan total diperbarui melalui Stored Procedure.
            </small>

        </div>
    </div>

<?php endif; ?>

<!-- TABEL DETAIL PENGADAAN -->
<div class="card">
    <div class="card-body table-responsive">

        <table class="table align-middle">
            <thead>
                <tr>
                    <th>ID Detail</th>
                    <th>Barang</th>
                    <th>Harga Satuan</th>
                    <th>Jumlah</th>
                    <th>Subtotal</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($detailPengadaan->num_rows > 0): ?>

                    <?php while ($detail = $detailPengadaan->fetch_assoc()): ?>
                        <tr>
                            <td><?= (int) $detail['iddetail_pengadaan']; ?></td>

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
                                <?= rupiah($detail['sub_total']); ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="text-center text-muted">
                            Belum ada detail barang.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>
        </table>

    </div>
</div>

<div class="mt-3 d-flex gap-2">
    <a href="index.php" class="btn btn-outline-secondary">
        Kembali
    </a>

    <a href="../penerimaan/create.php?idpengadaan=<?= $idPengadaan; ?>"
       class="btn btn-primary">
        Lanjut ke Penerimaan
    </a>
</div>

<?php
$layout->renderEnd();
?>
