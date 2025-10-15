<?php
// logout.php
require 'config.php'; // atau session_start();

// Hapus semua variabel session
$_SESSION = array();

// Hancurkan session
session_destroy();

// Redirect ke halaman login
header("location: auth/login.php");
exit;
?>
