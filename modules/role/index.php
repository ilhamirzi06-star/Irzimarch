
<?php
session_start();

require_once __DIR__ . '/../../config/Database.php';

// Koneksi database
$database = new Database();
$koneksi = $database->connect();

// Validasi login
if (!isset($_SESSION['user'])) {
    header("Location: ../../login.php");
    exit;
}

// Validasi role
$role = $_SESSION['user']['role'] ?? '';

if ($role !== 'Master Admin') {
    header("Location: ../../dashboard.php");
    exit;
}

// CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

// Mengambil data langsung dari View
$query = "SELECT * FROM vw_role ORDER BY idrole ASC";
$result = mysqli_query($koneksi, $query);

if (!$result) {
    error_log('Query role gagal: ' . mysqli_error($koneksi));
    die('Gagal mengambil data role.');
}

// Helper keamanan output
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Notifikasi
$pesan = $_GET['pesan'] ?? '';

$notifikasi = [
    'berhasil_tambah' => ['success', 'Role berhasil ditambahkan.'],
    'berhasil_edit' => ['success', 'Role berhasil diperbarui.'],
    'berhasil_hapus' => ['success', 'Role berhasil dihapus.'],
    'nama_kosong' => ['warning', 'Nama role wajib diisi.'],
    'nama_duplikat' => ['warning', 'Nama role sudah digunakan.'],
    'data_digunakan' => ['danger', 'Role tidak dapat dihapus karena masih digunakan oleh akun.'],
    'data_tidak_ditemukan' => ['warning', 'Data role tidak ditemukan.'],
    'data_tidak_valid' => ['danger', 'Data yang dimasukkan tidak valid.'],
    'csrf_invalid' => ['danger', 'Token keamanan tidak valid.'],
    'akses_ditolak' => ['danger', 'Anda tidak memiliki hak akses.'],
    'database_error' => ['danger', 'Terjadi kesalahan database.']
];

$namaUser = $_SESSION['user']['username'] ?? 'User';
?>

<?php
require_once __DIR__ . '/../../classes/AppLayout.php';
$layout = new AppLayout('role');
$layout->renderStart('Master Role', 'Kelola data hak akses dan role pengguna IrziMart.');
?>
<style>
        body {
            background-color: #f5f8f8;
            font-family: Arial, sans-serif;
        }

        .navbar {
            background-color: #024249;
        }

        .navbar-brand {
            font-weight: bold;
            color: white !important;
        }

        .main-container {
            max-width: 950px;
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
            border: none;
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

        .role-badge {
            background-color: #eee5ff;
            color: #024249;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        footer {
            margin-top: 65px;
            text-align: center;
            font-size: 11px;
            color: #526078;
        }
    </style>

    <div class="container main-container">

        <!-- Header halaman -->
        <div class="d-flex justify-content-between align-items-center mb-4">

            <div class="ms-auto"></div>

            <a href="create.php" class="btn btn-purple">
                Tambah Role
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

        <!-- Tabel Role -->
        <div class="card">

            <div class="card-body p-2">

                <div class="table-responsive">

                    <table class="table table-hover table-sm mb-1">

                        <thead class="table-light">
                            <tr>
                                <th>No.</th>
                                <th>ID Role</th>
                                <th>Nama Role</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (mysqli_num_rows($result) > 0): ?>

                                <?php $no = 1; ?>

                                <?php while ($row = mysqli_fetch_assoc($result)): ?>

                                    <tr>

                                        <td><?= $no++; ?></td>

                                        <td>
                                            <?= e($row['idrole']); ?>
                                        </td>

                                        <td>
                                            <span class="role-badge">
                                                <?= e($row['nama_role']); ?>
                                            </span>
                                        </td>

                                        <td>
                                            <div class="d-flex justify-content-center gap-1">

                                                <!-- Edit -->
                                                <form action="edit.php" method="POST">

                                                    <input type="hidden"
                                                           name="csrf_token"
                                                           value="<?= e($csrfToken); ?>">

                                                    <input type="hidden"
                                                           name="idrole"
                                                           value="<?= e($row['idrole']); ?>">

                                                    <button type="submit"
                                                            class="btn btn-warning btn-sm">
                                                        Edit
                                                    </button>

                                                </form>

                                                <!-- Hapus -->
                                                <form action="proses.php"
                                                      method="POST"
                                                      onsubmit="return confirm('Apakah Anda yakin ingin menghapus role ini?');">

                                                    <input type="hidden"
                                                           name="csrf_token"
                                                           value="<?= e($csrfToken); ?>">

                                                    <input type="hidden"
                                                           name="action"
                                                           value="delete">

                                                    <input type="hidden"
                                                           name="idrole"
                                                           value="<?= e($row['idrole']); ?>">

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
                                    <td colspan="4"
                                        class="text-center text-muted py-4">
                                        Belum ada data role.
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
