<?php
require dirname(__DIR__).'/config/ui.php'; protect();
$id=trim($_GET['id']??'');
$error=writeForm(function() use($id){
    $old=query('SELECT jenis_pesanan,status,xmin::text AS versi FROM pesanan WHERE id_pesanan=? FOR UPDATE',[$id])->fetch();
    if (!$old || $old['versi']!==value('versi')) { throw new DomainException('Pesanan berubah. Muat ulang dan periksa data terbaru.'); }
    $action=value('aksi');
    if(in_array($action,['tambah_item','hapus_item','subclass'],true)){
        if(!in_array($old['status'],['baru','diproses'],true)){ throw new DomainException('Rincian pesanan sudah ditutup.'); }
        if($action==='tambah_item'){
            $stmt=query('INSERT INTO detail_pesanan(id_pesanan,id_produk,jumlah,harga_satuan)
                SELECT ?,id_produk,?,harga_jual FROM produk WHERE id_produk=? AND status_aktif',
                [$id,quantity(requiredValue('jumlah')),requiredValue('id_produk')]);
            if(!$stmt->rowCount()){throw new DomainException('Pilih produk aktif.');}
        }elseif($action==='hapus_item'){
            if((int)query('SELECT count(*) FROM detail_pesanan WHERE id_pesanan=?',[$id])->fetchColumn()<=1){
                throw new DomainException('Pesanan perlu minimal satu item. Tambahkan penggantinya terlebih dahulu.');
            }
            if(!query('DELETE FROM detail_pesanan WHERE id_pesanan=? AND id_produk=?',[$id,requiredValue('id_produk')])->rowCount()){
                throw new DomainException('Item tidak ditemukan.');
            }
        }else{
            $kind=requiredValue('jenis');
            if(!in_array($kind,['reguler','custom'],true)){throw new DomainException('Jenis tidak valid.');}
            $previous=$old['jenis_pesanan'];
            if($previous!==$kind){query("DELETE FROM pesanan_$previous WHERE id_pesanan=?",[$id]);}
            query('UPDATE pesanan SET jenis_pesanan=?,id_customer=?,id_platform=? WHERE id_pesanan=?',
                [$kind,requiredValue('customer'),requiredValue('platform'),$id]);
            if($kind==='reguler'){
                query('INSERT INTO pesanan_reguler(id_pesanan,metode_pengiriman) VALUES (?,?)
                    ON CONFLICT(id_pesanan) DO UPDATE SET metode_pengiriman=excluded.metode_pengiriman',[$id,requiredValue('metode')]);
            }else{
                query('INSERT INTO pesanan_custom(id_pesanan,deskripsi_khusus,deadline,persentase_dp) VALUES (?,?,?,?)
                    ON CONFLICT(id_pesanan) DO UPDATE SET deskripsi_khusus=excluded.deskripsi_khusus,
                    deadline=excluded.deadline,persentase_dp=excluded.persentase_dp',[$id,requiredValue('deskripsi'),requiredValue('deadline'),requiredValue('dp')]);
            }
        }
        return;
    }
    if (value('aksi') === 'ubah_item') {
        if (!in_array($old['status'], ['baru', 'diproses'], true)) {
            throw new DomainException('Item hanya dapat diubah sebelum pesanan dikirim.');
        }
        $jumlah = quantity(requiredValue('jumlah'));
        $harga = quantity(requiredValue('harga_satuan'), 0);
        $produk = requiredValue('id_produk');
        $stmt = query(
            'UPDATE detail_pesanan SET jumlah = ?, harga_satuan = ?
             WHERE id_pesanan = ? AND id_produk = ?',
            [$jumlah, $harga, $id, $produk]
        );
        if ($stmt->rowCount() !== 1) {
            throw new DomainException('Item tidak ditemukan di pesanan ini.');
        }
        return;
    }
    if (!in_array($old['status'],['baru','diproses','dikirim'],true)) { throw new DomainException('Pesanan sudah ditutup.'); }
    query('UPDATE pesanan SET status=?,catatan=? WHERE id_pesanan=?',[requiredValue('status'),value('catatan'),$id]);
},'/pesanan/edit.php?id='.urlencode($id),'Pesanan diperbarui.');
$r=query('SELECT o.*,o.xmin::text AS versi,c.nama,p.nama_platform,r.metode_pengiriman,s.deskripsi_khusus,s.deadline,s.persentase_dp
 FROM pesanan o JOIN customer c USING(id_customer) JOIN platform p USING(id_platform)
 LEFT JOIN pesanan_reguler r ON o.id_pesanan=r.id_pesanan LEFT JOIN pesanan_custom s ON o.id_pesanan=s.id_pesanan
 WHERE o.id_pesanan=?',[$id])->fetch();
if (!$r) { http_response_code(404);startPage('Pesanan tidak ditemukan');endPage();exit; }
startPage('Pesanan '.$id,$error);
$items=query('SELECT d.id_produk,p.nama_produk,d.jumlah,d.harga_satuan FROM detail_pesanan d JOIN produk p USING(id_produk) WHERE id_pesanan=? ORDER BY p.nama_produk',[$id])->fetchAll();
$total=0; $rows=[];
foreach($items as $item){$sub=$item['jumlah']*$item['harga_satuan'];$total+=$sub;$rows[]=[$item['nama_produk'],$item['jumlah'],rp($item['harga_satuan']),rp($sub)];}
?>
<p><?=h($r['nama'])?> · <?=h($r['nama_platform'])?> · <?=h($r['tanggal_pesan'])?></p>
<p><b><?=h(ucfirst($r['jenis_pesanan']))?></b> · <?=h($r['status'])?></p>
<?php if($r['jenis_pesanan']==='custom'): ?><p><?=h($r['deskripsi_khusus'])?> · Deadline <?=h($r['deadline'])?> · DP <?=h($r['persentase_dp'])?>%</p>
<?php else: ?><p>Pengiriman: <?=h($r['metode_pengiriman'])?></p><?php endif;
tableRows(['Produk','Jumlah','Harga satuan','Subtotal'],$rows); ?>
<p><strong>Total <?=h(rp($total))?></strong></p>
<?php if (in_array($r['status'], ['baru','diproses'], true)): ?>
<details class="panel"><summary>Edit pelanggan, platform dan jenis pesanan</summary>
<form method="post"><?=token()?><input type="hidden" name="aksi" value="subclass">
<input type="hidden" name="versi" value="<?=h($r['versi'])?>">
<label>Pelanggan<select name="customer"><?php options(query('SELECT * FROM customer ORDER BY nama')->fetchAll(),'id_customer','nama',$r['id_customer']);?></select></label>
<label>Platform<select name="platform"><?php options(query('SELECT * FROM platform ORDER BY nama_platform')->fetchAll(),'id_platform','nama_platform',$r['id_platform']);?></select></label>
<label>Jenis<select name="jenis" id="pilih-jenis"><option value="reguler" <?=$r['jenis_pesanan']==='reguler'?'selected':''?>>Reguler</option><option value="custom" <?=$r['jenis_pesanan']==='custom'?'selected':''?>>Custom</option></select></label>
<div id="form-reguler"><label>Metode pengiriman<input name="metode" maxlength="80" value="<?=h($r['metode_pengiriman'])?>"></label></div>
<div id="form-custom"><label>Deskripsi khusus<textarea name="deskripsi"><?=h($r['deskripsi_khusus'])?></textarea></label>
<label>Deadline<input type="date" name="deadline" value="<?=h($r['deadline'])?>"></label><label>DP (%)<input type="number" min="0" max="100" step=".01" name="dp" value="<?=h($r['persentase_dp']??0)?>"></label></div>
<p>Mengganti jenis pesanan akan mengganti rincian khusus dari jenis sebelumnya.</p><button>Simpan rincian</button></form></details>
<script>
const kind=document.getElementById('pilih-jenis');
function displayKind(){
    for(const type of ['reguler','custom']){
        const group=document.getElementById('form-'+type);
        group.hidden=kind.value!==type;
        group.querySelectorAll('input,textarea').forEach(el=>{el.disabled=group.hidden;el.required=!group.hidden;});
    }
}
kind.onchange=displayKind;displayKind();
</script>
<details class="panel"><summary>Tambah produk ke pesanan</summary><form method="post"><?=token()?>
<input type="hidden" name="versi" value="<?=h($r['versi'])?>"><input type="hidden" name="aksi" value="tambah_item">
<label>Produk<select required name="id_produk"><option value="">Pilih produk</option><?php options(query('SELECT id_produk,nama_produk FROM produk p WHERE status_aktif AND NOT EXISTS (SELECT 1 FROM detail_pesanan d WHERE d.id_pesanan=? AND d.id_produk=p.id_produk) ORDER BY nama_produk',[$id])->fetchAll(),'id_produk','nama_produk');?></select></label>
<label>Jumlah<input required type="number" min="1" name="jumlah"></label><button>Tambah item</button></form></details>
<details class="panel"><summary>Edit item pesanan</summary>
<?php foreach ($items as $item): ?>
<form method="post">
    <?=token()?>
    
    <input type="hidden" name="versi" value="<?=h($r['versi'])?>">
    <input type="hidden" name="id_produk" value="<?=h($item['id_produk'])?>">
    <h3><?=h($item['nama_produk'])?></h3>
    <div class="grid">
        <label>Jumlah unit<input type="number" name="jumlah" min="1" required value="<?=h($item['jumlah'])?>"></label>
        <label>Harga satuan (Rp)<input type="number" name="harga_satuan" min="0" required value="<?=h($item['harga_satuan'])?>"></label>
    </div>
    <button name="aksi" value="ubah_item">Simpan item</button>
    <button name="aksi" value="hapus_item" class="danger" formnovalidate onclick="return confirm('Hapus item ini dari pesanan?')">Hapus item</button>
</form>
<?php endforeach; ?>
</details>
<?php endif; ?>
<?php $next=['baru'=>['baru','diproses','dikirim','dibatalkan'],'diproses'=>['diproses','dikirim','dibatalkan'],'dikirim'=>['dikirim','selesai']];
if(isset($next[$r['status']])): ?>
<form class="panel" method="post"><?=token()?><input type="hidden" name="versi" value="<?=h($r['versi'])?>">
<label>Status<select name="status"><?php foreach($next[$r['status']] as $s):?><option><?=h($s)?></option><?php endforeach;?></select></label>
<small>Dikirim mengurangi stok toko. Selesai memasukkan transaksi ke laporan omzet.</small><label>Catatan<textarea name="catatan"><?=h($r['catatan'])?></textarea></label>
<button>Simpan perubahan</button></form><?php else: ?><p>Catatan: <?=h($r['catatan'])?></p><?php endif;
if($r['status']==='baru'): ?><a href="delete.php?id=<?=urlencode($id)?>">Hapus pesanan baru</a><?php endif; endPage(); ?>
