<?php
require dirname(__DIR__).'/config/ui.php'; protect();
$customer=trim($_GET['customer']??''); $platform=trim($_GET['platform']??'');
$rows=query("SELECT o.*,c.nama,p.nama_platform FROM pesanan o JOIN customer c USING(id_customer)
 JOIN platform p USING(id_platform) WHERE (?='' OR o.id_customer=?) AND (?='' OR o.id_platform=?)
 ORDER BY tanggal_pesan DESC,id_pesanan",[$customer,$customer,$platform,$platform])->fetchAll();
startPage('Pesanan pelanggan'); ?>
<a class="button" href="create.php">Buat pesanan</a>
<form class="panel" method="get"><div class="grid"><label>Pelanggan<select name="customer"><option value="">Semua pelanggan</option><?php options(query('SELECT * FROM customer ORDER BY nama')->fetchAll(),'id_customer','nama',$customer);?></select></label>
<label>Platform<select name="platform"><option value="">Semua platform</option><?php options(query('SELECT * FROM platform ORDER BY nama_platform')->fetchAll(),'id_platform','nama_platform',$platform);?></select></label></div><button>Tampilkan</button></form>
<div class="scroll"><table><thead><tr><th>ID</th><th>Tanggal</th><th>Pelanggan</th><th>Platform</th><th>Jenis</th><th>Status</th></tr></thead><tbody>
<?php foreach($rows as $r): ?><tr><td><a href="edit.php?id=<?=urlencode($r['id_pesanan'])?>"><?=h($r['id_pesanan'])?></a></td>
<?php foreach([substr($r['tanggal_pesan'],0,10),$r['nama'],$r['nama_platform'],$r['jenis_pesanan'],$r['status']] as $v): ?><td><?=h($v)?></td><?php endforeach;?></tr><?php endforeach;?>
<?php if (!$rows): ?><tr><td colspan="6">Belum ada pesanan yang cocok.</td></tr><?php endif;?></tbody></table></div><?php endPage(); ?>
