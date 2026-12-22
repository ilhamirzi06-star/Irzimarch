<?php
session_start();
require_once __DIR__ . '/../../config/Database.php';
if (!isset($_SESSION['user']['iduser'])) { header('Location: ../../login.php'); exit; }
$role = $_SESSION['user']['role'] ?? '';
if (!in_array($role, ['Administrator', 'Master Admin'], true)) { http_response_code(403); exit('Akses ditolak.'); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
    $_SESSION['flash_error'] = 'Permintaan tidak valid.'; header('Location: index.php'); exit;
}
$db = new Database(); $conn = $db->connect();
function kembaliMargin(string $pesan, bool $error = false): void {
    $_SESSION[$error ? 'flash_error' : 'flash_success'] = $pesan;
    header('Location: index.php'); exit;
}
$action = $_POST['action'] ?? '';
try {
    if ($action === 'create') {
        $persen = filter_var($_POST['persen'] ?? null, FILTER_VALIDATE_FLOAT);
        $status = (int)($_POST['status'] ?? 0);
        if ($persen === false || $persen < 0 || $persen > 100 || !in_array($status, [0,1], true)) throw new RuntimeException('Persentase margin tidak valid.');
        $uid = (int)$_SESSION['user']['iduser'];
        // Insert nonaktif dulu agar tidak pernah ada dua margin aktif.
        $st = $conn->prepare('INSERT INTO margin_penjualan(persen,status,iduser) VALUES(?,0,?)');
        $st->bind_param('di', $persen, $uid); $st->execute(); $newId = $conn->insert_id; $st->close();
        if ($status === 1) {
            $st = $conn->prepare('CALL sp_aktifkan_margin_penjualan(?)'); $st->bind_param('i', $newId); $st->execute(); $st->close();
            while ($conn->more_results() && $conn->next_result()) { if ($r=$conn->store_result()) $r->free(); }
        }
        kembaliMargin('Margin berhasil ditambahkan.');
    }
    if ($action === 'update') {
        $id = filter_var($_POST['idmargin_penjualan'] ?? null, FILTER_VALIDATE_INT);
        $persen = filter_var($_POST['persen'] ?? null, FILTER_VALIDATE_FLOAT);
        $status = (int)($_POST['status'] ?? 0);
        if (!$id || $persen === false || $persen < 0 || $persen > 100 || !in_array($status,[0,1],true)) throw new RuntimeException('Data margin tidak valid.');
        $st=$conn->prepare('UPDATE margin_penjualan SET persen=? WHERE idmargin_penjualan=?');$st->bind_param('di',$persen,$id);$st->execute();$affected=$st->affected_rows;$st->close();
        if ($status === 1) {
            $st=$conn->prepare('CALL sp_aktifkan_margin_penjualan(?)');$st->bind_param('i',$id);$st->execute();$st->close();
            while($conn->more_results()&&$conn->next_result()){if($r=$conn->store_result())$r->free();}
        } else {
            $st=$conn->prepare('UPDATE margin_penjualan SET status=0 WHERE idmargin_penjualan=?');$st->bind_param('i',$id);$st->execute();$st->close();
        }
        kembaliMargin('Margin berhasil diperbarui.');
    }
    if ($action === 'delete') {
        $id=filter_var($_POST['idmargin_penjualan']??null,FILTER_VALIDATE_INT);if(!$id)throw new RuntimeException('ID margin tidak valid.');
        $st=$conn->prepare('SELECT status FROM margin_penjualan WHERE idmargin_penjualan=?');$st->bind_param('i',$id);$st->execute();$row=$st->get_result()->fetch_assoc();$st->close();
        if(!$row)throw new RuntimeException('Margin tidak ditemukan.');
        if((int)$row['status']===1)throw new RuntimeException('Margin aktif tidak boleh dihapus. Aktifkan margin lain terlebih dahulu.');
        $st=$conn->prepare('DELETE FROM margin_penjualan WHERE idmargin_penjualan=?');$st->bind_param('i',$id);$st->execute();$st->close();
        kembaliMargin('Margin berhasil dihapus.');
    }
    throw new RuntimeException('Aksi tidak dikenal.');
} catch (Throwable $e) {
    error_log('Margin penjualan: '.$e->getMessage()); kembaliMargin($e->getMessage(), true);
}
