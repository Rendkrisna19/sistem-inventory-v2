<?php
// template/header.php
require '../config.php';

// Cek keamanan: pastikan pengguna sudah login
if (!isset($_SESSION['id_user'])) {
    header("Location: ../auth/login.php");
    exit();
}

// Cek keamanan: pastikan role sesuai dengan folder yang diakses
$current_folder = basename(dirname($_SERVER['PHP_SELF']));
if ($current_folder == 'admin' && $_SESSION['role'] != 'admin') {
    echo "<script>alert('Akses Ditolak! Anda bukan Admin.'); window.location.href='../auth/login.php';</script>";
    exit();
}
if ($current_folder == 'kasir' && !in_array($_SESSION['role'], ['kasir', 'admin'])) {
    echo "<script>alert('Akses Ditolak!'); window.location.href='../auth/login.php';</script>";
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Inventaris</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Google Fonts: Poppins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-gray-100">
<div class="flex h-screen bg-gray-200">