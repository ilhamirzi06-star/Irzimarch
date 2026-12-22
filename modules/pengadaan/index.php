<?php
session_start();require_once __DIR__.'/../../config/Database.php';
if(!isset($_SESSION['user']['iduser'])){header('Location: ../../login.php');exit;}
$role=$_SESSION['user']['role']??'';if(!in_array($role,['Administrator','Manajer Gudang','Staf Pengadaan','Master Admin'],true)){http_response_code(403);exit('Akses ditolak.');}
$db=new Database();$c=$db->connect();$rows=$c->query('SELECT * FROM vw_pengadaan ORDER BY idpengadaan DESC');
function e($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}function rp($v){return 'Rp '.number_format((float)$v,0,',','.');}
require_once __DIR__.'/../../classes/AppLayout.php';$l=new AppLayout('pengadaan');$l->renderStart('Data Pengadaan','Pengadaan langsung dapat diproses ke penerimaan tanpa approval.');
?>
<?php if(isset($_SESSION['flash_success'])):?><div class="alert alert-success"><?=e($_SESSION['flash_success']);unset($_SESSION['flash_success']);?></div><?php endif;?>
<?php if(isset($_SESSION['flash_error'])):?><div class="alert alert-danger"><?=e($_SESSION['flash_error']);unset($_SESSION['flash_error']);?></div><?php endif;?>
<div class="d-flex justify-content-end mb-3"><a class="btn btn-primary" href="create.php"><i class="bi bi-plus-lg"></i> Buat Pengadaan</a></div>
<div class="card"><div class="card-body table-responsive"><table class="table table-hover align-middle"><thead><tr><th>ID</th><th>Tanggal</th><th>Vendor</th><th>Pembuat</th><th>Subtotal</th><th>PPN</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
<?php if($rows->num_rows):while($r=$rows->fetch_assoc()):?><tr><td>#<?=$r['idpengadaan']?></td><td><?=e($r['timestamp'])?></td><td><?=e($r['nama_vendor'])?></td><td><?=e($r['username_pembuat'])?></td><td><?=rp($r['subtotal_nilai'])?></td><td><?=e($r['ppn'])?>%</td><td><?=rp($r['total_nilai'])?></td><td><span class="badge <?=$r['status']==='S'?'bg-success':'bg-info text-dark'?>"><?=$r['status']==='S'?'Selesai':'Diproses'?></span></td><td><a class="btn btn-sm btn-outline-primary" href="detail.php?id=<?=$r['idpengadaan']?>">Detail</a></td></tr><?php endwhile;else:?><tr><td colspan="9" class="text-center text-muted">Belum ada pengadaan.</td></tr><?php endif;?>
</tbody></table></div></div>
<?php $l->renderEnd();?>