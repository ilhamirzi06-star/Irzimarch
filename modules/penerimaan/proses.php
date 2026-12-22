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
// 2. FUNGSI BANTUAN
// ==========================================

function redirectPenerimaan(
    string $url,
    string $type,
    string $message
): void {
    $_SESSION[$type] = $message;
    header('Location: ' . $url);
    exit;
}

function validPositiveInteger($value): bool
{
    if (!is_scalar($value) || $value === '') {
        return false;
    }

    $number = filter_var($value, FILTER_VALIDATE_INT);

    return $number !== false && $number > 0;
}

// ==========================================
// 3. VALIDASI REQUEST DAN CSRF TOKEN
// ==========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectPenerimaan(
        'index.php',
        'flash_error',
        'Permintaan tidak valid.'
    );
}

$sessionToken = $_SESSION['csrf_token'] ?? '';
$postToken = $_POST['csrf_token'] ?? '';

if (
    !is_string($sessionToken) ||
    !is_string($postToken) ||
    $sessionToken === '' ||
    !hash_equals($sessionToken, $postToken)
) {
    redirectPenerimaan(
        'index.php',
        'flash_error',
        'Token keamanan tidak valid. Silakan coba kembali.'
    );
}

$action = $_POST['action'] ?? '';

if (!in_array($action, ['create_header', 'add_detail'], true)) {
    redirectPenerimaan(
        'index.php',
        'flash_error',
        'Aksi penerimaan tidak dikenal.'
    );
}

// ==========================================
// 4. KONEKSI DATABASE
// ==========================================

$database = new Database();
$koneksi = $database->connect();

$userId = (int) $_SESSION['user']['iduser'];
$transactionStarted = false;

