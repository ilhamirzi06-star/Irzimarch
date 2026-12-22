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
// 2. VALIDASI ID PENERIMAAN DAN CSRF
// ==========================================

$idPenerimaan = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$idPenerimaan || $idPenerimaan < 1) {
    header('Location: index.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ==========================================
// 3. KONEKSI DATABASE
// ==========================================

$database = new Database();
$conn = $database->connect();

// ==========================================
// 4. MENGAMBIL DATA PENERIMAAN DARI VIEW
// ==========================================

$statement = $conn->prepare(
    'SELECT *
     FROM vw_penerimaan
     WHERE idpenerimaan = ?'
);

$statement->bind_param('i', $idPenerimaan);
$statement->execute();

$penerimaan = $statement->get_result()->fetch_assoc();
$statement->close();

if (!$penerimaan) {
    http_response_code(404);
    exit('Penerimaan tidak ditemukan.');
}

$idPengadaan = (int) $penerimaan['idpengadaan'];

// ==========================================
// 5. MENGAMBIL SISA DETAIL PENGADAAN DARI VIEW
// ==========================================

$statement = $conn->prepare(
    'SELECT *
     FROM vw_sisa_pengadaan
     WHERE idpengadaan = ?
       AND sisa_pesanan > 0
     ORDER BY nama_barang'
);

$statement->bind_param('i', $idPengadaan);
$statement->execute();

$sisaPengadaan = $statement->get_result();
$statement->close();

// ==========================================
// 6. MENGAMBIL RIWAYAT DETAIL PENERIMAAN DARI VIEW
// ==========================================

$statement = $conn->prepare(
    'SELECT *
     FROM vw_detail_penerimaan
     WHERE idpenerimaan = ?
     ORDER BY iddetail_penerimaan'
);

$statement->bind_param('i', $idPenerimaan);
$statement->execute();

$detailPenerimaan = $statement->get_result();
$statement->close();

// ==========================================
// 7. FUNGSI BANTUAN
// ==========================================

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function rupiah($value)
{
    return 'Rp ' . number_format((float) $value, 0, ',', '.');
}

// ==========================================
// 8. LAYOUT HALAMAN
// ==========================================

require_once __DIR__ . '/../../classes/AppLayout.php';

$layout = new AppLayout('penerimaan');

$layout->renderStart(
    'Detail Penerimaan #' . $idPenerimaan,
    'Penerimaan dapat dilakukan secara parsial maupun seluruhnya.'
);
?>

<?php if (isset($_SESSION['flash_success'])): ?>
    <div class="alert alert-success">
        <?= e($_SESSION['flash_success']); ?>
        <?php unset($_SESSION['flash_success']); ?>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['flash_error'])): ?>
    <div class="alert alert-danger">
        <?= e($_SESSION['flash_error']); ?>
        <?php unset($_SESSION['flash_error']); ?>
    </div>
<?php endif; ?>

<!-- INFORMASI PENERIMAAN -->
<div class="card mb-3">
    <div class="card-body d-flex flex-wrap gap-4">

        <div>
            <small class="text-muted">Pengadaan</small>
            <div class="fw-bold">
                #<?= $idPengadaan; ?>
            </div>
        </div>

        <div>
            <small class="text-muted">Vendor</small>
            <div>
                <?= e($penerimaan['nama_vendor']); ?>
            </div>
        </div>

        <div>
            <small class="text-muted">Tanggal</small>
            <div>
                <?= e($penerimaan['created_at']); ?>
            </div>
        </div>

        <div>
            <small class="text-muted">Status Penerimaan</small>
            <div>
                <?= $penerimaan['status'] === 'S' ? 'Selesai' : 'Diproses'; ?>
            </div>
        </div>

    </div>
</div>

