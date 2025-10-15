<?php
// config.php

// 1. Mulai Session di paling atas
// Pastikan tidak ada spasi atau karakter apapun sebelum '<?php'
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// 2. Detail koneksi database
$DB_SERVER = "localhost";
$DB_USERNAME = "root"; // Ganti jika perlu
$DB_PASSWORD = "";     // Ganti jika perlu
$DB_DATABASE = "inventory"; // Ganti jika perlu

// 3. Membuat koneksi
$conn = mysqli_connect($DB_SERVER, $DB_USERNAME, $DB_PASSWORD, $DB_DATABASE);

// 4. Cek koneksi
if (!$conn) {
    die("Koneksi Gagal: " . mysqli_connect_error());
}

// 5. Set timezone
date_default_timezone_set('Asia/Jakarta');
?>
