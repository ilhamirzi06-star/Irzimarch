
<?php
session_start();

require_once __DIR__ . '/../../config/Database.php';

$database = new Database();
$koneksi = $database->connect();

// Validasi login
if (!isset($_SESSION['user'])) {
    header("Location: ../../login.php");
    exit;
}

// Validasi hak akses
$role = $_SESSION['user']['role'] ?? '';

$allowedRoles = [
    'Administrator',
    'Manajer Gudang',
    'Staf Pengadaan',
    'Master Admin'
];

if (!in_array($role, $allowedRoles, true)) {
    header("Location: ../../dashboard.php");
    exit;
}

// CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

// Mengambil data vendor dari View
$query = "
    SELECT
        idvendor,
        nama_vendor,
        badan_hukum,
        status
    FROM vw_vendor
    ORDER BY idvendor DESC
";

$result = mysqli_query($koneksi, $query);

if (!$result) {
    error_log('Query vendor gagal: ' . mysqli_error($koneksi));
    die('Gagal mengambil data vendor.');
}

// Helper untuk mengamankan output
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Notifikasi
$pesan = $_GET['pesan'] ?? '';

$notifikasi = [
    'tambah_berhasil' => ['success', 'Data vendor berhasil ditambahkan.'],
    'edit_berhasil' => ['success', 'Data vendor berhasil diperbarui.'],
    'hapus_berhasil' => ['success', 'Data vendor berhasil dihapus.'],
    'data_tidak_valid' => ['danger', 'Data yang dimasukkan tidak valid.'],
    'vendor_digunakan' => ['warning', 'Vendor tidak dapat dihapus karena masih digunakan dalam transaksi pengadaan.'],
    'vendor_sudah_ada' => ['warning', 'Nama vendor sudah terdaftar.'],
    'hapus_gagal' => ['danger', 'Data vendor gagal dihapus.'],
    'vendor_tidak_ditemukan' => ['warning', 'Data vendor tidak ditemukan.'],
    'id_tidak_valid' => ['danger', 'ID vendor tidak valid.'],
    'aksi_tidak_valid' => ['danger', 'Aksi yang diminta tidak valid.']
];

$namaUser = $_SESSION['user']['username'] ?? 'User';

require_once __DIR__ . '/../../classes/AppLayout.php';
$layout = new AppLayout('vendor');
$layout->renderStart('Master Vendor', 'Kelola data vendor dan mitra pemasok IrziMart.');
?>
<style>

        

        

        

        .main-container {
            max-width: 850px;
            margin: 32px auto;
        }

        .card {
            border-radius: 10px;
            border: 1px solid #ddd;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.08);
        }

        .btn-purple {
            background-color: #029f97;
            color: white;
        }

        .btn-purple:hover {
            background-color: #024249;
            color: white;
        }

        .table th,
        .table td {
            vertical-align: middle;
            font-size: 13px;
        }

        footer {
            margin-top: 65px;
            text-align: center;
            font-size: 11px;
            color: #526078;
        }
    
/* Penyesuaian komponen halaman agar konsisten dengan dashboard IrziMart */
.main-container, .page-wrap { max-width: 1440px; margin: 0 auto; padding: 24px; }
.card, .summary-card, .content-card { border: 1px solid #e8eeee; border-radius: 16px; box-shadow: 0 5px 22px rgba(2,66,73,.045); }
.btn-purple, .btn-primary-custom { background: #029f97; border-color: #029f97; color: #fff; border-radius: 9px; }
.btn-purple:hover, .btn-primary-custom:hover { background: #024249; border-color: #024249; color: #fff; }
.table thead th { background: #e5f6f4; color: #024249; border-color: #d8eeeb; }
.form-control:focus, .form-select:focus { border-color: #029f97; box-shadow: 0 0 0 .2rem rgba(2,159,151,.13); }

</style>


    <!-- Navbar -->
    

    <!-- Konten -->
    <div class="container main-container">

        <div class="d-flex justify-content-between align-items-center mb-4">

            <div class="ms-auto"></div>

            <a href="create.php" class="btn btn-purple">
                Tambah Vendor
            </a>

        </div>

        <!-- Notifikasi -->
        <?php if (isset($notifikasi[$pesan])): ?>
            <div class="alert alert-<?= e($notifikasi[$pesan][0]); ?> alert-dismissible fade show"
                 role="alert">

                <?= e($notifikasi[$pesan][1]); ?>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="alert">
                </button>

            </div>
        <?php endif; ?>

        <!-- Tabel Vendor -->
        <div class="card">
            <div class="card-body p-2">

                <div class="table-responsive">

                    <table class="table table-hover table-sm mb-1">

                        <thead class="table-light">
                            <tr>
                                <th>No.</th>
                                <th>ID Vendor</th>
                                <th>Nama Vendor</th>
                                <th>Badan Hukum</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (mysqli_num_rows($result) > 0): ?>

                                <?php $no = 1; ?>

                                <?php while ($vendor = mysqli_fetch_assoc($result)): ?>

                                    <?php
                                    $badanHukum = strtoupper(trim($vendor['badan_hukum']));
                                    $status = strtoupper(trim($vendor['status']));
                                    ?>

                                    <tr>
                                        <td><?= $no++; ?></td>

                                        <td><?= e($vendor['idvendor']); ?></td>

                                        <td><?= e($vendor['nama_vendor']); ?></td>

                                        <!-- Badan Hukum -->
                                        <td>
                                            <?php if ($badanHukum === 'Y'): ?>
                                                Ya
                                            <?php elseif ($badanHukum === 'N'): ?>
                                                Tidak
                                            <?php else: ?>
                                                Tidak Diketahui
                                            <?php endif; ?>
                                        </td>

                                        <!-- Status -->
                                        <td>
                                            <?php if ($status === 'A'): ?>

                                                <span class="badge bg-success">
                                                    Aktif
                                                </span>

                                            <?php elseif ($status === 'TA'): ?>

                                                <span class="badge bg-secondary">
                                                    Tidak Aktif
                                                </span>

                                            <?php else: ?>

                                                <span class="badge bg-danger">
                                                    Tidak Diketahui
                                                </span>

                                            <?php endif; ?>
                                        </td>

                                        <!-- Aksi -->
                                        <td>
                                            <div class="d-flex gap-1">

                                                <a href="edit.php?idvendor=<?= urlencode($vendor['idvendor']); ?>"
                                                   class="btn btn-warning btn-sm">
                                                    Edit
                                                </a>

                                                <form action="proses.php"
                                                      method="POST"
                                                      onsubmit="return confirm('Apakah Anda yakin ingin menghapus vendor ini?');">

                                                    <input type="hidden"
                                                           name="csrf_token"
                                                           value="<?= e($csrfToken); ?>">

                                                    <input type="hidden"
                                                           name="action"
                                                           value="delete">

                                                    <input type="hidden"
                                                           name="idvendor"
                                                           value="<?= e($vendor['idvendor']); ?>">

                                                    <button type="submit"
                                                            class="btn btn-danger btn-sm">
                                                        Hapus
                                                    </button>

                                                </form>

                                            </div>
                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        Belum ada data vendor.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>
        </div>

        

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>


<?php $layout->renderEnd(); ?>
