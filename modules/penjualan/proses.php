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
    'Kasir / Staf Penjualan'
];

if (!in_array($role, $allowedRoles, true)) {
    http_response_code(403);
    exit('Akses ditolak.');
}

// ==========================================
// 2. VALIDASI REQUEST DAN CSRF TOKEN
// ==========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$tokenSession = $_SESSION['csrf_token'] ?? '';
$tokenForm = $_POST['csrf_token'] ?? '';

if (!$tokenSession || !hash_equals($tokenSession, $tokenForm)) {
    $_SESSION['flash_error'] = 'Permintaan tidak valid.';
    header('Location: index.php');
    exit;
}

$idPenjualan = filter_var(
    $_POST['idpenjualan'] ?? null,
    FILTER_VALIDATE_INT
);

$aksi = $_POST['aksi'] ?? 'tambah_detail';

try {
    if (!$idPenjualan || $idPenjualan < 1) {
        throw new RuntimeException('ID penjualan tidak valid.');
    }

    $database = new Database();
    $conn = $database->connect();

    if ($aksi === 'selesaikan') {
        // Penyelesaian transaksi dilakukan melalui Stored Procedure.
        $statement = $conn->prepare(
            'CALL sp_selesaikan_penjualan(?)'
        );
        $statement->bind_param('i', $idPenjualan);
        $statement->execute();

        $result = $statement->get_result();
        $hasil = $result ? $result->fetch_assoc() : null;
        if ($result) {
            $result->free();
        }
        $statement->close();

        while ($conn->more_results() && $conn->next_result()) {
            if ($nextResult = $conn->store_result()) {
                $nextResult->free();
            }
        }

        if (!$hasil || (int) ($hasil['berhasil'] ?? 0) !== 1) {
            throw new RuntimeException(
                $hasil['pesan'] ?? 'Transaksi gagal diselesaikan.'
            );
        }

        $_SESSION['flash_success'] = 'Transaksi berhasil diselesaikan. Nota siap dicetak.';
        header('Location: nota.php?id=' . $idPenjualan);
        exit;
    }

    if ($aksi !== 'tambah_detail') {
        throw new RuntimeException('Aksi tidak dikenal.');
    }

    $idBarang = filter_var(
        $_POST['idbarang'] ?? null,
        FILTER_VALIDATE_INT
    );

    $jumlah = filter_var(
        $_POST['jumlah'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$idBarang || !$jumlah || $jumlah < 1) {
        throw new RuntimeException(
            'Barang dan jumlah harus diisi dengan benar.'
        );
    }

    $statement = $conn->prepare(
        'CALL sp_tambah_detail_penjualan(?, ?, ?)'
    );

    $statement->bind_param(
        'iii',
        $idPenjualan,
        $idBarang,
        $jumlah
    );

    $statement->execute();

    $result = $statement->get_result();
    $hasil = $result ? $result->fetch_assoc() : null;
    if ($result) {
        $result->free();
    }

    $statement->close();

    if (!$hasil || (int) ($hasil['berhasil'] ?? 0) !== 1) {
        throw new RuntimeException(
            $hasil['pesan'] ?? 'Detail penjualan gagal ditambahkan.'
        );
    }

    while ($conn->more_results() && $conn->next_result()) {
        if ($nextResult = $conn->store_result()) {
            $nextResult->free();
        }
    }

    $_SESSION['flash_success'] =
        'Detail penjualan berhasil ditambahkan. Subtotal, total, dan kartu stok diperbarui.';

    header('Location: detail.php?id=' . $idPenjualan);
    exit;

} catch (Throwable $error) {
    error_log('Proses penjualan gagal: ' . $error->getMessage());

    $_SESSION['flash_error'] = $error->getMessage();

    header('Location: detail.php?id=' . (int) $idPenjualan);
    exit;
}
