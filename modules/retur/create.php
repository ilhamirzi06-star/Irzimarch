<?php
session_start();require_once __DIR__.'/../../config/Database.php';if(!isset($_SESSION['user']['iduser'])){header('Location: ../../login.php');exit;}
$db=new Database();$conn=$db->connect();function e($v):string{return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
$sql="SELECT dp.iddetail_penerimaan,dp.idpenerimaan,dp.jumlah_terima,dp.nama_barang,dp.nama_satuan,COALESCE((SELECT SUM(dr.jumlah) FROM detail_retur dr WHERE dr.iddetail_penerimaan=dp.iddetail_penerimaan),0) sudah_diretur FROM vw_detail_penerimaan dp JOIN penerimaan p ON p.idpenerimaan=dp.idpenerimaan WHERE p.status='S' ORDER BY dp.idpenerimaan DESC";
$res=$conn->query($sql);if(!$res){error_log($conn->error);die('Gagal mengambil detail penerimaan.');}$items=[];while($r=$res->fetch_assoc()){$r['sisa']=(int)$r['jumlah_terima']-(int)$r['sudah_diretur'];if($r['sisa']>0)$items[]=$r;}
?>
<?php require_once __DIR__.'/../../classes/AppLayout.php';$layout=new AppLayout('retur');$layout->renderStart('Buat Retur','Pilih barang dari penerimaan selesai yang akan dikembalikan.'); ?>
<div class="card border-0 shadow-sm"><div class="card-body p-4"><?php if(!$items):?><div class="text-center text-muted py-5">Tidak ada barang yang masih dapat diretur.<br><a href="index.php" class="btn btn-outline-secondary mt-3">Kembali</a></div><?php else:?>
<form method="post" action="proses.php" id="formRetur"><div class="alert alert-info">Jumlah retur tidak boleh melebihi sisa barang yang belum pernah diretur. Stok diperbarui otomatis oleh trigger database.</div><div class="table-responsive"><table class="table align-middle"><thead class="table-light"><tr><th>Pilih</th><th>Penerimaan</th><th>Barang</th><th>Sisa</th><th>Jumlah Retur</th><th>Alasan</th></tr></thead><tbody>
<?php foreach($items as $it):$id=(int)$it['iddetail_penerimaan'];?><tr><td><input class="form-check-input" type="checkbox" name="pilih[]" value="<?=$id?>" onchange="toggleRow(this)"></td><td>#<?=(int)$it['idpenerimaan']?></td><td><b><?=e($it['nama_barang'])?></b><br><small class="text-muted"><?=e($it['nama_satuan'])?></small></td><td><?=(int)$it['sisa']?></td><td><input class="form-control form-control-sm qty" type="number" name="jumlah[<?=$id?>]" min="1" max="<?=(int)$it['sisa']?>" value="1" disabled></td><td><input class="form-control form-control-sm alasan" name="alasan[<?=$id?>]" maxlength="200" placeholder="Alasan retur" disabled></td></tr><?php endforeach;?></tbody></table></div><div class="d-flex justify-content-end gap-2"><a href="index.php" class="btn btn-light">Batal</a><button class="btn btn-brand" type="submit">Simpan Retur</button></div></form><script>
let selectedReceipt = null;
function toggleRow(c){
 const row=c.closest('tr');
 const receipt=row.cells[1].textContent.trim();
 if(c.checked){
  if(selectedReceipt && selectedReceipt!==receipt){c.checked=false;alert('Dalam satu transaksi retur, pilih barang dari penerimaan yang sama.');return;}
  selectedReceipt=receipt;
 } else if(!document.querySelector('input[name="pilih[]"]:checked')) {selectedReceipt=null;}
 row.querySelectorAll('.qty,.alasan').forEach(x=>{x.disabled=!c.checked;x.required=c.checked;});
 document.querySelectorAll('input[name="pilih[]"]').forEach(box=>{if(!box.checked){box.disabled=!!selectedReceipt && box.closest('tr').cells[1].textContent.trim()!==selectedReceipt;}});
}
</script><?php endif;?></div></div>
<?php $layout->renderEnd(); ?>
