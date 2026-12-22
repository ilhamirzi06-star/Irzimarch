<?php
session_start();

require_once __DIR__ . '/../../config/Database.php';

// =====================================================
// 1. VALIDASI SESSION
// =====================================================
if (!isset($_SESSION['user'])) {
    header('Location: ../../login.php');
    exit;
}

$role = $_SESSION['user']['role'] ?? '';
$namaUser = $_SESSION['user']['username'] ?? 'Pengguna';

// =====================================================
// 2. KONEKSI DATABASE
// =====================================================
$database = new Database();
$conn = $database->connect();

// =====================================================
// 3. FILTER DATA
// =====================================================
$filterBarang = $_POST['barang'] ?? '';
$filterJenis = $_POST['jenis'] ?? '';
$tanggalAwal = $_POST['tanggal_awal'] ?? '';
$tanggalAkhir = $_POST['tanggal_akhir'] ?? '';

if (!$filterBarang || $filterBarang < 1) {
    $filterBarang = null;
}

if (!in_array($filterJenis, ['', 'M', 'K'], true)) {
    $filterJenis = '';
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalAwal)) {
    $tanggalAwal = '';
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalAkhir)) {
    $tanggalAkhir = '';
}

// Daftar barang untuk dropdown filter, menggunakan VIEW.
$daftarBarang = [];
$sqlBarang = "SELECT idbarang, nama FROM vw_barang ORDER BY nama ASC";
$resultBarang = $conn->query($sqlBarang);

if ($resultBarang) {
    while ($barang = $resultBarang->fetch_assoc()) {
        $daftarBarang[] = $barang;
    }
}

// =====================================================
// 4. QUERY KARTU STOK DARI VIEW
// =====================================================
$sql = "SELECT *
        FROM vw_kartu_stok
        WHERE 1 = 1";

$types = '';
$params = [];

if ($filterBarang !== null) {
    $sql .= " AND idbarang = ?";
    $types .= 'i';
    $params[] = $filterBarang;
}

if ($filterJenis !== '') {
    $sql .= " AND jenis_transaksi = ?";
    $types .= 's';
    $params[] = $filterJenis;
}

if ($tanggalAwal !== '') {
    $sql .= " AND DATE(created_at) >= ?";
    $types .= 's';
    $params[] = $tanggalAwal;
}

if ($tanggalAkhir !== '') {
    $sql .= " AND DATE(created_at) <= ?";
    $types .= 's';
    $params[] = $tanggalAkhir;
}

$sql .= " ORDER BY created_at DESC, idkartu_stok DESC";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die('Gagal menyiapkan query kartu stok.');
}

if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$riwayatStok = [];
$totalMasuk = 0;
$totalKeluar = 0;

while ($row = $result->fetch_assoc()) {
    $riwayatStok[] = $row;
    $totalMasuk += (int) $row['masuk'];
    $totalKeluar += (int) $row['keluar'];
}

$stmt->close();

// Saldo terakhir pada data yang sedang ditampilkan.
$saldoTerakhir = count($riwayatStok) > 0
    ? (int) $riwayatStok[0]['stock']
    : 0;

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

