<?php
session_start();
require_once '../../config/Database.php';

// 1. Validasi autentikasi
if (!isset($_SESSION['user']['iduser'])) {
    header('Location: ../../login.php');
    exit;
}

// 2. Validasi hak akses
$role = $_SESSION['user']['role'] ?? '';

$roleDiizinkan = [
    'Administrator',
    'Master Admin',
    'Manajer Gudang',
    'Kasir / Staf Penjualan',
    'Auditor'
];

if (!in_array($role, $roleDiizinkan, true)) {
    header('Location: ../../index.php');
    exit;
}

$db = new Database();
$conn = $db->connect();

function e($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$namaUser = $_SESSION['user']['username'] ?? 'User';

$result = $conn->query("
    SELECT
        p.*,
        sp.status AS status_penjualan
    FROM vw_penjualan p
    INNER JOIN vw_status_penjualan sp
        ON sp.idpenjualan = p.idpenjualan
    ORDER BY p.idpenjualan DESC
");

$pesan = '';
$tipePesan = 'success';

if (isset($_SESSION['flash_success'])) {
    $pesan = $_SESSION['flash_success'];
} elseif (isset($_SESSION['flash_error'])) {
    $pesan = $_SESSION['flash_error'];
    $tipePesan = 'danger';
}

unset($_SESSION['flash_success'], $_SESSION['flash_error']);

require_once __DIR__ . '/../../classes/AppLayout.php';
$layout = new AppLayout('penjualan');
$layout->renderStart('Data Penjualan', 'Kelola transaksi penjualan IrziMart.');
?>
<style>

        
        
        
        .main-container { max-width:1100px; margin:32px auto; }
        .card { border-radius:10px; border:1px solid #ddd; box-shadow:0 2px 5px rgba(0,0,0,.08); }
        .btn-purple { background:#029f97; color:white; }
        .btn-purple:hover { background:#024249; color:white; }
        table th, table td { vertical-align:middle; font-size:13px; }
        footer { margin-top:65px; text-align:center; font-size:11px; color:#526078; }
    
/* Penyesuaian komponen halaman agar konsisten dengan dashboard IrziMart */
.main-container, .page-wrap { max-width: 1440px; margin: 0 auto; padding: 24px; }
.card, .summary-card, .content-card { border: 1px solid #e8eeee; border-radius: 16px; box-shadow: 0 5px 22px rgba(2,66,73,.045); }
.btn-purple, .btn-primary-custom { background: #029f97; border-color: #029f97; color: #fff; border-radius: 9px; }
.btn-purple:hover, .btn-primary-custom:hover { background: #024249; border-color: #024249; color: #fff; }
.table thead th { background: #e5f6f4; color: #024249; border-color: #d8eeeb; }
.form-control:focus, .form-select:focus { border-color: #029f97; box-shadow: 0 0 0 .2rem rgba(2,159,151,.13); }

</style>




<div class="container main-container">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="ms-auto"></div>
        <a href="create.php" class="btn btn-purple">+ Transaksi Baru</a>
    </div>

    <?php if ($pesan): ?>
        <div class="alert alert-<?= e($tipePesan); ?>">
            <?= e($pesan); ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>No.</th>
                            <th>ID Penjualan</th>
                            <th>Tanggal</th>
                            <th>Kasir</th>
                            <th>Margin</th>
                            <th>Subtotal</th>
                            <th>PPN</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php $no = 1; ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td>#<?= e($row['idpenjualan']); ?></td>
                                <td><?= e($row['created_at']); ?></td>
                                <td><?= e($row['username']); ?></td>
                                <td><?= e($row['margin_persen']); ?>%</td>
                                <td>Rp <?= number_format($row['subtotal_nilai'], 0, ',', '.'); ?></td>
                                <td><?= e($row['ppn']); ?>%</td>
                                <td class="fw-bold">
                                    Rp <?= number_format($row['total_nilai'], 0, ',', '.'); ?>
                                </td>
                                <td>
                                    <?php if ($row['status_penjualan'] === 'P'): ?>
                                        <span class="badge bg-warning text-dark">Dalam Proses</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Selesai</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="detail.php?id=<?= (int)$row['idpenjualan']; ?>"
                                       class="btn btn-sm btn-info text-white">Detail</a>
                                    <?php if ($row['status_penjualan'] === 'S'): ?>
                                        <a href="nota.php?id=<?= (int)$row['idpenjualan']; ?>"
                                           class="btn btn-sm btn-outline-success" target="_blank">Cetak Nota</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="text-center text-muted">
                                Belum ada transaksi penjualan.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>



<?php $layout->renderEnd(); ?>
