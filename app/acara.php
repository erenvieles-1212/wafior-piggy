<?php
require __DIR__.'/config/ui.php';protect();
$id=trim($_GET['id']??'');
$error=writeForm(function() use($id){
    $action=requiredValue('aksi');
    if($action==='baru') {
        query('INSERT INTO acara(nama_acara,tipe_acara,tanggal_mulai,tanggal_selesai,lokasi) VALUES (?,?,?,?,?)',
          [requiredValue('nama'),requiredValue('tipe'),requiredValue('mulai'),requiredValue('selesai'),requiredValue('lokasi')]);return;
    }
    $product=requiredValue('produk');$qty=quantity(value('jumlah'));$date=requiredValue('tanggal');
    if($action==='alokasi'){
        query('INSERT INTO alokasi_acara(id_acara,id_produk,tgl_alokasi,jumlah_alokasi) VALUES (?,?,?,?)',[$id,$product,$date,$qty]);return;
    }
    if(!in_array($action,['terjual','sponsor','retur'],true)){throw new DomainException('Pilih jenis pergerakan yang sesuai.');}
    $total=$action==='terjual'?quantity(value('nilai')):0;
    query('INSERT INTO pengeluaran_acara(id_acara,id_produk,tgl_out,jenis_pengeluaran,jumlah,nilai_penjualan) VALUES (?,?,?,?,?,?)',
        [$id,$product,$date,$action,$qty,$total]);
},'/acara.php'.($id!==''?'?id='.urlencode($id):''),'Pencatatan acara berhasil.');
if ($id===''){
    startPage('Acara',$error); ?>
<form method="post" class="panel"><?=token()?><input type="hidden" name="aksi" value="baru"><h2>Tambah acara</h2>
<div class="grid"><label>Nama acara<input name="nama" maxlength="120" required></label>
<label>Jenis<select name="tipe"><option value="art_market">Art Market</option><option value="sponsor">Sponsor</option></select></label>
<label>Lokasi<input name="lokasi" maxlength="150" required></label></div>
<div class="grid"><label>Tanggal mulai<input type="date" name="mulai" required></label><label>Tanggal selesai<input type="date" name="selesai" required></label></div><button>Simpan acara</button></form>
<h2>Daftar acara</h2><div class="scroll"><table><tr><th>Acara</th><th>Jenis</th><th>Tanggal</th><th>Lokasi</th></tr>
<?php foreach(query('SELECT * FROM acara ORDER BY tanggal_mulai DESC,id_acara') as $r): ?>
<tr><td><a href="?id=<?=urlencode($r['id_acara'])?>"><?=h($r['nama_acara'])?></a></td><td><?=h($r['tipe_acara'])?></td><td><?=h($r['tanggal_mulai'].' – '.$r['tanggal_selesai'])?></td><td><?=h($r['lokasi'])?></td></tr>
<?php endforeach;?></table></div><?php endPage();exit; }
$r=query('SELECT * FROM acara WHERE id_acara=?',[$id])->fetch();
if(!$r){http_response_code(404);startPage('Acara tidak ditemukan');endPage();exit;}
startPage($r['nama_acara'],$error); ?>
<p><?=h($id.' · '.$r['lokasi'].' · '.$r['tanggal_mulai'].' – '.$r['tanggal_selesai'])?></p>
<form method="post" class="panel"><?=token()?><h2>Catat pergerakan produk</h2>
<div class="grid"><label>Pergerakan<select name="aksi" id="aksi"><option value="alokasi">Alokasi dari toko ke acara</option><option value="terjual">Terjual di acara</option><option value="sponsor">Diberikan sebagai sponsor</option><option value="retur">Sisa kembali ke toko</option></select></label>
<label>Tanggal transaksi<input type="date" name="tanggal" value="<?=date('Y-m-d')?>" required></label></div>
<label>Produk<select name="produk" required><option value="">Pilih produk</option><?php options(query('SELECT * FROM produk ORDER BY nama_produk')->fetchAll(),'id_produk','nama_produk');?></select></label>
<div class="grid"><label>Jumlah unit<input type="number" name="jumlah" min="1" required></label><label id="sale" hidden>Total penjualan seluruh unit (Rp)<input type="number" name="nilai" min="1"></label></div><button>Simpan pergerakan</button></form>
<script>const actionField=document.getElementById('aksi'),sale=document.getElementById('sale');function showSale(){sale.hidden=actionField.value!=='terjual';sale.querySelector('input').required=!sale.hidden;}actionField.onchange=showSale;showSale();</script>
<h2>Rekap produk acara</h2>
<?php tableRows(['Produk','Dialokasikan','Terjual','Sponsor','Kembali','Sisa'],query("SELECT p.nama_produk,
 sum(CASE WHEN m.tujuan=? THEN jumlah ELSE 0 END),
 sum(CASE WHEN jenis_mutasi='jual_acara' THEN jumlah ELSE 0 END) AS terjual,
 sum(CASE WHEN jenis_mutasi='sponsor_acara' THEN jumlah ELSE 0 END) AS sponsor,
 sum(CASE WHEN jenis_mutasi='retur_acara' THEN jumlah ELSE 0 END) AS kembali,
 sum(CASE WHEN m.tujuan=? THEN jumlah ELSE -jumlah END) AS sisa
 FROM mutasi_stok m JOIN produk p USING(id_produk) WHERE m.tujuan=? OR m.asal=?
 GROUP BY p.id_produk ORDER BY p.nama_produk",[$id,$id,$id,$id])->fetchAll()); endPage(); ?>
