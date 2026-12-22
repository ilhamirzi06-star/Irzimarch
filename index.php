<?php
session_start();

require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/classes/AppLayout.php';

// ==========================================
// VALIDASI LOGIN
// ==========================================
if (!isset($_SESSION['user']['iduser'])) {
    header('Location: login.php');
    exit;
}

$username = $_SESSION['user']['username'] ?? 'User';
$role = $_SESSION['user']['role'] ?? 'Pengguna';

// ==========================================
// KONEKSI DATABASE
// ==========================================
$database = new Database();
$conn = $database->connect();

// Fungsi keamanan output
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// ==========================================
// MENGAMBIL DATA STATISTIK
// ==========================================

// Total barang
$qBarang = $conn->query("
    SELECT COUNT(*) AS total
    FROM vw_barang
");

$totalBarang = (int) $qBarang->fetch_assoc()['total'];

// Total vendor
$qVendor = $conn->query("
    SELECT COUNT(*) AS total
    FROM vw_vendor
");

$totalVendor = (int) $qVendor->fetch_assoc()['total'];

// Total transaksi penjualan
$qPenjualan = $conn->query("
    SELECT COUNT(*) AS total
    FROM vw_penjualan
");

$totalPenjualan = (int) $qPenjualan->fetch_assoc()['total'];

// Total nilai penjualan
$qNilai = $conn->query("
    SELECT COALESCE(SUM(total_nilai), 0) AS total
    FROM vw_penjualan
");

$totalNilaiPenjualan = (float) $qNilai->fetch_assoc()['total'];

// Total pengadaan
// Menggunakan tabel pengadaan karena view pengadaan
// belum ditetapkan dalam struktur view yang tersedia.
$qPengadaan = $conn->query("
    SELECT COUNT(*) AS total
    FROM vw_pengadaan
");

$totalPengadaan = (int) $qPengadaan->fetch_assoc()['total'];

// ==========================================
// DATA GRAFIK PENJUALAN BULANAN
// ==========================================

$namaBulan = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar',
    4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
    7 => 'Jul', 8 => 'Agu', 9 => 'Sep',
    10 => 'Okt', 11 => 'Nov', 12 => 'Des'
];

$dataGrafik = array_fill(1, 12, 0);

$qGrafik = $conn->query("
    SELECT
        MONTH(created_at) AS bulan,
        SUM(total_nilai) AS total
    FROM vw_penjualan
    WHERE YEAR(created_at) = YEAR(CURDATE())
    GROUP BY MONTH(created_at)
    ORDER BY MONTH(created_at)
");

while ($grafik = $qGrafik->fetch_assoc()) {
    $dataGrafik[(int) $grafik['bulan']] =
        (float) $grafik['total'];
}

$nilaiMaksimum = max($dataGrafik);
if ($nilaiMaksimum <= 0) {
    $nilaiMaksimum = 1;
}

// ==========================================
// TRANSAKSI PENJUALAN TERBARU
// ==========================================

$qTransaksi = $conn->query("
    SELECT *
    FROM vw_penjualan
    ORDER BY idpenjualan DESC
    LIMIT 5
");

// ==========================================
// FORMAT RUPIAH
// ==========================================

function rupiah($angka)
{
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

$layout = new AppLayout('dashboard');
?>
<?php $layout->renderStart('Dashboard', 'Selamat datang di Sistem Informasi Manajemen IrziMart.'); ?>
<style>
    .dashboard-page .page-heading { display:flex; align-items:center; gap:13px; margin-bottom:26px; }
    .dashboard-page .heading-icon { width:43px; height:43px; border-radius:9px; background:linear-gradient(135deg,#029f97,#024249); color:#fff; display:flex; align-items:center; justify-content:center; font-size:20px; box-shadow:0 4px 10px rgba(2,159,151,.18); }
    .dashboard-page .page-heading h4 { margin:0; color:#024249; font-size:20px; font-weight:750; }
    .dashboard-page .page-heading p { margin:5px 0 0; color:#7b8b8c; font-size:12px; }
    .dashboard-page .stat-card { min-height:155px; padding:23px; border-radius:10px; color:#fff; margin-bottom:22px; position:relative; overflow:hidden; }
    .dashboard-page .stat-card::after { content:""; position:absolute; width:150px; height:150px; border-radius:50%; background:rgba(255,255,255,.13); right:-40px; top:-45px; }
    .dashboard-page .stat-card .stat-icon { float:right; font-size:24px; opacity:.9; }
    .dashboard-page .stat-card h6 { font-size:13px; margin-bottom:17px; }
    .dashboard-page .stat-card h3 { font-size:27px; font-weight:750; margin-bottom:10px; }
    .dashboard-page .stat-card small { font-size:11px; opacity:.9; }
    .dashboard-page .teal { background:linear-gradient(120deg,#029f97,#024249); }
    .dashboard-page .blue { background:linear-gradient(120deg,#5aaeb8,#287b86); }
    .dashboard-page .green { background:linear-gradient(120deg,#56b99b,#25856d); }
    .dashboard-page .orange { background:linear-gradient(120deg,#e5a66d,#c77b45); }
    .dashboard-page .panel { height:100%; background:#fff; padding:23px; border:1px solid #e8eeee; border-radius:10px; margin-bottom:24px; box-shadow:0 2px 8px rgba(2,66,73,.035); }
    .dashboard-page .panel-title { color:#024249; font-size:15px; font-weight:750; margin-bottom:20px; }
    .dashboard-page .chart-container { height:230px; display:flex; align-items:flex-end; justify-content:space-around; gap:10px; padding-top:20px; }
    .dashboard-page .chart-item { flex:1; height:100%; display:flex; flex-direction:column; justify-content:flex-end; align-items:center; gap:8px; }
    .dashboard-page .chart-bar { width:65%; max-width:38px; min-height:3px; background:linear-gradient(180deg,#029f97,#024249); border-radius:6px 6px 0 0; transition:.3s; }
    .dashboard-page .chart-bar:hover { opacity:.7; }
    .dashboard-page .chart-item span { font-size:10px; color:#7b8b8c; }
    .dashboard-page .table th { font-size:11px; color:#557171; font-weight:650; background:#f1f8f7; white-space:nowrap; }
    .dashboard-page .table td { font-size:12px; vertical-align:middle; }
    .dashboard-page .btn-brand { background:#029f97; border:1px solid #029f97; color:#fff; }
    .dashboard-page .btn-brand:hover { background:#024249; border-color:#024249; color:#fff; }
    .dashboard-page .quick-menu { display:grid; grid-template-columns:repeat(3,1fr); gap:12px; }
    .dashboard-page .quick-menu a { text-decoration:none; color:#536466; border:1px solid #e8eeee; border-radius:8px; padding:17px 7px; text-align:center; font-size:11px; transition:.2s; }
    .dashboard-page .quick-menu a:hover { background:#e5f6f4; border-color:#b9e4df; color:#024249; }
    .dashboard-page .quick-menu i { display:block; color:#029f97; font-size:22px; margin-bottom:8px; }
    @media(max-width:600px){ .dashboard-page .quick-menu{grid-template-columns:repeat(2,1fr);} }
</style>

<div class="dashboard-page">
        <!-- ==================================
             STATISTIK
        ================================== -->
        <div class="row">

            <div class="col-lg-3 col-md-6">
                <div class="stat-card teal">

                    <i class="bi bi-box-seam stat-icon"></i>

                    <h6>Total Barang</h6>

                    <h3>
                        <?= number_format($totalBarang); ?>
                    </h3>

                    <small>Data barang dalam sistem</small>

                </div>
            </div>


            <div class="col-lg-3 col-md-6">
                <div class="stat-card blue">

                    <i class="bi bi-buildings stat-icon"></i>

                    <h6>Total Vendor</h6>

                    <h3>
                        <?= number_format($totalVendor); ?>
                    </h3>

                    <small>Vendor terdaftar</small>

                </div>
            </div>


            <div class="col-lg-3 col-md-6">
                <div class="stat-card green">

                    <i class="bi bi-receipt stat-icon"></i>

                    <h6>Total Penjualan</h6>

                    <h3>
                        <?= number_format($totalPenjualan); ?>
                    </h3>

                    <small>Transaksi tersimpan</small>

                </div>
            </div>


            <div class="col-lg-3 col-md-6">
                <div class="stat-card orange">

                    <i class="bi bi-cash-stack stat-icon"></i>

                    <h6>Nilai Penjualan</h6>

                    <h3 style="font-size:19px">
                        <?= rupiah($totalNilaiPenjualan); ?>
                    </h3>

                    <small>Akumulasi seluruh transaksi</small>

                </div>
            </div>

        </div>


        <!-- ==================================
             GRAFIK DAN PENGADAAN
        ================================== -->
        <div class="row">

            <!-- GRAFIK PENJUALAN -->
            <div class="col-lg-8">

                <div class="panel">

                    <div class="d-flex justify-content-between align-items-center">

                        <h5 class="panel-title">
                            Grafik Penjualan Tahunan
                        </h5>

                        <span class="badge bg-light text-dark">
                            <?= date('Y'); ?>
                        </span>

                    </div>

                    <div class="chart-container">

                        <?php foreach ($dataGrafik as $bulan => $nilai): ?>

                            <?php
                            $tinggi = ($nilai / $nilaiMaksimum) * 100;
                            ?>

                            <div class="chart-item">

                                <div class="chart-bar"
                                     style="height: <?= max(2, $tinggi); ?>%"
                                     title="<?= e(rupiah($nilai)); ?>">
                                </div>

                                <span>
                                    <?= e($namaBulan[$bulan]); ?>
                                </span>

                            </div>

                        <?php endforeach; ?>

                    </div>

                    <small class="text-muted">
                        Grafik berdasarkan total penjualan per bulan.
                    </small>

                </div>

            </div>


            <!-- RINGKASAN PENGADAAN -->
            <div class="col-lg-4">

                <div class="panel">

                    <h5 class="panel-title">
                        Ringkasan Sistem
                    </h5>

                    <div class="d-flex justify-content-between mb-3">

                        <span class="text-muted small">
                            Total Pengadaan
                        </span>

                        <strong>
                            <?= number_format($totalPengadaan); ?>
                        </strong>

                    </div>

                    <hr>

                    <div class="d-flex justify-content-between mb-3">

                        <span class="text-muted small">
                            Total Barang
                        </span>

                        <strong>
                            <?= number_format($totalBarang); ?>
                        </strong>

                    </div>

                    <hr>

                    <div class="d-flex justify-content-between">

                        <span class="text-muted small">
                            Total Vendor
                        </span>

                        <strong>
                            <?= number_format($totalVendor); ?>
                        </strong>

                    </div>

                    <hr>

                    <a href="modules/pengadaan/index.php"
                       class="btn btn-brand btn-sm w-100 mt-2">

                        <i class="bi bi-cart-plus me-1"></i>
                        Kelola Pengadaan

                    </a>

                </div>

            </div>

        </div>


        <!-- ==================================
             TRANSAKSI TERBARU
        ================================== -->
        <div class="row">

            <div class="col-lg-8">

                <div class="panel">

                    <div class="d-flex justify-content-between align-items-center mb-3">

                        <h5 class="panel-title mb-0">
                            Transaksi Penjualan Terbaru
                        </h5>

                        <a href="modules/penjualan/index.php"
                           class="btn btn-brand btn-sm">

                            Lihat Semua

                        </a>

                    </div>

                    <div class="table-responsive">

                        <table class="table table-hover">

                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Tanggal</th>
                                    <th>Kasir</th>
                                    <th>Total</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>

                            <tbody>

                            <?php if ($qTransaksi && $qTransaksi->num_rows > 0): ?>

                                <?php while ($row = $qTransaksi->fetch_assoc()): ?>

                                    <tr>

                                        <td>
                                            #<?= e($row['idpenjualan']); ?>
                                        </td>

                                        <td>
                                            <?= e($row['created_at']); ?>
                                        </td>

                                        <td>
                                            <?= e($row['username']); ?>
                                        </td>

                                        <td>
                                            <?= rupiah($row['total_nilai']); ?>
                                        </td>

                                        <td>

                                            <a href="modules/penjualan/detail.php?id=<?= (int) $row['idpenjualan']; ?>"
                                               class="btn btn-outline-primary btn-sm">

                                                Detail

                                            </a>

                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="5"
                                        class="text-center text-muted py-4">

                                        Belum ada transaksi penjualan.

                                    </td>
                                </tr>

                            <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>


            <!-- AKSES CEPAT -->
            <div class="col-lg-4">

                <div class="panel">

                    <h5 class="panel-title">
                        Akses Cepat
                    </h5>

                    <div class="quick-menu">

                        <a href="modules/barang/index.php">
                            <i class="bi bi-box-seam"></i>
                            Barang
                        </a>

                        <a href="modules/vendor/index.php">
                            <i class="bi bi-buildings"></i>
                            Vendor
                        </a>

                        <a href="modules/pengadaan/index.php">
                            <i class="bi bi-cart-plus"></i>
                            Pengadaan
                        </a>

                        <a href="modules/penerimaan/index.php">
                            <i class="bi bi-box-arrow-in-down"></i>
                            Penerimaan
                        </a>

                        <a href="modules/penjualan/index.php">
                            <i class="bi bi-receipt"></i>
                            Penjualan
                        </a>

                        <a href="modules/retur/index.php">
                            <i class="bi bi-arrow-counterclockwise"></i>
                            Retur
                        </a>

                    </div>

                </div>

            </div>

        </div>
</div>
<?php $layout->renderEnd(); ?>
