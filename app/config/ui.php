<?php
require_once __DIR__.'/auth.php';
require_once __DIR__.'/db.php';
function value(string $key): string { return trim((string)($_POST[$key] ?? '')); }
function requiredValue(string $key): string {
    $val=value($key);
    if ($val==='') { throw new DomainException('Lengkapi semua kolom wajib.'); }
    return $val;
}
function quantity(string $v,int $min=1): int {
    $n=filter_var($v,FILTER_VALIDATE_INT);
    if ($n===false || $n<$min || $n>2147483647) { throw new DomainException('Periksa jumlah atau harga. Masukkan bilangan bulat dalam rentang yang sesuai.'); }
    return $n;
}
function rp($n): string { return 'Rp'.number_format((float)$n,0,',','.'); }
function errorText(Throwable $e): string {
    if ($e instanceof DomainException) { return $e->getMessage(); }
    error_log($e->getMessage());
    if ($e instanceof PDOException) {
        if ($e->getCode()==='23503') { return 'Data masih dirujuk, atau referensinya sudah berubah. Periksa transaksi terkait.'; }
        if ($e->getCode()==='23505') { return 'Kode, nama unik, atau item tersebut sudah tercatat.'; }
        if ($e->getCode()==='23514') { return 'Nilai tidak sesuai aturan. Periksa jumlah, batas tanggal, DP, atau nilai penjualan.'; }
        if (str_contains($e->getMessage(),'saldo historis negatif')) { return 'Koreksi ditolak karena stok toko atau acara akan menjadi negatif pada riwayat transaksi.'; }
    }
    if (preg_match('/Stok [A-Z]+[0-9]+ di (?:toko|A[0-9]+) hanya [0-9]+, diminta [0-9]+/', $e->getMessage(),$m)) { return $m[0]; }
    return 'Proses gagal. Periksa input, koneksi PostgreSQL, dan skema wafior_piggy. Detail teknis ada di log PHP/Apache.';
}
set_exception_handler(function(Throwable $e) {
    http_response_code(500);
    echo '<p>'.h(errorText($e)).'</p>';
});
function writeForm(callable $work,string $path,string $message): string {
    if ($_SERVER['REQUEST_METHOD']!=='POST') { return ''; }
    checkPost();
    try {
        $db=db(); $db->beginTransaction(); $work(); $db->commit();
    } catch(Throwable $e) {
        if (isset($db) && $db->inTransaction()) { $db->rollBack(); }
        return errorText($e);
    }
    done($message,$path);
}
function startPage(string $title,string $error=''): void { ?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=h($title)?> · Wafior Journal Studio</title><link rel="stylesheet" href="<?=BASE?>/assets/style.css"></head><body>
<header><strong>Wafior Journal Studio</strong><?php if (!empty($_SESSION['admin'])): ?><nav>
<?php foreach (['/index.php'=>'Ringkasan','/pesanan/index.php'=>'Pesanan','/stok.php'=>'Stok toko','/acara.php'=>'Acara','/omzet.php'=>'Omzet','/kelola.php'=>'Kelola data'] as $url=>$label): ?>
<a href="<?=BASE.$url?>"><?=h($label)?></a><?php endforeach; ?></nav>
<form method="post" action="<?=BASE?>/logout.php"><?=token()?><button class="quiet">Keluar</button></form><?php endif; ?></header>
<main><h1><?=h($title)?></h1><?php if (isset($_SESSION['message'])): ?><p role="status" class="message"><?=h($_SESSION['message'])?></p><?php unset($_SESSION['message']); endif;
if ($error!==''): ?><p class="error" role="alert"><?=h($error)?></p><?php endif;
}
function endPage(): void { echo '</main></body></html>'; }
function options(array $rows,string $key,string $label,string $selected=''): void {
    foreach($rows as $r) {
        echo '<option value="'.h($r[$key]).'"'.($r[$key]===$selected?' selected':'').'>'.h($r[$key].' • '.$r[$label]).'</option>';
    }
}
function tableRows(array $headers,array $rows): void {
    echo '<div class="scroll"><table><thead><tr>';
    foreach ($headers as $v) { echo '<th>'.h($v).'</th>'; }
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) { echo '<tr>'; foreach($row as $v) { echo '<td>'.h($v).'</td>'; } echo '</tr>'; }
    if (!$rows) { echo '<tr><td colspan="'.count($headers).'">Belum ada data.</td></tr>'; }
    echo '</tbody></table></div>';
}
