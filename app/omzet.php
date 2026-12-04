<?php
require __DIR__.'/config/ui.php';protect();
$from=trim($_GET['mulai']??'');$to=trim($_GET['akhir']??'');$error='';$rows=[];
foreach([$from,$to] as $v){if($v!=='' && (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/',$v,$m) || !checkdate((int)$m[2],(int)$m[3],(int)$m[1]))) {$error='Gunakan tanggal yang valid.';}}
if ($from!=='' && $to!=='' && $from>$to) {$error='Tanggal akhir harus sama atau sesudah tanggal mulai.';}
if($error==='') {
    $rows=query("SELECT tanggal,kanal,id_sumber,omzet FROM v_omzet
        WHERE tanggal BETWEEN COALESCE(CAST(NULLIF(?, '') AS date), '-infinity'::date)
        AND COALESCE(CAST(NULLIF(?, '') AS date), 'infinity'::date) ORDER BY tanggal DESC,kanal,id_sumber",[$from,$to])->fetchAll();
}
startPage('Omzet penjualan',$error); ?>
<form method="get" class="panel"><div class="grid"><label>Dari tanggal<input type="date" name="mulai" value="<?=h($from)?>"></label>
<label>Sampai tanggal<input type="date" name="akhir" value="<?=h($to)?>"></label></div><button>Tampilkan laporan</button> <a href="omzet.php">Semua periode</a></form>
<p>Pesanan selesai dihitung menurut tanggal pemesanan. Penjualan acara dihitung menurut tanggal pengeluaran.</p>
<?php $totals=[];$details=[];foreach($rows as $row){$k=$row['kanal'];$totals[$k]=($totals[$k]??0)+(int)$row['omzet'];$details[]=[$row['tanggal'],$k,$row['id_sumber'],rp($row['omzet'])];}
if($error===''): ?><h2>Total <?=h(rp(array_sum($totals)))?></h2>
<?php $summary=[];foreach($totals as $k=>$n){$summary[]=[$k,rp($n)];}
tableRows(['Platform / acara','Omzet'],$summary);?><h2>Transaksi dalam periode</h2>
<?php tableRows(['Tanggal','Platform / acara','Kode sumber','Omzet'],$details);endif; endPage(); ?>
