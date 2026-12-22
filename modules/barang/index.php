<?php
session_start();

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
    'Auditor'
];

if (!in_array($role, $roleDiizinkan, true)) {
    header('Location: ../../index.php');
    exit;
}

// 3. Membuat CSRF token jika belum tersedia
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// 4. Memanggil koneksi database
require_once __DIR__ . '/../../config/Database.php';

try {
    $database = new Database();
    $koneksi = $database->connect();

    // 5. Mengambil parameter pencarian dan filter
    $keyword = trim($_GET['search'] ?? '');
    $filterStatus = $_GET['status_barang'] ?? '';

    if (!in_array($filterStatus, ['', '1', '0'], true)) {
        $filterStatus = '';
    }

    // 6. Mengambil data barang dari VIEW vw_barang
    $query = "
        SELECT
            idbarang,
            jenis,
            nama,
            idsatuan,
            nama_satuan,
            harga,
            status
        FROM vw_barang
        WHERE (
            nama LIKE ?
            OR CAST(idbarang AS CHAR) LIKE ?
        )
    ";

    if ($filterStatus !== '') {
        $query .= " AND status = ?";
    }

    $query .= " ORDER BY idbarang DESC";

    $stmt = $koneksi->prepare($query);

    if (!$stmt) {
        throw new RuntimeException('Gagal menyiapkan query data barang.');
    }

    $polaPencarian = '%' . $keyword . '%';

    if ($filterStatus !== '') {
        $stmt->bind_param(
            'sss',
            $polaPencarian,
            $polaPencarian,
            $filterStatus
        );
    } else {
        $stmt->bind_param(
            'ss',
            $polaPencarian,
            $polaPencarian
        );
    }

    $stmt->execute();
    $result = $stmt->get_result();

} catch (Throwable $e) {
    error_log('Error modul barang: ' . $e->getMessage());
    die('Terjadi kesalahan saat mengambil data barang.');
}

// 7. Menentukan hak pengelolaan data
$bisaMengubah = in_array(
    $role,
    ['Administrator', 'Master Admin', 'Manajer Gudang'],
    true
);

// 8. Helper untuk keamanan output
function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// 9. Memuat header setelah proses autentikasi dan database
require_once __DIR__ . '/../../classes/AppLayout.php';
$layout = new AppLayout('barang');
$layout->renderStart('Master Data Barang', 'Kelola informasi barang IrziMart.');
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="ms-auto"></div>

    <?php if ($bisaMengubah): ?>
        <a href="create.php" class="btn btn-primary">
            + Tambah Barang
        </a>
    <?php endif; ?>
</div>

<div class="card p-3 mb-3">
    <form method="GET" action="index.php">
        <div class="row g-2 align-items-end">
            <div class="col-md-7">
                <label for="search" class="form-label">
                    Cari Barang
                </label>
                <input
                    type="text"
                    class="form-control"
                    id="search"
                    name="search"
                    placeholder="Cari berdasarkan nama atau ID barang..."
                    value="<?= e($keyword) ?>"
                >
            </div>

            <div class="col-md-3">
                <label for="status_barang" class="form-label">
                    Filter Status
                </label>
                <select
                    class="form-select"
                    id="status_barang"
                    name="status_barang"
                >
                    <option value="" <?= $filterStatus === '' ? 'selected' : '' ?>>
                        Semua Status
                    </option>
                    <option value="1" <?= $filterStatus === '1' ? 'selected' : '' ?>>
                        Aktif
                    </option>
                    <option value="0" <?= $filterStatus === '0' ? 'selected' : '' ?>>
                        Tidak Aktif
                    </option>
                </select>
            </div>

            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100">
                    Cari
                </button>
                <a href="index.php" class="btn btn-outline-secondary">
                    Reset
                </a>
            </div>
        </div>
    </form>
</div>

<div class="card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama Barang</th>
                    <th>Jenis</th>
                    <th>Satuan</th>
                    <th>Harga</th>
                    <th>Status</th>

                    <?php if ($bisaMengubah): ?>
                        <th class="text-center">Aksi</th>
                    <?php endif; ?>
                </tr>
            </thead>

            <tbody>
                <?php if ($result->num_rows > 0): ?>

                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td>
                                #<?= (int) $row['idbarang'] ?>
                            </td>

                            <td>
                                <?= e($row['nama']) ?>
                            </td>

                            <td>
                                <?= e($row['jenis']) ?>
                            </td>

                            <td>
                                <?= e($row['nama_satuan']) ?>
                            </td>

                            <td>
                                Rp <?= number_format(
                                    (int) $row['harga'],
                                    0,
                                    ',',
                                    '.'
                                ) ?>
                            </td>

                            <td>
                                <?php if ((int) $row['status'] === 1): ?>
                                    <span class="badge bg-success">
                                        Aktif
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">
                                        Tidak Aktif
                                    </span>
                                <?php endif; ?>
                            </td>

                            <?php if ($bisaMengubah): ?>
                                <td class="text-center">
                                    <a
                                        href="edit.php?idbarang=<?= (int) $row['idbarang'] ?>"
                                        class="btn btn-sm btn-warning"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        action="proses.php"
                                        method="POST"
                                        class="d-inline"
                                        onsubmit="return confirm('Yakin ingin menghapus barang ini?')"
                                    >
                                        <input
                                            type="hidden"
                                            name="action"
                                            value="delete"
                                        >

                                        <input
                                            type="hidden"
                                            name="idbarang"
                                            value="<?= (int) $row['idbarang'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($_SESSION['csrf_token']) ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="btn btn-sm btn-danger"
                                        >
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td
                            colspan="<?= $bisaMengubah ? 7 : 6 ?>"
                            class="text-center text-secondary py-4"
                        >
                            Data barang tidak ditemukan.
                        </td>
                    </tr>

                <?php endif; ?>
            </tbody>

        </table>
    </div>
</div>

<?php
$stmt->close();
$layout->renderEnd();
?>
