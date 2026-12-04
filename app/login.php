<?php
require __DIR__.'/config/ui.php';
if (!empty($_SESSION['admin'])) { go('/index.php'); }
$error='';
$account=['username'=>getenv('ADMIN_USERNAME'), 'hash'=>getenv('ADMIN_PASSWORD_HASH')];
if (!$account['username'] || !$account['hash']) { $error='Akun admin belum dikonfigurasi di hosting.'; }
elseif ($_SERVER['REQUEST_METHOD']==='POST') {
    checkPost();
    if (password_verify($_POST['password'] ?? '',$account['hash']) && hash_equals($account['username'],value('username'))) {
        session_regenerate_id(true); $_SESSION=['admin'=>$account['username']]; go('/index.php');
    }
    $error='Username atau password salah.';
}
startPage('Masuk sebagai admin',$error); ?>
<form method="post" class="panel narrow"><?=token()?>
<label>Username<input name="username" autocomplete="username" required autofocus></label>
<label>Password<input type="password" name="password" autocomplete="current-password" required></label>
<button>Masuk</button></form><?php endPage(); ?>
