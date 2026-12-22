<?php
session_start();

require_once __DIR__ . '/../../config/Database.php';

/*
|--------------------------------------------------------------------------
| 1. VALIDASI LOGIN DAN HAK AKSES
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user']['iduser'])) {
    header('Location: ../../login.php');
    exit;
}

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

/*
|--------------------------------------------------------------------------
| 2. VALIDASI REQUEST DAN CSRF TOKEN
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['flash_error'] = 'Permintaan tidak valid.';
    header('Location: index.php');
    exit;
}

$sessionToken = $_SESSION['csrf_token'] ?? '';
$postToken = $_POST['csrf_token'] ?? '';

if (
    !is_string($sessionToken) ||
    !is_string($postToken) ||
    $sessionToken === '' ||
    !hash_equals($sessionToken, $postToken)
) {
    $_SESSION['flash_error'] = 'Token keamanan tidak valid. Silakan coba kembali.';
    header('Location: index.php');
    exit;
}

/*
|--------------------------------------------------------------------------
| 3. KONEKSI DATABASE
|--------------------------------------------------------------------------
*/

$database = new Database();
$koneksi = $database->connect();

$action = $_POST['action'] ?? '';

/*
|--------------------------------------------------------------------------
| 4. FUNGSI BANTUAN STORED PROCEDURE
|--------------------------------------------------------------------------
*/

function clearStoredProcedureResults(mysqli $koneksi): void
{
    while ($koneksi->more_results()) {
        if (!$koneksi->next_result()) {
            break;
        }

        $result = $koneksi->store_result();

        if ($result instanceof mysqli_result) {
            $result->free();
        }
    }
}

/*
|--------------------------------------------------------------------------
| 5. PROSES PENGADAAN
|--------------------------------------------------------------------------
*/

try {

    /*
    |--------------------------------------------------------------------------
    | A. MEMBUAT HEADER PENGADAAN
    |--------------------------------------------------------------------------
    */

    if ($action === 'create_header') {

        $vendorId = filter_var(
            $_POST['vendor_idvendor'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($vendorId === false || $vendorId === null || $vendorId < 1) {
            throw new RuntimeException(
                'Vendor wajib dipilih.'
            );
        }

        $userId = (int) $_SESSION['user']['iduser'];

        /*
        | Stored procedure membuat header pengadaan
        | dan mengembalikan ID melalui output parameter @new_po.
        */

        $stmt = $koneksi->prepare(
            'CALL sp_buat_pengadaan(?, ?, @new_po)'
        );

        $stmt->bind_param(
            'ii',
            $userId,
            $vendorId
        );

        $stmt->execute();
        $stmt->close();

        clearStoredProcedureResults($koneksi);

        /*
        | Ambil ID pengadaan yang dibuat oleh stored procedure.
        */

        $result = $koneksi->query(
            'SELECT @new_po AS id'
        );

        if (!$result) {
            throw new RuntimeException(
                'Gagal mengambil ID pengadaan.'
            );
        }

        $row = $result->fetch_assoc();
        $result->free();

        $idPengadaan = (int) ($row['id'] ?? 0);

        if ($idPengadaan < 1) {
            throw new RuntimeException(
                'Pengadaan gagal dibuat.'
            );
        }

        $_SESSION['flash_success'] =
            'Pengadaan berhasil dibuat. Silakan tambahkan detail barang.';

        header(
            'Location: detail.php?id=' . $idPengadaan
        );
        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | B. MENAMBAHKAN DETAIL PENGADAAN
    |--------------------------------------------------------------------------
    */

    if ($action === 'add_detail') {

        $idPengadaan = filter_var(
            $_POST['idpengadaan'] ?? null,
            FILTER_VALIDATE_INT
        );

        $idBarang = filter_var(
            $_POST['idbarang'] ?? null,
            FILTER_VALIDATE_INT
        );

        $jumlah = filter_var(
            $_POST['jumlah'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $idPengadaan === false ||
            $idPengadaan === null ||
            $idPengadaan < 1
        ) {
            throw new RuntimeException(
                'ID pengadaan tidak valid.'
            );
        }

        if (
            $idBarang === false ||
            $idBarang === null ||
            $idBarang < 1
        ) {
            throw new RuntimeException(
                'Barang wajib dipilih.'
            );
        }

        if (
            $jumlah === false ||
            $jumlah === null ||
            $jumlah < 1
        ) {
            throw new RuntimeException(
                'Jumlah barang harus lebih dari nol.'
            );
        }

        /*
        | Stored procedure menambahkan detail pengadaan,
        | mengambil harga barang, menghitung subtotal,
        | serta memperbarui nilai header pengadaan.
        */

        $stmt = $koneksi->prepare(
            'CALL sp_tambah_detail_pengadaan(?, ?, ?)'
        );

        $stmt->bind_param(
            'iii',
            $idPengadaan,
            $idBarang,
            $jumlah
        );

        $stmt->execute();
        $stmt->close();

        clearStoredProcedureResults($koneksi);

        $_SESSION['flash_success'] =
            'Detail pengadaan berhasil ditambahkan dan total diperbarui.';

        header(
            'Location: detail.php?id=' . $idPengadaan
        );
        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | C. AKSI TIDAK DIKENALI
    |--------------------------------------------------------------------------
    */

    throw new RuntimeException(
        'Aksi pengadaan tidak dikenali.'
    );

} catch (Throwable $error) {

    error_log(
        'Pengadaan process error: ' . $error->getMessage()
    );

    $_SESSION['flash_error'] = $error instanceof RuntimeException
        ? $error->getMessage()
        : 'Terjadi kesalahan saat memproses pengadaan. Periksa kembali data dan database.';

    $idPengadaanRedirect = filter_var(
        $_POST['idpengadaan'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (
        $action === 'add_detail' &&
        $idPengadaanRedirect !== false &&
        $idPengadaanRedirect !== null &&
        $idPengadaanRedirect > 0
    ) {
        header(
            'Location: detail.php?id=' . $idPengadaanRedirect
        );
        exit;
    }

    header('Location: create.php');
    exit;
}
?>
