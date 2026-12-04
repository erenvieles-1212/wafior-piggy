<?php
const BASE = '';
date_default_timezone_set('Asia/Jakarta');
ini_set('session.use_strict_mode', '1');
session_name('wafior_admin');
session_set_cookie_params(['path'=>BASE.'/', 'httponly'=>true, 'samesite'=>'Lax',
    'secure'=>true]);
require_once __DIR__.'/sesi.php';
ini_set('session.gc_probability','1');
ini_set('session.gc_divisor','100');
session_set_save_handler(new SesiAdmin(),true);
session_start();
header('Cache-Control: no-store');
function go(string $path): void { header('Location: '.BASE.$path, true, 303); exit; }
function protect(): void { if (empty($_SESSION['admin'])) { go('/login.php'); } }
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function token(): string {
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">';
}
function checkPost(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['csrf']) ||
        !is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
        http_response_code(403); exit('Form telah kedaluwarsa. Muat ulang halaman dan coba kembali.');
    }
}
function done(string $message, string $path): void { $_SESSION['message']=$message; go($path); }
