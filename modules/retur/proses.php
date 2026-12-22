<?php
session_start();

require_once __DIR__ . '/../../config/Database.php';

/*
|--------------------------------------------------------------------------
| 1. VALIDASI LOGIN DAN REQUEST
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user']['iduser'])) {
    header('Location: ../../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['flash_error'] = 'Permintaan tidak valid.';
    header('Location: index.php');
    exit;
}

/*
|--------------------------------------------------------------------------
| 2. AMBIL DATA FORM
|--------------------------------------------------------------------------
*/

$pilih = $_POST['pilih'] ?? [];
$jumlah = $_POST['jumlah'] ?? [];
$alasan = $_POST['alasan'] ?? [];

if (
    !is_array($pilih) ||
    count($pilih) === 0 ||
    !is_array($jumlah) ||
    !is_array($alasan)
) {
    $_SESSION['flash_error'] = 'Pilih minimal satu barang untuk diretur.';
    header('Location: create.php');
    exit;
}

/*
|--------------------------------------------------------------------------
| 3. KONEKSI DATABASE
|--------------------------------------------------------------------------
*/

$database = new Database();
$koneksi = $database->connect();

$userId = (int) $_SESSION['user']['iduser'];
$transactionStarted = false;

try {

    $koneksi->begin_transaction();
    $transactionStarted = true;

    /*
    |--------------------------------------------------------------------------
    | 4. VALIDASI DETAIL PENERIMAAN PERTAMA
    |--------------------------------------------------------------------------
    |
    | Semua detail dalam satu transaksi retur harus berasal
    | dari penerimaan yang sama.
    |
    */

    $firstDetailId = filter_var(
        $pilih[0] ?? null,
        FILTER_VALIDATE_INT
    );

    if (
        $firstDetailId === false ||
        $firstDetailId === null ||
        $firstDetailId < 1
    ) {
        throw new RuntimeException(
            'Detail penerimaan tidak valid.'
        );
    }

    $stmtFirst = $koneksi->prepare(
        "SELECT idpenerimaan
         FROM detail_penerimaan
         WHERE iddetail_penerimaan = ?
         FOR UPDATE"
    );

    $stmtFirst->bind_param(
        'i',
        $firstDetailId
    );

    $stmtFirst->execute();

    $firstReceipt = $stmtFirst
        ->get_result()
        ->fetch_assoc();

    $stmtFirst->close();

    if (!$firstReceipt) {
        throw new RuntimeException(
            'Detail penerimaan tidak ditemukan.'
        );
    }

    $idPenerimaan = (int) $firstReceipt['idpenerimaan'];

    /*
    |--------------------------------------------------------------------------
    | 5. VALIDASI SELURUH BARANG RETUR
    |--------------------------------------------------------------------------
    */

    $items = [];
    $selectedIds = [];

    foreach ($pilih as $rawId) {

        $detailId = filter_var(
            $rawId,
            FILTER_VALIDATE_INT
        );

        if (
            $detailId === false ||
            $detailId === null ||
            $detailId < 1
        ) {
            throw new RuntimeException(
                'ID detail penerimaan tidak valid.'
            );
        }

        if (isset($selectedIds[$detailId])) {
            throw new RuntimeException(
                'Detail barang yang sama tidak boleh dipilih dua kali.'
            );
        }

        $selectedIds[$detailId] = true;

        $jumlahRaw = $jumlah[$detailId] ?? null;
        $alasanRaw = $alasan[$detailId] ?? '';

        $qty = filter_var(
            $jumlahRaw,
            FILTER_VALIDATE_INT
        );

        $reason = trim(
            is_scalar($alasanRaw) ? (string) $alasanRaw : ''
        );

        if (
            $qty === false ||
            $qty === null ||
            $qty < 1 ||
            $reason === ''
        ) {
            throw new RuntimeException(
                'Jumlah dan alasan retur wajib diisi dengan benar.'
            );
        }

        /*
        | Periksa jumlah yang diterima, status penerimaan,
        | dan jumlah yang sudah pernah diretur.
        */

        $stmtCheck = $koneksi->prepare(
            "SELECT
                dp.idpenerimaan,
                dp.jumlah_terima,
                p.status,
                COALESCE(
                    (
                        SELECT SUM(dr.jumlah)
                        FROM detail_retur dr
                        WHERE dr.iddetail_penerimaan = dp.iddetail_penerimaan
                    ),
                    0
                ) AS sudah_diretur
             FROM detail_penerimaan dp
             INNER JOIN penerimaan p
                ON p.idpenerimaan = dp.idpenerimaan
             WHERE dp.iddetail_penerimaan = ?
             FOR UPDATE"
        );

        $stmtCheck->bind_param(
            'i',
            $detailId
        );

        $stmtCheck->execute();

        $detail = $stmtCheck
            ->get_result()
            ->fetch_assoc();

        $stmtCheck->close();

        if (!$detail) {
            throw new RuntimeException(
                'Detail penerimaan tidak ditemukan.'
            );
        }

        if ($detail['status'] !== 'S') {
            throw new RuntimeException(
                'Retur hanya dapat dilakukan dari penerimaan yang sudah selesai.'
            );
        }

        if ((int) $detail['idpenerimaan'] !== $idPenerimaan) {
            throw new RuntimeException(
                'Semua barang retur harus berasal dari penerimaan yang sama.'
            );
        }

        $jumlahDiterima = (int) $detail['jumlah_terima'];
        $jumlahSudahDiretur = (int) $detail['sudah_diretur'];
        $sisaRetur = $jumlahDiterima - $jumlahSudahDiretur;

        if ($qty > $sisaRetur) {
            throw new RuntimeException(
                'Jumlah retur melebihi sisa barang yang masih dapat diretur.'
            );
        }

        $items[] = [
            'iddetail_penerimaan' => $detailId,
            'jumlah' => $qty,
            'alasan' => $reason
        ];
    }

    if (count($items) === 0) {
        throw new RuntimeException(
            'Tidak ada barang yang diproses untuk retur.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 6. MEMBUAT HEADER RETUR
    |--------------------------------------------------------------------------
    */

    $stmtHeader = $koneksi->prepare(
        "INSERT INTO retur (
            idpenerimaan,
            iduser
        ) VALUES (?, ?)"
    );

    $stmtHeader->bind_param(
        'ii',
        $idPenerimaan,
        $userId
    );

    $stmtHeader->execute();

    $idRetur = (int) $koneksi->insert_id;

    $stmtHeader->close();

    if ($idRetur < 1) {
        throw new RuntimeException(
            'Header retur gagal dibuat.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 7. MENYIMPAN DETAIL RETUR
    |--------------------------------------------------------------------------
    */

    $stmtDetail = $koneksi->prepare(
        "INSERT INTO detail_retur (
            jumlah,
            alasan,
            idretur,
            iddetail_penerimaan
        ) VALUES (?, ?, ?, ?)"
    );

    foreach ($items as $item) {

        $jumlahRetur = $item['jumlah'];
        $alasanRetur = $item['alasan'];
        $detailPenerimaanId = $item['iddetail_penerimaan'];

        $stmtDetail->bind_param(
            'isii',
            $jumlahRetur,
            $alasanRetur,
            $idRetur,
            $detailPenerimaanId
        );

        $stmtDetail->execute();
    }

    $stmtDetail->close();

    /*
    |--------------------------------------------------------------------------
    | 8. COMMIT TRANSAKSI
    |--------------------------------------------------------------------------
    */

    $koneksi->commit();
    $transactionStarted = false;

    $_SESSION['flash_success'] = 'Retur barang berhasil disimpan.';

    header('Location: index.php?pesan=berhasil');
    exit;

} catch (Throwable $error) {

    if ($transactionStarted) {
        try {
            $koneksi->rollback();
        } catch (Throwable $rollbackError) {
            error_log(
                'Rollback retur gagal: ' .
                $rollbackError->getMessage()
            );
        }
    }

    error_log(
        'Retur process error: ' . $error->getMessage()
    );

    $_SESSION['flash_error'] = $error instanceof RuntimeException
        ? $error->getMessage()
        : 'Terjadi kesalahan saat memproses retur. Periksa kembali data database.';

    header('Location: create.php?pesan=gagal');
    exit;
}
?>
