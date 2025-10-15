<?php
// template/sidebar.php (Desain Baru dengan Avatar Offline)

// Helper untuk menentukan apakah link sedang aktif
function isActive($pageName) {
    return basename($_SERVER['PHP_SELF']) == $pageName;
}

// Helper untuk membuat inisial dari nama
function getInitials($name) {
    $words = explode(' ', $name);
    $initials = '';
    if (count($words) >= 2) {
        $initials = strtoupper(substr($words[0], 0, 1) . substr(end($words), 0, 1));
    } else if (count($words) == 1 && strlen($words[0]) > 0) {
        $initials = strtoupper(substr($words[0], 0, 1));
    }
    return $initials;
}

$user_initials = getInitials($_SESSION['nama_user']);
?>
<!-- Sidebar -->
<aside class="w-64 bg-white flex-shrink-0 flex flex-col border-r border-slate-200">
    
    <!-- Logo & Judul Aplikasi -->
    <div class="h-16 flex items-center px-4 border-b border-slate-200">
        <a href="#" class="flex items-center space-x-2">
            <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7l8 4"></path></svg>
            <span class="text-lg font-bold text-slate-800">Inventaris</span>
        </a>
    </div>

    <!-- Navigasi Utama -->
    <nav class="p-4 flex-grow">
        <ul class="space-y-1">
            <!-- ================== -->
            <!-- MENU UNTUK ADMIN -->
            <!-- ================== -->
            <?php if ($_SESSION['role'] == 'admin'): ?>
                <li>
                    <a href="index.php" class="flex items-center px-3 py-2.5 rounded-lg transition-colors
                        <?php echo isActive('index.php') ? 'bg-blue-50 text-blue-600 font-semibold border-l-4 border-blue-500' : 'text-slate-600 hover:bg-slate-100'; ?>">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                        Dashboard
                    </a>
                </li>
                
                <!-- Dropdown Katalog -->
                <li x-data="{ isOpen: <?php echo (isActive('data_barang.php') || isActive('data_supplier.php')) ? 'true' : 'false'; ?> }">
                    <button @click="isOpen = !isOpen" class="w-full flex justify-between items-center px-3 py-2.5 rounded-lg text-slate-600 hover:bg-slate-100">
                        <span class="flex items-center">
                            <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"></path></svg>
                            Katalog
                        </span>
                        <svg :class="{'rotate-180': isOpen}" class="w-4 h-4 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                    </button>
                    <div x-show="isOpen" x-cloak x-transition class="mt-1 pl-6 space-y-1">
                        <a href="data_barang.php" class="block px-3 py-2 rounded-lg text-sm transition-colors
                            <?php echo isActive('data_barang.php') ? 'text-blue-600 font-semibold' : 'text-slate-500 hover:bg-slate-100'; ?>">
                            Data Barang
                        </a>
                        <a href="data_supplier.php" class="block px-3 py-2 rounded-lg text-sm transition-colors
                            <?php echo isActive('data_supplier.php') ? 'text-blue-600 font-semibold' : 'text-slate-500 hover:bg-slate-100'; ?>">
                            Data Supplier
                        </a>
                    </div>
                </li>

                <li>
                    <a href="manajemen_user.php" class="flex items-center px-3 py-2.5 rounded-lg transition-colors
                        <?php echo isActive('manajemen_user.php') ? 'bg-blue-50 text-blue-600 font-semibold border-l-4 border-blue-500' : 'text-slate-600 hover:bg-slate-100'; ?>">
                         <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M15 21v-2a4 4 0 00-4-4H9a4 4 0 00-4 4v2"></path></svg>
                        Manajemen User
                    </a>
                </li>
            
            <!-- ================== -->
            <!-- MENU UNTUK KASIR -->
            <!-- ================== -->
            <?php else: ?>
                <li>
                    <a href="index.php" class="flex items-center px-3 py-2.5 rounded-lg transition-colors
                        <?php echo isActive('index.php') ? 'bg-blue-50 text-blue-600 font-semibold border-l-4 border-blue-500' : 'text-slate-600 hover:bg-slate-100'; ?>">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                        Dashboard
                    </a>
                </li>
                <li>
                    <a href="transaksi.php" class="flex items-center px-3 py-2.5 rounded-lg transition-colors
                        <?php echo isActive('transaksi.php') ? 'bg-blue-50 text-blue-600 font-semibold border-l-4 border-blue-500' : 'text-slate-600 hover:bg-slate-100'; ?>">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path></svg>
                        Transaksi
                    </a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>

    <!-- Profil Pengguna & Logout -->
    <div class="p-4 border-t border-slate-200">
        <div class="flex items-center space-x-3">
            
            <!-- ============================================= -->
            <!-- BAGIAN GAMBAR AVATAR YANG DIPERBAIKI (FIX) -->
            <!-- ============================================= -->
            <div class="flex-shrink-0 w-10 h-10 rounded-full bg-blue-600 flex items-center justify-center">
                <span class="text-white font-bold text-sm"><?php echo $user_initials; ?></span>
            </div>
            
            <div class="flex-1">
                <p class="text-sm font-semibold text-slate-700" title="<?php echo htmlspecialchars($_SESSION['nama_user']); ?>"><?php echo htmlspecialchars($_SESSION['nama_user']); ?></p>
                <p class="text-xs text-slate-500"><?php echo ucfirst($_SESSION['role']); ?></p>
            </div>
            <a href="../logout.php" title="Logout" class="p-2 rounded-md text-slate-400 hover:bg-red-50 hover:text-red-500">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
            </a>
        </div>
    </div>
</aside>

<!-- Main Content Wrapper -->
<div class="flex-1 flex flex-col overflow-hidden">
    <!-- Header Bar (Sekarang Kosong, karena info user sudah pindah ke sidebar) -->
    <header class="bg-white shadow-sm h-16 flex items-center px-6">
       <!-- Bisa diisi judul halaman dinamis jika perlu -->
    </header>

    <!-- Content Area -->
    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-100 p-6">