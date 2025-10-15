<?php
// kasir/index.php

require '../config.php';

// Keamanan: Pastikan yang akses adalah Kasir atau Admin
if (!isset($_SESSION['id_user']) || !in_array($_SESSION['role'], ['kasir', 'admin'])) {
    header("Location: ../auth/login.php");
    exit();
}

// Muat template
require '../template/header.php';
require '../template/sidebar.php';

// Query untuk statistik kasir
$today = date('Y-m-d');
$transaksi_hari_ini = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM transaksi WHERE DATE(tgl_transaksi) = '$today' AND id_user = {$_SESSION['id_user']}"))['total'];
$barang_keluar_hari_ini = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(td.jumlah) AS total FROM transaksi_detail td JOIN transaksi t ON td.id_transaksi = t.id_transaksi WHERE DATE(t.tgl_transaksi) = '$today' AND t.status = 'keluar' AND t.id_user = {$_SESSION['id_user']}"))['total'];
$barang_keluar_hari_ini = $barang_keluar_hari_ini ?: 0;
?>

<!-- Konten Halaman Dashboard Kasir -->
<div class="container mx-auto">
    <h3 class="text-gray-700 text-3xl font-medium mb-4">Dashboard Kasir</h3>

    <div class="bg-white p-6 rounded-lg shadow-lg mb-6">
        <p class="text-gray-600">
            Selamat datang kembali, <strong><?php echo htmlspecialchars($_SESSION['nama_user']); ?></strong>!
        </p>
    </div>

    <!-- Statistik Hari Ini -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <div class="bg-white p-5 rounded-lg shadow-lg flex items-center">
            <div class="p-3 bg-blue-100 rounded-full">
                <svg class="w-6 h-6 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
            </div>
            <div class="ml-4">
                <p class="text-gray-500">Transaksi Anda Hari Ini</p>
                <p class="text-2xl font-bold text-gray-800"><?php echo $transaksi_hari_ini; ?></p>
            </div>
        </div>
        <div class="bg-white p-5 rounded-lg shadow-lg flex items-center">
            <div class="p-3 bg-orange-100 rounded-full">
                <svg class="w-6 h-6 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
            </div>
            <div class="ml-4">
                <p class="text-gray-500">Barang Keluar Hari Ini</p>
                <p class="text-2xl font-bold text-gray-800"><?php echo $barang_keluar_hari_ini; ?></p>
            </div>
        </div>
    </div>

    <!-- Tombol Aksi Utama -->
    <div class="text-center">
        <a href="transaksi.php" class="inline-block bg-green-600 hover:bg-green-700 text-white font-bold py-4 px-8 rounded-lg text-lg transition-transform transform hover:scale-105">
            Mulai Transaksi
        </a>
    </div>

</div>

<?php
// Muat footer dengan path yang benar
require '../template/footer.php';
?>