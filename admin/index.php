<?php
// admin/index.php

// 1. Muat file konfigurasi dan session (WAJIB PERTAMA)
require '../config.php';

// 2. Muat header (yang akan mengecek login dan role)
require '../template/header.php'; 

// 3. Muat sidebar (yang sekarang juga berisi header bar)
require '../template/sidebar.php';

// --- KONTEN HALAMAN ADMIN DIMULAI DI SINI ---
// Karena sudah melewati header.php, kita bisa yakin pengguna adalah admin.

// Query untuk data statistik di card
$total_barang = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM barang"))['total'];
$total_supplier = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM supplier"))['total'];
$total_user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM login"))['total'];
$total_transaksi = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM transaksi"))['total'];

// Query untuk data chart (Transaksi Masuk vs Keluar)
$query_chart = mysqli_query($conn, "SELECT status, COUNT(*) as jumlah FROM transaksi GROUP BY status");
$chart_labels = [];
$chart_data = [];
while($row = mysqli_fetch_assoc($query_chart)){
    $chart_labels[] = ucfirst($row['status']); // Hasil: ['Masuk', 'Keluar']
    $chart_data[] = $row['jumlah'];
}
// Konversi data PHP ke format JSON untuk digunakan di JavaScript
$chart_labels_json = json_encode($chart_labels);
$chart_data_json = json_encode($chart_data);

?>

<!-- Area konten utama untuk Admin -->
<div class="container mx-auto">
    <h3 class="text-gray-700 text-3xl font-medium mb-4">Dashboard</h3>
    
    <!-- Card Statistik -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-white p-5 rounded-lg shadow-lg flex items-center justify-between">
            <div>
                <p class="text-gray-500 text-sm">Total Barang</p>
                <p class="text-2xl font-bold text-gray-800"><?php echo $total_barang; ?></p>
            </div>
            <div class="p-3 bg-blue-100 rounded-full">
                <svg class="w-6 h-6 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7l8 4"></path></svg>
            </div>
        </div>
        <div class="bg-white p-5 rounded-lg shadow-lg flex items-center justify-between">
            <div>
                <p class="text-gray-500 text-sm">Total Supplier</p>
                <p class="text-2xl font-bold text-gray-800"><?php echo $total_supplier; ?></p>
            </div>
            <div class="p-3 bg-green-100 rounded-full">
                <svg class="w-6 h-6 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
            </div>
        </div>
        <div class="bg-white p-5 rounded-lg shadow-lg flex items-center justify-between">
            <div>
                <p class="text-gray-500 text-sm">Total Transaksi</p>
                <p class="text-2xl font-bold text-gray-800"><?php echo $total_transaksi; ?></p>
            </div>
            <div class="p-3 bg-yellow-100 rounded-full">
                <svg class="w-6 h-6 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            </div>
        </div>
        <div class="bg-white p-5 rounded-lg shadow-lg flex items-center justify-between">
            <div>
                <p class="text-gray-500 text-sm">Total Pengguna</p>
                <p class="text-2xl font-bold text-gray-800"><?php echo $total_user; ?></p>
            </div>
            <div class="p-3 bg-red-100 rounded-full">
                <svg class="w-6 h-6 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M15 21v-2a4 4 0 00-4-4H9a4 4 0 00-4 4v2"></path></svg>
            </div>
        </div>
    </div>

    <!-- Chart Section -->
    <div class="mt-8 bg-white p-6 rounded-lg shadow-lg">
        <h3 class="text-gray-700 text-xl font-medium mb-4">Distribusi Transaksi</h3>
        <div class="h-80"> <!-- Memberi tinggi pada container chart -->
            <canvas id="transactionChart"></canvas>
        </div>
    </div>
</div>

<!-- Memuat Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Mengambil data dari PHP yang sudah di-encode ke JSON
    const labels = <?php echo $chart_labels_json; ?>;
    const data = <?php echo $chart_data_json; ?>;

    const transactionData = {
        labels: labels,
        datasets: [{
            label: 'Jumlah Transaksi',
            data: data,
            backgroundColor: [
                'rgba(54, 162, 235, 0.8)', // Biru untuk Masuk
                'rgba(255, 99, 132, 0.8)'  // Merah untuk Keluar
            ],
            borderColor: [
                'rgba(255, 255, 255, 1)'
            ],
            borderWidth: 2,
            hoverOffset: 4
        }]
    };

    const config = {
        type: 'doughnut',
        data: transactionData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                },
                title: {
                    display: false
                }
            },
            cutout: '60%' // Membuat lubang di tengah lebih besar
        },
    };

    // Render chart di canvas
    const myChart = new Chart(
        document.getElementById('transactionChart'),
        config
    );
</script>

<?php
// 4. Muat footer
require '../template/footer.php';
?>