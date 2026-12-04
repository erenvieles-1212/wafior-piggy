<?php
require __DIR__.'/config/ui.php'; protect();
$data=query("SELECT (SELECT sum(stok_toko) FROM v_stok_toko) AS toko,
 (SELECT sum(sisa) FROM v_stok_acara) AS acara,
 (SELECT count(*) FROM pesanan WHERE status IN ('baru','diproses')) AS proses,
 (SELECT sum(omzet) FROM v_omzet) AS omzet")->fetch();
startPage('Ringkasan toko'); ?>
<section class="cards"><?php foreach(['Stok di toko'=>($data['toko']??0).' unit','Stok di acara'=>($data['acara']??0).' unit','Pesanan perlu diproses'=>$data['proses'],'Omzet seluruh periode'=>rp($data['omzet'])] as $k=>$v): ?>
<article><span><?=h($k)?></span><b><?=h($v)?></b></article><?php endforeach;?></section>
<h2>Stok mencapai batas minimum</h2>
<?php tableRows(['Produk','Nama','Sisa di toko','Minimum'],query('SELECT id_produk,nama_produk,stok_toko,stok_minimum FROM v_stok_toko WHERE stok_toko<=stok_minimum ORDER BY stok_toko')->fetchAll()); endPage(); ?>
