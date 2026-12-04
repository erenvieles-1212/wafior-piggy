<?php
require dirname(__DIR__).'/config/ui.php'; protect();
$id=trim($_GET['id']??'');
$error=writeForm(function() use($id){
    $old=query('SELECT status,xmin::text AS versi FROM pesanan WHERE id_pesanan=? FOR UPDATE',[$id])->fetch();
    if (!$old || $old['versi']!==value('versi')) { throw new DomainException('Pesanan berubah. Muat ulang dan periksa data terbaru.'); }
    if (!in_array($old['status'],['baru','diproses','dikirim'],true)) { throw new DomainException('Pesanan sudah ditutup.'); }
    query('UPDATE pesanan SET status=?,catatan=? WHERE id_pesanan=?',[requiredValue('status'),value('catatan'),$id]);
},'/pesanan/edit.php?id='.urlencode($id),'Pesanan diperbarui.');
$r=query('SELECT o.*,o.xmin::text AS versi,c.nama,p.nama_platform,r.metode_pengiriman,s.deskripsi_khusus,s.deadline,s.persentase_dp
 FROM pesanan o JOIN customer c USING(id_customer) JOIN platform p USING(id_platform)
 LEFT JOIN pesanan_reguler r ON o.id_pesanan=r.id_pesanan LEFT JOIN pesanan_custom s ON o.id_pesanan=s.id_pesanan
 WHERE o.id_pesanan=?',[$id])->fetch();
if (!$r) { http_response_code(404);startPage('Pesanan tidak ditemukan');endPage();exit; }
startPage('Pesanan '.$id,$error);
$items=query('SELECT p.nama_produk,d.jumlah,d.harga_satuan FROM detail_pesanan d JOIN produk p USING(id_produk) WHERE id_pesanan=? ORDER BY p.nama_produk',[$id])->fetchAll();
$total=0; $rows=[];
foreach($items as $item){$sub=$item['jumlah']*$item['harga_satuan'];$total+=$sub;$rows[]=[$item['nama_produk'],$item['jumlah'],rp($item['harga_satuan']),rp($sub)];}
?>
<p><?=h($r['nama'])?> · <?=h($r['nama_platform'])?> · <?=h($r['tanggal_pesan'])?></p>
<p><b><?=h(ucfirst($r['jenis_pesanan']))?></b> · <?=h($r['status'])?></p>
<?php if($r['jenis_pesanan']==='custom'): ?><p><?=h($r['deskripsi_khusus'])?> · Deadline <?=h($r['deadline'])?> · DP <?=h($r['persentase_dp'])?>%</p>
<?php else: ?><p>Pengiriman: <?=h($r['metode_pengiriman'])?></p><?php endif;
tableRows(['Produk','Jumlah','Harga satuan','Subtotal'],$rows); ?>
<p><strong>Total <?=h(rp($total))?></strong></p>
<?php $next=['baru'=>['baru','diproses','dikirim','dibatalkan'],'diproses'=>['diproses','dikirim','dibatalkan'],'dikirim'=>['dikirim','selesai']];
if(isset($next[$r['status']])): ?>
<form class="panel" method="post"><?=token()?><input type="hidden" name="versi" value="<?=h($r['versi'])?>">
<label>Status<select name="status"><?php foreach($next[$r['status']] as $s):?><option><?=h($s)?></option><?php endforeach;?></select></label>
<small>Dikirim mengurangi stok toko. Selesai memasukkan transaksi ke laporan omzet.</small><label>Catatan<textarea name="catatan"><?=h($r['catatan'])?></textarea></label>
<button>Simpan perubahan</button></form><?php else: ?><p>Catatan: <?=h($r['catatan'])?></p><?php endif;
if($r['status']==='baru'): ?><a href="delete.php?id=<?=urlencode($id)?>">Hapus pesanan baru</a><?php endif; endPage(); ?>
