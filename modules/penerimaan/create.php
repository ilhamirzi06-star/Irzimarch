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
    'Manajer Gudang'
];

if (!in_array($role, $allowedRoles, true)) {
    http_response_code(403);
    exit('Akses ditolak.');
}

// ==========================================
// 2. TOKEN KEAMANAN FORM
// ==========================================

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

// Pengadaan dapat langsung diterima tanpa approval.
// Pengadaan yang masih memiliki sisa barang akan ditampilkan.
// Status selain selesai tetap dapat diproses untuk kompatibilitas
// dengan data pengadaan lama.

$sqlPengadaan = "
    SELECT *
    FROM vw_sisa_pengadaan
    WHERE sisa_pesanan > 0
      AND status_pengadaan <> 'S'
    ORDER BY idpengadaan DESC
";

$resultPengadaan = $conn->query($sqlPengadaan);

if (!$resultPengadaan) {
    die('Gagal mengambil data pengadaan: ' . $conn->error);
}

// ==========================================
// 5. FUNGSI KEAMANAN OUTPUT
// ==========================================

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// ==========================================
// 6. LAYOUT HALAMAN
// ==========================================

require_once __DIR__ . '/../../classes/AppLayout.php';

$layout = new AppLayout('penerimaan');

$layout->renderStart(
    'Buat Penerimaan',
    'Pilih pengadaan yang masih memiliki sisa barang. Approval tidak diperlukan.'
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

            <div class="col-md-9">
                <label for="idpengadaan" class="form-label">
                    Pengadaan
                </label>

                <select
                    name="idpengadaan"
                    id="idpengadaan"
                    class="form-select"
                    required
                >
                    <option value="">-- Pilih Pengadaan --</option>

                    <?php
                    $pengadaanDitampilkan = [];

                    while ($pengadaan = $resultPengadaan->fetch_assoc()):
                        $idPengadaan = (int) $pengadaan['idpengadaan'];

                        // Satu pengadaan dapat memiliki beberapa detail.
                        // Hindari menampilkan ID pengadaan yang sama berulang.
                        if (isset($pengadaanDitampilkan[$idPengadaan])) {
                            continue;
                        }

                        $pengadaanDitampilkan[$idPengadaan] = true;
                    ?>

                        <option value="<?= $idPengadaan; ?>">
                            PO #<?= $idPengadaan; ?>
                            — <?= e($pengadaan['nama_vendor']); ?>
                            — <?= e($pengadaan['tanggal_pengadaan']); ?>
                        </option>

                    <?php endwhile; ?>

                </select>
            </div>

            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-plus-circle me-1"></i>
                    Buat Penerimaan
                </button>
            </div>

        </form>

        <div class="alert alert-info mt-3 mb-0">
            Penerimaan dibuat terlebih dahulu sebagai transaksi induk.
            Setelah tersimpan, detail barang dapat diterima sebagian
            maupun seluruhnya. Barang yang diterima akan otomatis
            dicatat ke kartu stok melalui trigger.
        </div>

        <?php if (count($pengadaanDitampilkan) === 0): ?>
            <div class="alert alert-warning mt-3 mb-0">
                Belum ada pengadaan yang memiliki sisa barang untuk diterima.
            </div>
        <?php endif; ?>

    </div>
</div>

<?php
$layout->renderEnd();
?>
