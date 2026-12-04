<?php
require __DIR__.'/config/ui.php';
protect();
// Nama tabel dan kolom SQL hanya berasal dari daftar tetap ini.
$schemas = [
    'kategori'=>['Kategori','id_kategori',['nama_kategori'=>'Nama kategori']],
    'produk'=>['Produk','id_produk',['id_kategori'=>'Kategori','nama_produk'=>'Nama produk','harga_jual'=>'Harga jual (Rp)','stok_minimum'=>'Stok minimum','status_aktif'=>'Status produk']],
    'customer'=>['Pelanggan','id_customer',['nama'=>'Nama pelanggan','no_telepon'=>'Telepon','username_sosmed'=>'Username media sosial','alamat'=>'Alamat']],
    'platform'=>['Platform','id_platform',['nama_platform'=>'Nama platform','tipe_platform'=>'Jenis platform']],
    'acara'=>['Acara','id_acara',['nama_acara'=>'Nama acara','tipe_acara'=>'Jenis acara','tanggal_mulai'=>'Tanggal mulai','tanggal_selesai'=>'Tanggal selesai','lokasi'=>'Lokasi']],
    'alokasi_acara'=>['Alokasi acara','id_alokasi',['tgl_alokasi'=>'Tanggal alokasi','jumlah_alokasi'=>'Jumlah alokasi']],
    'pengeluaran_acara'=>['Pengeluaran acara','id_pengeluaran',['tgl_out'=>'Tanggal pengeluaran','jumlah'=>'Jumlah unit','nilai_penjualan'=>'Total penjualan (Rp)']],
    'mutasi_stok'=>['Stok masuk','id_mutasi',['jumlah'=>'Jumlah masuk']],
];
$t=$_GET['t']??'produk';
if(!is_string($t) || !isset($schemas[$t])) {http_response_code(404);exit;}
[$title,$pk,$fields]=$schemas[$t];
$docs=['alokasi_acara','pengeluaran_acara','mutasi_stok'];
$isDoc=in_array($t,$docs,true);
$scope=$t==='mutasi_stok' ? "jenis_mutasi='masuk'" : 'TRUE';
$id=trim($_GET['id']??'');
$url='/kelola.php?t='.$t;
$error=writeForm(function() use($t,$pk,$fields,$isDoc,$scope,$id){
    $action=requiredValue('aksi');
    if($id!==''){
        $row=query("SELECT *,xmin::text AS versi FROM $t WHERE $pk=? AND $scope FOR UPDATE",[$id])->fetch();
        if(!$row || $row['versi']!==value('versi')) {throw new DomainException('Data telah berubah. Muat ulang halaman.');}
        if($action==='hapus'){query("DELETE FROM $t WHERE $pk=?",[$id]);return;}
    }
    if($action!=='simpan' || ($id==='' && $isDoc)){throw new DomainException('Gunakan form pencatatan transaksi.');}
    $args=[];$names=array_keys($fields);
    foreach($names as $col){
        $val=value($col);
        if($val==='' && !in_array($col,['no_telepon','username_sosmed','alamat'],true)){throw new DomainException('Lengkapi kolom wajib.');}
        $args[]=$val===''?null:$val;
    }
    if($id===''){
        $cols=implode(',',$names);$marks=implode(',',array_fill(0,count($names),'?'));
        query("INSERT INTO $t ($cols) VALUES ($marks)",$args);
    }else{
        $assign=implode('=?,',$names).'=?';$args[]=$id;
        query("UPDATE $t SET $assign WHERE $pk=?",$args);
    }
},$url,'Perubahan tersimpan.');
$current=$id===''?[]:query("SELECT *,xmin::text AS versi FROM $t WHERE $pk=? AND $scope",[$id])->fetch();
if($id!=='' && !$current){http_response_code(404);startPage('Data tidak ditemukan');endPage();exit;}
startPage('Kelola data',$error);
?>
<nav class="panel"><?php foreach($schemas as $key=>$schema):?><a href="?t=<?=h($key)?>"><?=h($schema[0])?></a> <?php endforeach;?></nav>
<h2><?=h($title)?></h2>
<?php
$enums=['tipe_acara'=>['art_market'=>'Art Market','sponsor'=>'Sponsor'],'tipe_platform'=>['marketplace'=>'Marketplace','media_sosial'=>'Media sosial'],
    'status_aktif'=>['true'=>'Aktif','false'=>'Nonaktif']];
