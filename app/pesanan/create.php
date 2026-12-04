<?php
require dirname(__DIR__).'/config/ui.php'; protect();
$error=writeForm(function() {
    $customer=requiredValue('customer');
    if ($customer==='new') {
        $customer=query('INSERT INTO customer(nama,no_telepon,username_sosmed,alamat) VALUES (?,?,?,?) RETURNING id_customer',
          [requiredValue('nama'),value('telepon')?:null,value('sosmed')?:null,value('alamat')?:null])->fetchColumn();
    }
    $jenis=requiredValue('jenis');
    $id=query('INSERT INTO pesanan(id_customer,id_platform,jenis_pesanan,catatan) VALUES (?,?,?,?) RETURNING id_pesanan',
      [$customer,requiredValue('platform'),$jenis,value('catatan')])->fetchColumn();
    if ($jenis==='reguler') {
        query('INSERT INTO pesanan_reguler(id_pesanan,metode_pengiriman) VALUES (?,?)',[$id,requiredValue('metode')]);
    } else {
        query('INSERT INTO pesanan_custom(id_pesanan,deskripsi_khusus,deadline,persentase_dp) VALUES (?,?,?,?)',
          [$id,requiredValue('deskripsi'),requiredValue('deadline'),requiredValue('dp')]);
    }
    $items=$_POST['produk']??[];
    if (!is_array($items) || !$items || count(array_unique($items))!==count($items)) {
        throw new DomainException('Pilih minimal satu produk. Gabungkan jumlah untuk produk yang sama.');
    }
    foreach($items as $i=>$product) {
        $line=query('INSERT INTO detail_pesanan(id_pesanan,id_produk,jumlah,harga_satuan)
            SELECT ?,id_produk,?,? FROM produk WHERE id_produk=? AND status_aktif',
            [$id,quantity($_POST['jumlah'][$i]??''),quantity($_POST['harga'][$i]??'',0),$product]);
        if (!$line->rowCount()) { throw new DomainException('Pilih produk aktif pada setiap baris.'); }
    }
},'/pesanan/index.php','Pesanan berhasil dibuat.');
$products=query('SELECT * FROM produk WHERE status_aktif ORDER BY nama_produk')->fetchAll();
startPage('Buat pesanan',$error); ?>
<form method="post" class="panel"><?=token()?>
<div class="grid"><label>Pelanggan<select name="customer" id="customer" required><option value="">Pilih pelanggan</option><option value="new">+ Pelanggan baru</option>
<?php options(query('SELECT * FROM customer ORDER BY nama')->fetchAll(),'id_customer','nama');?></select></label>
<label>Platform<select name="platform" required><?php options(query('SELECT * FROM platform ORDER BY nama_platform')->fetchAll(),'id_platform','nama_platform');?></select></label></div>
<div id="baru" hidden class="grid"><label>Nama pelanggan<input name="nama" maxlength="100"></label><label>Telepon<input name="telepon" maxlength="25"></label>
<label>Username media sosial<input name="sosmed" maxlength="100"></label><label>Alamat<input name="alamat"></label></div>
<label>Jenis pesanan<select name="jenis" id="jenis"><option value="reguler">Reguler</option><option value="custom">Custom</option></select></label>
<div id="reguler"><label>Metode pengiriman<input name="metode" maxlength="80" placeholder="Contoh: kurir reguler"></label></div>
<div id="custom" hidden><label>Deskripsi khusus<textarea name="deskripsi"></textarea></label><div class="grid">
<label>Deadline<input name="deadline" type="date"></label><label>DP (%)<input name="dp" type="number" min="0" max="100" step=".01" value="0"></label></div></div>
<h2>Produk pesanan</h2><div id="items"></div>
<template id="line"><div class="item"><label>Produk<select name="produk[]" required><option value="">Pilih produk</option>
<?php foreach($products as $p): ?><option value="<?=h($p['id_produk'])?>" data-price="<?=h($p['harga_jual'])?>"><?=h($p['nama_produk'])?></option><?php endforeach;?></select></label>
<label>Jumlah<input name="jumlah[]" type="number" min="1" value="1" required></label><label>Harga satuan (Rp)<input name="harga[]" type="number" min="0" required></label><button type="button" class="quiet">Hapus baris</button></div></template>
<button type="button" id="add" class="quiet">+ Tambah produk</button><label>Catatan<textarea name="catatan"></textarea></label><button>Simpan pesanan</button></form>
<script src="../assets/order.js"></script><?php endPage(); ?>
