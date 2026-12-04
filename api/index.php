<?php
ini_set('display_errors','0');
header('Cache-Control: private, no-store');
$page=$_GET['page'] ?? 'index';
$allowed=['kelola','index', 'login', 'logout', 'stok', 'acara', 'omzet', 'pesanan/index', 'pesanan/create', 'pesanan/edit', 'pesanan/delete'];
if (!in_array($page,$allowed,true)) {http_response_code(404);exit;}
try { require dirname(__DIR__).'/app/'.$page.'.php'; }
catch (Throwable $e) {
    error_log($e->getMessage());http_response_code(500);
    echo 'Aplikasi belum dapat memproses permintaan. Periksa koneksi database dan log fungsi.';
}
