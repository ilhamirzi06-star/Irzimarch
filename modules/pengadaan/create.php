<?php
session_start();

require_once __DIR__ . '/../../config/Database.php';

// Memastikan pengguna sudah login.
if (!isset($_SESSION['user']['iduser'])) {
    header('Location: ../../login.php');
    exit;
}

// Hak akses pembuatan pengadaan.
$role = $_SESSION['user']['role'] ?? '';
$allowedRoles = [
    'Administrator',
    'Staf Pengadaan',
    'Master Admin'
];

if (!in_array($role, $allowedRoles, true)) {
    http_response_code(403);
    exit('Akses ditolak.');
}

// Membuat token keamanan form.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Koneksi database.
$database = new Database();
$conn = $database->connect();

// Mengambil daftar vendor aktif dari VIEW.
$vendorResult = $conn->query(
    "SELECT * FROM vw_vendor WHERE status = 'A' ORDER BY nama_vendor"
);

if (!$vendorResult) {
    die('Gagal mengambil data vendor.');
}

// Fungsi untuk mengamankan output.
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

require_once __DIR__ . '/../../classes/AppLayout.php';

$layout = new AppLayout('pengadaan');
$layout->renderStart(
    'Buat Pengadaan',
    'Buat transaksi induk terlebih dahulu. Beberapa detail barang dapat ditambahkan setelah pengadaan tersimpan.'
);
?>

<?php if (isset($_SESSION['flash_error'])): ?>
    <div class="alert alert-danger">
        <?= e($_SESSION['flash_error']); ?>
        <?php unset($_SESSION['flash_error']); ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">

        <form method="POST" action="proses.php" class="row g-3">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['csrf_token']); ?>"
            >

            <input
                type="hidden"
                name="action"
                value="create_header"
            >

            <div class="col-md-8">
                <label for="vendor_idvendor" class="form-label">
                    Vendor
                </label>

                <select
                    name="vendor_idvendor"
                    id="vendor_idvendor"
                    class="form-select"
                    required
                >
                    <option value="">-- Pilih Vendor --</option>

                    <?php while ($vendor = $vendorResult->fetch_assoc()): ?>
                        <option value="<?= (int) $vendor['idvendor']; ?>">
                            <?= e($vendor['nama_vendor']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label">PPN</label>
                <input
                    type="text"
                    class="form-control"
                    value="11%"
                    readonly
                >
            </div>

            <div class="col-12">
                <div class="alert alert-info mb-0">
                    ID pengadaan, tanggal, pengguna pembuat, subtotal,
                    PPN, total, dan status diproses akan dibuat otomatis.
                    Pengadaan langsung tersedia pada menu Penerimaan
                    tanpa menunggu approval.
                </div>
            </div>

            <div class="col-12 d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i>
                    Simpan Pengadaan
                </button>

                <a href="index.php" class="btn btn-outline-secondary">
                    Kembali
                </a>
            </div>

        </form>

    </div>
</div>

<?php
$layout->renderEnd();
?>
