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
// 2. KONEKSI DATABASE
// ==========================================

$database = new Database();
$conn = $database->connect();

$idUser = (int) $_SESSION['user']['iduser'];

// ==========================================
// 3. MEMBUAT TRANSAKSI PENJUALAN BARU DENGAN STATUS PROSES MELALUI SP
// ==========================================

try {
    $statement = $conn->prepare('CALL sp_buat_penjualan(?)');
    $statement->bind_param('i', $idUser);
    $statement->execute();

    $result = $statement->get_result();
    $penjualan = $result ? $result->fetch_assoc() : null;

    $statement->close();

    // Membersihkan hasil prosedur yang masih tersisa.
    while ($conn->more_results() && $conn->next_result()) {
        if ($nextResult = $conn->store_result()) {
            $nextResult->free();
        }
    }

    if (!$penjualan || empty($penjualan['idpenjualan'])) {
        throw new RuntimeException(
            'Penjualan gagal dibuat. Pastikan terdapat tepat satu margin aktif.'
        );
    }

    header(
        'Location: detail.php?id=' . (int) $penjualan['idpenjualan']
    );
    exit;

} catch (Throwable $error) {
    error_log('Gagal membuat penjualan: ' . $error->getMessage());

    $_SESSION['flash_error'] = $error->getMessage();

    header('Location: index.php');
    exit;
}
