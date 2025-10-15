<?php
// auth/login.php
require '../config.php';

// Logika ini sudah benar, mengarahkan sesuai role jika sudah login
if (isset($_SESSION['id_user'])) {
    if ($_SESSION['role'] == 'admin') {
        header("Location: ../admin/index.php");
    } else if ($_SESSION['role'] == 'kasir') {
        header("Location: ../kasir/index.php");
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Inventory</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Google Fonts: Poppins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
        }
    </style>
</head>
<body class="bg-slate-100">

    <div class="min-h-screen flex flex-col items-center justify-center p-4">
        
        <div class="w-full max-w-md">
            <!-- Logo Aplikasi -->
            <div class="flex justify-center mb-4">
                <a href="#" class="flex items-center space-x-2">
                    <svg class="w-10 h-10 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7l8 4"></path></svg>
                    <span class="text-2xl font-bold text-slate-800">Inventory</span>
                </a>
            </div>

            <!-- Card Login -->
            <div class="bg-white p-8 rounded-xl shadow-sm border border-slate-200">
                <h1 class="text-xl font-semibold text-center text-slate-700 mb-1">Selamat Datang Kembali</h1>
                <p class="text-center text-slate-500 mb-6 text-sm">Silakan masuk untuk melanjutkan</p>

                <?php
                // Menampilkan pesan error jika ada
                if (isset($_GET['error'])) {
                    echo '<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg relative mb-4 text-sm" role="alert">';
                    echo '<span class="block sm:inline">Username atau password yang Anda masukkan salah.</span>';
                    echo '</div>';
                }
                ?>

                <form action="proses_login.php" method="POST">
                    <div class="mb-4">
                        <label for="username" class="block text-slate-700 text-sm font-semibold mb-2">Username</label>
                        <input type="text" id="username" name="username" class="appearance-none border border-slate-300 rounded-lg w-full py-2.5 px-4 text-slate-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition" placeholder="Masukkan username" required>
                    </div>
                    <div class="mb-6">
                        <label for="password" class="block text-slate-700 text-sm font-semibold mb-2">Password</label>
                        <input type="password" id="password" name="password" class="appearance-none border border-slate-300 rounded-lg w-full py-2.5 px-4 text-slate-700 mb-3 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition" placeholder="Masukkan password" required>
                    </div>
                    <div class="flex items-center justify-between">
                        <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-lg focus:outline-none focus:shadow-outline transition duration-300">
                            Masuk
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>

</body>
</html>