<!-- FORM TAMBAH BARANG DITERIMA -->
<?php if ($penerimaan['status'] !== 'S' && $sisaPengadaan->num_rows > 0): ?>

    <div class="card mb-3">
        <div class="card-body">

            <h5 class="mb-3">Tambah Barang Diterima</h5>

            <form
                method="POST"
                action="proses.php"
                class="row g-3"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['csrf_token']); ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="add_detail"
                >

                <input
                    type="hidden"
                    name="idpenerimaan"
                    value="<?= $idPenerimaan; ?>"
                >

                <div class="col-md-7">
                    <label for="iddetail_pengadaan" class="form-label">
                        Detail Pesanan
                    </label>

                    <select
                        name="iddetail_pengadaan"
                        id="iddetail_pengadaan"
                        class="form-select"
                        required
                    >
                        <option value="">-- Pilih Barang --</option>

                        <?php while ($detail = $sisaPengadaan->fetch_assoc()): ?>
                            <option
                                value="<?= (int) $detail['iddetail_pengadaan']; ?>"
                                data-sisa="<?= (int) $detail['sisa_pesanan']; ?>"
                            >
                                <?= e($detail['nama_barang']); ?>
                                — Dipesan <?= (int) $detail['jumlah_pesanan']; ?>
                                — Diterima <?= (int) $detail['jumlah_diterima']; ?>
                                — Sisa <?= (int) $detail['sisa_pesanan']; ?>
                            </option>
                        <?php endwhile; ?>

                    </select>
                </div>

                <div class="col-md-3">
                    <label for="jumlah_terima" class="form-label">
                        Jumlah Diterima
                    </label>

                    <input
                        type="number"
                        name="jumlah_terima"
                        id="jumlah_terima"
                        min="1"
                        step="1"
                        class="form-control"
                        required
                    >
                </div>

                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        Simpan
                    </button>
                </div>

            </form>

            <small class="text-muted">
                Masukkan jumlah barang yang benar-benar diterima.
                Sistem menghitung seluruh penerimaan sebelumnya dan menolak
                jumlah yang melebihi sisa pesanan. Kartu stok diperbarui
                otomatis melalui trigger.
            </small>

        </div>
    </div>

<?php elseif ($penerimaan['status'] === 'S'): ?>

    <div class="alert alert-success">
        Seluruh kuantitas pengadaan ini sudah diterima.
    </div>

<?php else: ?>

    <div class="alert alert-success">
        Tidak ada sisa barang yang perlu diterima.
    </div>

<?php endif; ?>

<!-- RIWAYAT DETAIL PENERIMAAN -->
<div class="card">
    <div class="card-body table-responsive">

        <h5 class="mb-3">Riwayat Detail Penerimaan Ini</h5>

        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Barang</th>
                    <th>Jumlah</th>
                    <th>Harga Satuan</th>
                    <th>Subtotal</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($detailPenerimaan->num_rows > 0): ?>

                    <?php while ($detail = $detailPenerimaan->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <?= e($detail['nama_barang']); ?>
                            </td>

                            <td>
                                <?= (int) $detail['jumlah_terima']; ?>
                                <?= e($detail['nama_satuan']); ?>
                            </td>

                            <td>
                                <?= rupiah($detail['harga_satuan_terima']); ?>
                            </td>

                            <td>
                                <?= rupiah($detail['sub_total_terima']); ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4" class="text-center text-muted">
                            Belum ada barang yang diterima.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>
        </table>

    </div>
</div>

<div class="mt-3">
    <a href="index.php" class="btn btn-outline-secondary">
        Kembali
    </a>
</div>

<script>
const pilihanDetail = document.getElementById('iddetail_pengadaan');
const inputJumlah = document.getElementById('jumlah_terima');

if (pilihanDetail && inputJumlah) {
    pilihanDetail.addEventListener('change', function () {
        const pilihan = this.options[this.selectedIndex];
        const sisa = pilihan.dataset.sisa || '';

        inputJumlah.max = sisa;
        inputJumlah.value = '';
    });
}
</script>

<?php
$layout->renderEnd();
?>
