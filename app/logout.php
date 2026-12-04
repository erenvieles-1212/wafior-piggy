<?php
require __DIR__.'/config/auth.php';
checkPost();
$_SESSION=[]; session_destroy();
go('/login.php');
