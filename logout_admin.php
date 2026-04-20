<?php
session_start();
include "koneksi.php";

// 1. Cek apakah ada sesi admin yang aktif
if(isset($_SESSION['admin'])){
    $email = $_SESSION['admin'];
    
    // 2. Catat ke Log Aktivitas sebelum sesi dihancurkan
    $aksi = "Logout Admin";
    $detail = "Admin dengan email $email telah keluar dari sistem";
    tambah_log($conn, $aksi, $detail);
}

// 3. Hancurkan semua sesi
session_unset();
session_destroy();

// 4. Redirect ke halaman login
header("Location: login_admin.php");
exit;
?>