try {
    $koneksi->begin_transaction();
    $transactionStarted = true;

    // ==========================================
    // A. MEMBUAT / MENGGUNAKAN HEADER PENERIMAAN
    // ==========================================

    if ($action === 'create_header') {
        $idPengadaan = filter_var(
            $_POST['idpengadaan'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $idPengadaan === false ||
            $idPengadaan === null ||
            $idPengadaan < 1
        ) {
            throw new RuntimeException('Pengadaan wajib dipilih.');
        }

        // Kunci PO agar dua proses penerimaan tidak berjalan bersamaan.
        $stmtPO = $koneksi->prepare(
            "SELECT idpengadaan, status
             FROM pengadaan
             WHERE idpengadaan = ?
             FOR UPDATE"
        );

        $stmtPO->bind_param('i', $idPengadaan);
        $stmtPO->execute();

        $pengadaan = $stmtPO->get_result()->fetch_assoc();
        $stmtPO->close();

        if (!$pengadaan) {
            throw new RuntimeException('Data pengadaan tidak ditemukan.');
        }

        if ($pengadaan['status'] === 'S') {
            throw new RuntimeException(
                'Pengadaan sudah selesai dan tidak dapat menerima barang lagi.'
            );
        }

        // Pastikan PO masih memiliki sisa barang berdasarkan view.
        $stmtSisa = $koneksi->prepare(
            "SELECT COUNT(*) AS jumlah_sisa
             FROM vw_sisa_pengadaan
             WHERE idpengadaan = ?
               AND sisa_pesanan > 0"
        );

        $stmtSisa->bind_param('i', $idPengadaan);
        $stmtSisa->execute();

        $jumlahSisa = (int) $stmtSisa
            ->get_result()
            ->fetch_assoc()['jumlah_sisa'];

        $stmtSisa->close();

        if ($jumlahSisa === 0) {
            throw new RuntimeException(
                'Pengadaan tidak memiliki sisa barang untuk diterima.'
            );
        }

        /*
         * Cegah header kosong berulang.
         * Jika masih ada header P tanpa detail, gunakan kembali header tersebut.
         */
        $stmtHeaderKosong = $koneksi->prepare(
            "SELECT p.idpenerimaan
             FROM penerimaan p
             LEFT JOIN detail_penerimaan dp
                ON dp.idpenerimaan = p.idpenerimaan
             WHERE p.idpengadaan = ?
               AND p.status = 'P'
             GROUP BY p.idpenerimaan
             HAVING COUNT(dp.iddetail_penerimaan) = 0
             ORDER BY p.idpenerimaan DESC
             LIMIT 1"
        );

        $stmtHeaderKosong->bind_param('i', $idPengadaan);
        $stmtHeaderKosong->execute();

        $headerKosong = $stmtHeaderKosong
            ->get_result()
            ->fetch_assoc();

        $stmtHeaderKosong->close();

        if ($headerKosong) {
            $idPenerimaanBaru = (int) $headerKosong['idpenerimaan'];

            $koneksi->commit();
            $transactionStarted = false;

            redirectPenerimaan(
                'detail.php?id=' . $idPenerimaanBaru,
                'flash_success',
                'Melanjutkan transaksi penerimaan yang belum memiliki detail.'
            );
        }

        // Buat header baru jika belum ada header kosong.
        $statusPenerimaan = 'P';

        $stmtHeader = $koneksi->prepare(
            "INSERT INTO penerimaan (
                status,
                idpengadaan,
                iduser
            ) VALUES (?, ?, ?)"
        );

        $stmtHeader->bind_param(
            'sii',
            $statusPenerimaan,
            $idPengadaan,
            $userId
        );

        $stmtHeader->execute();
        $idPenerimaanBaru = (int) $koneksi->insert_id;
        $stmtHeader->close();

        if ($idPenerimaanBaru < 1) {
            throw new RuntimeException('Header penerimaan gagal dibuat.');
        }

        $koneksi->commit();
        $transactionStarted = false;

        redirectPenerimaan(
            'detail.php?id=' . $idPenerimaanBaru,
            'flash_success',
            'Header penerimaan berhasil dibuat. Silakan masukkan jumlah barang yang diterima.'
        );
    }

    // ==========================================
    // B. MENAMBAHKAN DETAIL BARANG DITERIMA
    // ==========================================

    if ($action === 'add_detail') {
        $idPenerimaan = filter_var(
            $_POST['idpenerimaan'] ?? null,
            FILTER_VALIDATE_INT
        );

        $idDetailPengadaan = filter_var(
            $_POST['iddetail_pengadaan'] ?? null,
            FILTER_VALIDATE_INT
        );

        $jumlahTerima = filter_var(
            $_POST['jumlah_terima'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!validPositiveInteger($idPenerimaan)) {
            throw new RuntimeException('ID penerimaan tidak valid.');
        }

        if (!validPositiveInteger($idDetailPengadaan)) {
            throw new RuntimeException('Barang pengadaan wajib dipilih.');
        }

        if (!validPositiveInteger($jumlahTerima)) {
            throw new RuntimeException(
                'Jumlah barang yang diterima harus lebih dari nol.'
            );
        }

        // Ambil ID PO dari header penerimaan.
        $stmtInfoPenerimaan = $koneksi->prepare(
            "SELECT idpengadaan
             FROM penerimaan
             WHERE idpenerimaan = ?"
        );

        $stmtInfoPenerimaan->bind_param('i', $idPenerimaan);
        $stmtInfoPenerimaan->execute();

        $infoPenerimaan = $stmtInfoPenerimaan
            ->get_result()
            ->fetch_assoc();

        $stmtInfoPenerimaan->close();

        if (!$infoPenerimaan) {
            throw new RuntimeException('Data penerimaan tidak ditemukan.');
        }

        $idPengadaan = (int) $infoPenerimaan['idpengadaan'];

        // Kunci PO terlebih dahulu untuk mencegah penerimaan bersamaan.
        $stmtPO = $koneksi->prepare(
            "SELECT idpengadaan, status
             FROM pengadaan
             WHERE idpengadaan = ?
             FOR UPDATE"
        );

        $stmtPO->bind_param('i', $idPengadaan);
        $stmtPO->execute();

        $pengadaan = $stmtPO->get_result()->fetch_assoc();
        $stmtPO->close();

        if (!$pengadaan) {
            throw new RuntimeException('Data pengadaan tidak ditemukan.');
        }

        if ($pengadaan['status'] === 'S') {
            throw new RuntimeException('Pengadaan sudah selesai.');
        }

        // Kunci dan validasi header penerimaan.
        $stmtPenerimaan = $koneksi->prepare(
            "SELECT idpenerimaan, idpengadaan, status
             FROM penerimaan
             WHERE idpenerimaan = ?
             FOR UPDATE"
        );

        $stmtPenerimaan->bind_param('i', $idPenerimaan);
        $stmtPenerimaan->execute();

        $penerimaan = $stmtPenerimaan
            ->get_result()
            ->fetch_assoc();

        $stmtPenerimaan->close();

        if (!$penerimaan || (int) $penerimaan['idpengadaan'] !== $idPengadaan) {
            throw new RuntimeException('Header penerimaan tidak valid.');
        }

        if ($penerimaan['status'] === 'S') {
            throw new RuntimeException(
                'Penerimaan sudah selesai dan tidak dapat diubah.'
            );
        }

        // Ambil sisa terkini dari view berdasarkan detail PO.
        $stmtDetailPO = $koneksi->prepare(
            "SELECT
                iddetail_pengadaan,
                idbarang,
                harga_satuan,
                jumlah_pesanan,
                jumlah_diterima,
                sisa_pesanan
             FROM vw_sisa_pengadaan
             WHERE iddetail_pengadaan = ?
               AND idpengadaan = ?
             FOR UPDATE"
        );

        $stmtDetailPO->bind_param(
            'ii',
            $idDetailPengadaan,
            $idPengadaan
        );

        $stmtDetailPO->execute();

        $detailPO = $stmtDetailPO
            ->get_result()
            ->fetch_assoc();

        $stmtDetailPO->close();

        if (!$detailPO) {
            throw new RuntimeException(
                'Barang tidak ditemukan dalam detail pengadaan ini.'
            );
        }

        $sisaPesanan = (int) $detailPO['sisa_pesanan'];

        if ($sisaPesanan <= 0) {
            throw new RuntimeException(
                'Barang ini sudah diterima seluruhnya.'
            );
        }

        if ($jumlahTerima > $sisaPesanan) {
            throw new RuntimeException(
                'Jumlah penerimaan melebihi sisa pesanan. Sisa barang: ' .
                $sisaPesanan
            );
        }

        $idBarang = (int) $detailPO['idbarang'];
        $hargaSatuan = (float) $detailPO['harga_satuan'];
        $subTotalTerima = $hargaSatuan * $jumlahTerima;

        /*
         * Simpan detail penerimaan.
         * Trigger trg_kartu_stok_masuk akan mencatat barang masuk otomatis.
         * Jangan INSERT kartu_stok secara manual agar stok tidak tercatat dua kali.
         */
        $stmtInsertDetail = $koneksi->prepare(
            "INSERT INTO detail_penerimaan (
                idpenerimaan,
                iddetail_pengadaan,
                barang_idbarang,
                jumlah_terima,
                harga_satuan_terima,
                sub_total_terima
            ) VALUES (?, ?, ?, ?, ?, ?)"
        );

        $stmtInsertDetail->bind_param(
            'iiiidd',
            $idPenerimaan,
            $idDetailPengadaan,
            $idBarang,
            $jumlahTerima,
            $hargaSatuan,
            $subTotalTerima
        );

        $stmtInsertDetail->execute();
        $stmtInsertDetail->close();

        // Hapus header kosong lain untuk PO yang sama agar tidak menumpuk.
        $stmtHapusHeaderKosong = $koneksi->prepare(
            "DELETE p
             FROM penerimaan p
             LEFT JOIN detail_penerimaan dp
                ON dp.idpenerimaan = p.idpenerimaan
             WHERE p.idpengadaan = ?
               AND p.idpenerimaan <> ?
               AND p.status = 'P'
               AND dp.iddetail_penerimaan IS NULL"
        );

        $stmtHapusHeaderKosong->bind_param(
            'ii',
            $idPengadaan,
            $idPenerimaan
        );

        $stmtHapusHeaderKosong->execute();
        $stmtHapusHeaderKosong->close();

        // Hitung ulang seluruh sisa detail PO setelah INSERT.
        $stmtCekSisa = $koneksi->prepare(
            "SELECT
                COUNT(*) AS jumlah_detail,
                SUM(
                    CASE
                        WHEN sisa_pesanan > 0 THEN 1
                        ELSE 0
                    END
                ) AS jumlah_detail_bersisa,
                SUM(sisa_pesanan) AS total_sisa
             FROM vw_sisa_pengadaan
             WHERE idpengadaan = ?"
        );

        $stmtCekSisa->bind_param('i', $idPengadaan);
        $stmtCekSisa->execute();

        $hasilSisa = $stmtCekSisa
            ->get_result()
            ->fetch_assoc();

        $stmtCekSisa->close();

        if (!$hasilSisa || (int) $hasilSisa['jumlah_detail'] === 0) {
            throw new RuntimeException(
                'Detail pengadaan tidak ditemukan untuk menghitung sisa barang.'
            );
        }

        $jumlahDetailBersisa = (int) $hasilSisa['jumlah_detail_bersisa'];
        $totalSisa = (int) $hasilSisa['total_sisa'];

        if ($jumlahDetailBersisa === 0 && $totalSisa === 0) {
            // Semua barang pada PO sudah diterima.
            $stmtUpdatePO = $koneksi->prepare(
                "UPDATE pengadaan
                 SET status = 'S'
                 WHERE idpengadaan = ?"
            );

            $stmtUpdatePO->bind_param('i', $idPengadaan);
            $stmtUpdatePO->execute();
            $stmtUpdatePO->close();

            // Selesaikan hanya header penerimaan yang memiliki detail.
            $stmtUpdatePenerimaan = $koneksi->prepare(
                "UPDATE penerimaan p
                 INNER JOIN (
                    SELECT DISTINCT idpenerimaan
                    FROM detail_penerimaan
                 ) dp
                    ON dp.idpenerimaan = p.idpenerimaan
                 SET p.status = 'S'
                 WHERE p.idpengadaan = ?"
            );

            $stmtUpdatePenerimaan->bind_param('i', $idPengadaan);
            $stmtUpdatePenerimaan->execute();
            $stmtUpdatePenerimaan->close();

            $pesanSukses =
                'Barang berhasil diterima. Seluruh pesanan pengadaan telah selesai.';
        } else {
            // Masih ada barang yang belum diterima.
            $pesanSukses =
                'Barang berhasil diterima. Masih ada sisa pesanan sebanyak ' .
                $totalSisa . ' barang.';
        }

        $koneksi->commit();
        $transactionStarted = false;

        redirectPenerimaan(
            'detail.php?id=' . $idPenerimaan,
            'flash_success',
            $pesanSukses
        );
    }

} catch (Throwable $error) {
    if ($transactionStarted) {
        try {
            $koneksi->rollback();
        } catch (Throwable $rollbackError) {
            error_log(
                'Rollback penerimaan gagal: ' .
                $rollbackError->getMessage()
            );
        }
    }

    error_log(
        'Penerimaan process error: ' . $error->getMessage()
    );

    $idPenerimaanRedirect = filter_var(
        $_POST['idpenerimaan'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (
        $action === 'add_detail' &&
        $idPenerimaanRedirect !== false &&
        $idPenerimaanRedirect !== null &&
        $idPenerimaanRedirect > 0
    ) {
        redirectPenerimaan(
            'detail.php?id=' . $idPenerimaanRedirect,
            'flash_error',
            $error instanceof RuntimeException
                ? $error->getMessage()
                : 'Terjadi kesalahan saat menyimpan detail penerimaan.'
        );
    }

    redirectPenerimaan(
        'index.php',
        'flash_error',
        $error instanceof RuntimeException
            ? $error->getMessage()
            : 'Terjadi kesalahan saat memproses penerimaan.'
    );
}
?>