if($t==='produk'){
    $enums['id_kategori']=query('SELECT id_kategori,nama_kategori FROM kategori ORDER BY nama_kategori')->fetchAll(PDO::FETCH_KEY_PAIR);
}
if(!$isDoc || $id!==''):?>
<form method="post" class="panel"><?=token()?><h3><?=h($id===''?'Tambah '.$title:'Edit '.$id)?></h3>
<input type="hidden" name="versi" value="<?=h($current['versi']??'')?>">
<?php foreach($fields as $col=>$label):
$val=$current[$col]??(['stok_minimum'=>10,'status_aktif'=>'true'][$col]??'');
if(is_bool($val)){$val=$val?'true':'false';}
$optional=in_array($col,['no_telepon','username_sosmed','alamat'],true);
?><label><?=h($label)?><?php if(isset($enums[$col])):?><select name="<?=h($col)?>" required>
<?php foreach($enums[$col] as $v=>$name):?><option value="<?=h($v)?>" <?=((string)$val===(string)$v)?'selected':''?>><?=h($name)?></option><?php endforeach;?></select>
<?php else:
$date=str_starts_with($col,'tgl_') || str_starts_with($col,'tanggal_');
$num=in_array($col,['harga_jual','stok_minimum','jumlah','jumlah_alokasi','nilai_penjualan'],true);
?><input name="<?=h($col)?>" type="<?=$date?'date':($num?'number':'text')?>" <?=$num?'min="'.(str_starts_with($col,'jumlah')?'1':'0').'"':''?> value="<?=h($val)?>" <?=$optional?'':'required'?>><?php endif;?></label>
<?php endforeach;?><button name="aksi" value="simpan">Simpan</button>
<?php if($id!==''):?> <button formnovalidate class="danger" name="aksi" value="hapus" onclick="return confirm('Hapus data ini dan terapkan perubahan terkait?')">Hapus</button> <a href="<?=h($url)?>">Kembali</a><?php endif;?></form>
<?php elseif($t==='mutasi_stok'):?><a class="button" href="/stok.php">Catat stok masuk</a>
<?php else:?><a class="button" href="/acara.php">Pilih acara untuk mencatat transaksi</a><?php endif;
$context=match($t){'alokasi_acara'=>['id_acara','id_produk'],'pengeluaran_acara'=>['id_acara','id_produk','jenis_pengeluaran'],'mutasi_stok'=>['id_produk','waktu'],default=>[]};
$columns=array_merge($context,array_keys($fields));
$rows=query("SELECT * FROM $t WHERE $scope ORDER BY substring($pk FROM '[0-9]+')::bigint DESC")->fetchAll();
?>
<div class="scroll"><table><thead><tr><th>ID / Edit</th><?php foreach($columns as $c):?><th><?=h($fields[$c]??ucwords(str_replace('_',' ',$c)))?></th><?php endforeach;?></tr></thead><tbody>
<?php foreach($rows as $row):?><tr><td><a href="<?=h($url.'&id='.urlencode($row[$pk]))?>"><?=h($row[$pk])?></a></td>
<?php foreach($columns as $c):?><td><?=h($c==='status_aktif'?($row[$c]?'Aktif':'Nonaktif'):$row[$c])?></td><?php endforeach;?></tr><?php endforeach;?></tbody></table></div>
<?php endPage(); ?>