require_once __DIR__ . '/../../classes/AppLayout.php';
$layout = new AppLayout('kartu_stok');
$layout->renderStart('Kartu Stok', 'Pantau riwayat barang masuk, barang keluar, dan saldo persediaan.');
?>
<style>

        :root {
            --primary: #024249;
            --primary-light: #029f97;
            --page-bg: #f5f8f8;
            --text-main: #29213a;
            --text-muted: #81788f;
        }

        

        .topbar {
            background: var(--primary);
            color: #fff;
            padding: 15px 0;
            box-shadow: 0 3px 14px rgba(40, 20, 70, .12);
        }

        .brand {
            color: #fff;
            font-weight: 800;
            letter-spacing: .3px;
            text-decoration: none;
            font-size: 1.25rem;
        }

        .brand span { color: #c9b2ff; }
        .topbar .user-label { color: #e7dcff; font-size: .9rem; }

        .page-wrap { max-width: 1440px; }
        .page-title { font-weight: 800; letter-spacing: -.5px; }
        .subtitle { color: var(--text-muted); }

        .summary-card, .content-card {
            background: #fff;
            border: 1px solid #eee7f7;
            border-radius: 18px;
            box-shadow: 0 5px 22px rgba(53, 28, 87, .045);
        }

        .summary-card { padding: 21px; height: 100%; }
        .summary-icon {
            width: 44px;
            height: 44px;
            border-radius: 13px;
            display: grid;
            place-items: center;
            font-size: 1.25rem;
        }
        .icon-in { background: #e8f8ef; color: #16834a; }
        .icon-out { background: #fff0ed; color: #d64c3d; }
        .icon-stock { background: #f0eaff; color: var(--primary-light); }
        .summary-label { color: var(--text-muted); font-size: .88rem; }
        .summary-value { font-size: 1.7rem; font-weight: 800; margin-top: 7px; }

        .content-card { padding: 22px; }
        .form-label { font-size: .85rem; font-weight: 650; color: #554b65; }
        .form-select, .form-control {
            border-color: #e6dff0;
            border-radius: 10px;
            min-height: 42px;
        }
        .form-select:focus, .form-control:focus {
            border-color: var(--primary-light);
            box-shadow: 0 0 0 .2rem rgba(134, 85, 232, .12);
        }

        .btn-primary-custom {
            background: var(--primary-light);
            color: #fff;
            border: 0;
            border-radius: 10px;
            padding: 10px 17px;
            font-weight: 650;
        }
        .btn-primary-custom:hover { background: var(--primary); color: #fff; }
        .btn-outline-custom {
            border: 1px solid #dcd0ed;
            color: var(--primary);
            border-radius: 10px;
            padding: 10px 15px;
            font-weight: 650;
        }
        .btn-outline-custom:hover { background: #f5f8f8; color: var(--primary); }

        .table thead th {
            background: #f8f5fc;
            color: #6d627c;
            font-size: .78rem;
            text-transform: uppercase;
            letter-spacing: .45px;
            white-space: nowrap;
            border-bottom: 1px solid #eee7f7;
            padding: 14px 12px;
        }
        .table tbody td { padding: 14px 12px; vertical-align: middle; border-color: #f1edf6; }
        .table tbody tr:hover { background: #fcfaff; }
        .badge-in { color: #147b45; background: #e8f8ef; }
        .badge-out { color: #c44335; background: #fff0ed; }
        .empty-state { padding: 45px 15px; text-align: center; color: var(--text-muted); }
        .empty-state i { font-size: 2.3rem; color: #b9a8d2; }

        @media (max-width: 767px) {
            .content-card { padding: 15px; }
            .summary-value { font-size: 1.45rem; }
            .page-title { font-size: 1.55rem; }
        }
    
/* Penyesuaian komponen halaman agar konsisten dengan dashboard IrziMart */
.main-container, .page-wrap { max-width: 1440px; margin: 0 auto; padding: 24px; }
.card, .summary-card, .content-card { border: 1px solid #e8eeee; border-radius: 16px; box-shadow: 0 5px 22px rgba(2,66,73,.045); }
.btn-purple, .btn-primary-custom { background: #029f97; border-color: #029f97; color: #fff; border-radius: 9px; }
.btn-purple:hover, .btn-primary-custom:hover { background: #024249; border-color: #024249; color: #fff; }
.table thead th { background: #e5f6f4; color: #024249; border-color: #d8eeeb; }
.form-control:focus, .form-select:focus { border-color: #029f97; box-shadow: 0 0 0 .2rem rgba(2,159,151,.13); }

</style>




<main class="container-fluid page-wrap py-4 py-lg-5">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <div class="small fw-semibold mb-2" style="color:var(--primary-light)">
                <i class="bi bi-box-seam me-1"></i> MANAJEMEN PERSEDIAAN
            </div>

        </div>
        
    </div>

    <!-- Ringkasan berdasarkan data hasil filter -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="summary-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="summary-label">Total Barang Masuk</div>
                    <div class="summary-icon icon-in"><i class="bi bi-box-arrow-in-down"></i></div>
                </div>
                <div class="summary-value text-success"><?= number_format($totalMasuk, 0, ',', '.') ?></div>
                <div class="small text-secondary">Unit pada hasil filter</div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="summary-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="summary-label">Total Barang Keluar</div>
                    <div class="summary-icon icon-out"><i class="bi bi-box-arrow-up"></i></div>
                </div>
                <div class="summary-value text-danger"><?= number_format($totalKeluar, 0, ',', '.') ?></div>
                <div class="small text-secondary">Unit pada hasil filter</div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="summary-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="summary-label">Saldo Terakhir</div>
                    <div class="summary-icon icon-stock"><i class="bi bi-boxes"></i></div>
                </div>
                <div class="summary-value" style="color:var(--primary)"><?= number_format($saldoTerakhir, 0, ',', '.') ?></div>
                <div class="small text-secondary">Saldo pada transaksi terbaru yang ditampilkan</div>
            </div>
        </div>
    </div>

    <!-- Filter -->
    <section class="content-card mb-4">
        <div class="d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-funnel" style="color:var(--primary-light)"></i>
            <h2 class="h6 fw-bold mb-0">Filter Kartu Stok</h2>
        </div>
        <form method="POST" action="/Irzimarth/modules/kartu_stok/index.php" class="row g-3 align-items-end">
            <div class="col-12 col-md-3">
                <label for="barang" class="form-label">Nama Barang</label>
                <select name="barang" id="barang" class="form-select">
                    <option value="">Semua barang</option>
                    <?php foreach ($daftarBarang as $barang): ?>
                        <option value="<?= (int) $barang['idbarang'] ?>" <?= (string) $filterBarang === (string) $barang['idbarang'] ? 'selected' : '' ?>>
                            <?= e($barang['nama']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-2">
                <label for="jenis" class="form-label">Jenis Transaksi</label>
                <select name="jenis" id="jenis" class="form-select">
                    <option value="">Semua transaksi</option>
                    <option value="M" <?= $filterJenis === 'M' ? 'selected' : '' ?>>Barang Masuk</option>
                    <option value="K" <?= $filterJenis === 'K' ? 'selected' : '' ?>>Barang Keluar</option>
                </select>
            </div>
            <div class="col-12 col-md-2">
                <label for="tanggal_awal" class="form-label">Tanggal Awal</label>
                <input type="date" name="tanggal_awal" id="tanggal_awal" class="form-control" value="<?= e($tanggalAwal) ?>">
            </div>
            <div class="col-12 col-md-2">
                <label for="tanggal_akhir" class="form-label">Tanggal Akhir</label>
                <input type="date" name="tanggal_akhir" id="tanggal_akhir" class="form-control" value="<?= e($tanggalAkhir) ?>">
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary-custom flex-grow-1">
                    <i class="bi bi-search me-1"></i>Terapkan
                </button>
                <a href="index.php" class="btn btn-outline-custom" title="Reset filter">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>
    </section>

    <!-- Tabel riwayat -->
    <section class="content-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h2 class="h5 fw-bold mb-1">Riwayat Pergerakan Stok</h2>
                <p class="small text-secondary mb-0"> <code></code>.</p>
            </div>
            <span class="badge rounded-pill text-bg-light px-3 py-2">
                <?= number_format(count($riwayatStok), 0, ',', '.') ?> transaksi
            </span>
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Waktu</th>
                        <th>Barang</th>
                        <th>Jenis Transaksi</th>
                        <th class="text-end">Masuk</th>
                        <th class="text-end">Keluar</th>
                        <th class="text-end">Saldo Stok</th>
                        <th class="text-end">ID Transaksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (count($riwayatStok) > 0): ?>
                    <?php foreach ($riwayatStok as $index => $row): ?>
                        <tr>
                            <td class="text-secondary small"><?= $index + 1 ?></td>
                            <td class="text-nowrap">
                                <div class="fw-semibold small"><?= e(date('d/m/Y', strtotime($row['created_at']))) ?></div>
                                <div class="text-secondary small"><?= e(date('H:i', strtotime($row['created_at']))) ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= e($row['nama_barang']) ?></div>
                                <div class="text-secondary small">ID Barang: <?= (int) $row['idbarang'] ?></div>
                            </td>
                            <td>
                                <?php if ($row['jenis_transaksi'] === 'M'): ?>
                                    <span class="badge badge-in rounded-pill px-3 py-2">
                                        <i class="bi bi-arrow-down-circle me-1"></i>Barang Masuk
                                    </span>
                                <?php elseif ($row['jenis_transaksi'] === 'K'): ?>
                                    <span class="badge badge-out rounded-pill px-3 py-2">
                                        <i class="bi bi-arrow-up-circle me-1"></i>Barang Keluar
                                    </span>
                                <?php else: ?>
                                    <span class="badge text-bg-secondary"><?= e($row['nama_transaksi']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end fw-semibold text-success">
                                <?= (int) $row['masuk'] > 0 ? '+' . number_format((int) $row['masuk'], 0, ',', '.') : '—' ?>
                            </td>
                            <td class="text-end fw-semibold text-danger">
                                <?= (int) $row['keluar'] > 0 ? '-' . number_format((int) $row['keluar'], 0, ',', '.') : '—' ?>
                            </td>
                            <td class="text-end fw-bold"><?= number_format((int) $row['stock'], 0, ',', '.') ?></td>
                            <td class="text-end text-secondary">#<?= (int) $row['idtransaksi'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8">
                            <div class="empty-state">
                                <i class="bi bi-inbox d-block mb-2"></i>
                                <div class="fw-semibold">Belum ada data kartu stok</div>
                                <div class="small">Coba ubah filter atau lakukan transaksi penerimaan maupun penjualan.</div>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <div class="text-center small text-secondary mt-4">
        IrziMart &copy; <?= date('Y') ?> · Modul Kartu Stok
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<?php $layout->renderEnd(); ?>
