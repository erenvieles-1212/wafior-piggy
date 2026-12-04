<?php
require __DIR__.'/config/ui.php';protect();
$error=writeForm(function(){
    query("INSERT INTO mutasi_stok(id_produk,jenis_mutasi,jumlah,asal,tujuan) VALUES (?,'masuk',?,'produksi','toko')",
        [requiredValue('produk'),quantity(value('jumlah'))]);
},'/stok.php','Stok produk jadi ditambahkan.');
startPage('Stok toko',$error); ?>
<form method="post" class="panel"><?=token()?><h2>Barang masuk dari produksi</h2><div class="grid">
<label>Produk<select name="produk" required><option value="">Pilih produk</option><?php options(query('SELECT id_produk,nama_produk FROM produk WHERE status_aktif ORDER BY nama_produk')->fetchAll(),'id_produk','nama_produk');?></select></label>
<label>Jumlah masuk<input type="number" min="1" name="jumlah" required></label></div><button>Catat barang masuk</button></form>
<h2>Persediaan produk jadi</h2>
<?php tableRows(['ID','Produk','Tersedia di toko','Batas minimum'],query('SELECT id_produk,nama_produk,stok_toko,stok_minimum FROM v_stok_toko ORDER BY nama_produk')->fetchAll()); ?>
<h2>50 mutasi terakhir</h2>
<?php tableRows(['Waktu','Produk','Jenis','Unit','Asal','Tujuan'],query('SELECT waktu,id_produk,jenis_mutasi,jumlah,asal,tujuan FROM mutasi_stok ORDER BY waktu DESC LIMIT 50')->fetchAll()); endPage(); ?>
