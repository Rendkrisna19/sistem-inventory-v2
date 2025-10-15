<?php
// auth/proses_login.php
// File ini memproses data login, memverifikasi password yang di-hash, dan mengarahkan pengguna.

require '../config.php';

// Memastikan request adalah POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    // Menggunakan prepared statement untuk keamanan dari SQL Injection
    $sql = "SELECT id_user, nama_user, username, password, role FROM login WHERE username = ?";
    
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) == 1) {
        $user = mysqli_fetch_assoc($result);
        
        // ---- INI BAGIAN PALING PENTING ----
        // Memverifikasi password yang diketik pengguna dengan hash yang tersimpan di database.
        if (password_verify($password, $user['password'])) {
            // Jika password cocok, buat session untuk pengguna
            $_SESSION['id_user'] = $user['id_user'];
            $_SESSION['nama_user'] = $user['nama_user'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            // Arahkan pengguna ke dashboard yang sesuai dengan rolenya
            if ($user['role'] == 'admin') {
                header("Location: ../admin/index.php");
            } else if ($user['role'] == 'kasir') {
                header("Location: ../kasir/index.php");
            } else {
                // Pengaman jika role tidak terdefinisi
                header("Location: login.php?error=2"); // Error untuk role tidak valid
            }
            exit(); // Hentikan eksekusi skrip setelah redirect
        } else {
            // Jika password salah
            header("Location: login.php?error=1");
            exit();
        }
    } else {
        // Jika username tidak ditemukan
        header("Location: login.php?error=1");
        exit();
    }

    mysqli_stmt_close($stmt);
} else {
    // Jika file ini diakses langsung tanpa metode POST, kembalikan ke halaman login
    header("Location: login.php");
    exit();
}

mysqli_close($conn);
?>
