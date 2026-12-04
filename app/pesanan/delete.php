<?php
require dirname(__DIR__).'/config/ui.php'; protect();
$id=trim($_GET['id']??'');
$error=writeForm(function() use($id){
    if (!query("DELETE FROM pesanan WHERE id_pesanan=? AND status='baru'",[$id])->rowCount()) {
        throw new DomainException('Hanya pesanan berstatus baru yang dapat dihapus.');
    }
},'/pesanan/index.php','Pesanan baru berhasil dihapus.');
startPage('Hapus pesanan baru',$error); ?>
<form method="post" class="panel narrow"><?=token()?><p>Hapus pesanan <b><?=h($id)?></b> beserta rincian produknya?</p>
<button class="danger">Ya, hapus</button> <a href="index.php">Kembali</a></form><?php endPage(); ?>
