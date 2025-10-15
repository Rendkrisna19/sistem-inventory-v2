<?php
// index.php
// File ini berfungsi untuk mengalihkan pengguna secara otomatis
// ke halaman login jika mereka mengakses direktori root.

header("Location: auth/login.php");
exit(); // Pastikan untuk keluar setelah redirect untuk menghentikan eksekusi skrip lebih lanjut.
?>
