<?php
// buat_akun_awal.php
// File ini untuk membuat atau mereset akun admin dan kasir dengan password yang aman (hashed).
// Jalankan file ini sekali saja di browser untuk setup awal.

require 'config.php';

echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Setup Akun Awal</title>';
echo '<script src="https://cdn.tailwindcss.com"></script>';
echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">';
echo '<style>body { font-family: "Poppins", sans-serif; }</style>';
echo '</head><body class="bg-gray-100 flex items-center justify-center min-h-screen"><div class="bg-white p-8 rounded-lg shadow-xl max-w-lg w-full">';
echo '<h1 class="text-2xl font-bold text-gray-800 mb-4">Setup Akun Awal Sistem Inventaris</h1>';

// Daftar akun yang akan dibuat
$accounts = [
    [
        'nama_user' => 'Administrator',
        'username' => 'admin',
        'password' => 'admin123', // Ganti password ini jika perlu
        'role' => 'admin'
    ],
    [
        'nama_user' => 'Kasir Utama',
        'username' => 'kasir',
        'password' => 'kasir123', // Ganti password ini jika perlu
        'role' => 'kasir'
    ]
];

foreach ($accounts as $account) {
    $nama_user = $account['nama_user'];
    $username = $account['username'];
    $role = $account['role'];

    // Mengamankan password dengan password_hash()
    $hashed_password = password_hash($account['password'], PASSWORD_DEFAULT);

    // Cek apakah username sudah ada
    $check_sql = "SELECT id_user FROM login WHERE username = ?";
    $stmt_check = mysqli_prepare($conn, $check_sql);
    mysqli_stmt_bind_param($stmt_check, "s", $username);
    mysqli_stmt_execute($stmt_check);
    $result_check = mysqli_stmt_get_result($stmt_check);

    if (mysqli_num_rows($result_check) > 0) {
        // Jika akun sudah ada, UPDATE passwordnya
        $update_sql = "UPDATE login SET password = ?, nama_user = ? WHERE username = ?";
        $stmt_update = mysqli_prepare($conn, $update_sql);
        mysqli_stmt_bind_param($stmt_update, "sss", $hashed_password, $nama_user, $username);
        if(mysqli_stmt_execute($stmt_update)) {
            echo '<div class="bg-yellow-100 border-l-4 border-yellow-500 text-yellow-700 p-4 mb-3 rounded-md" role="alert">';
            echo "<p>Akun <strong>'{$username}'</strong> sudah ada. Password telah di-reset.</p>";
            echo "<p class='text-sm'>Password baru: <strong>{$account['password']}</strong></p>";
            echo '</div>';
        }
        mysqli_stmt_close($stmt_update);
    } else {
        // Jika belum ada, masukkan data baru
        $insert_sql = "INSERT INTO login (nama_user, username, password, role) VALUES (?, ?, ?, ?)";
        $stmt_insert = mysqli_prepare($conn, $insert_sql);
        mysqli_stmt_bind_param($stmt_insert, "ssss", $nama_user, $username, $hashed_password, $role);

        if (mysqli_stmt_execute($stmt_insert)) {
            echo '<div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-3 rounded-md" role="alert">';
            echo "<p>Akun <strong>'{$username}'</strong> (Role: {$role}) berhasil dibuat.</p>";
            echo "<p class='text-sm'>Password: <strong>{$account['password']}</strong></p>";
            echo '</div>';
        } else {
            echo '<div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-3 rounded-md" role="alert">';
            echo "<p>Gagal membuat akun '{$username}': " . mysqli_error($conn) . "</p>";
            echo '</div>';
        }
        mysqli_stmt_close($stmt_insert);
    }
    mysqli_stmt_close($stmt_check);
}

echo '<p class="text-sm text-red-600 my-4"><strong>PENTING:</strong> Setelah setup selesai, hapus file <strong>buat_akun_awal.php</strong> ini dari server Anda demi keamanan.</p>';
echo '<a href="auth/login.php" class="mt-4 inline-block bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg transition-colors">Lanjutkan ke Halaman Login</a>';
echo '</div></body></html>';

mysqli_close($conn);
?>
