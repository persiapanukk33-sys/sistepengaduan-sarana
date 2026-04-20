<?php
session_start();
include 'koneksi.php';

// Proteksi Admin
if(!isset($_SESSION['admin'])){
    header("Location: login_admin.php");
    exit;
}

if(isset($_GET['id'])){
    $id = intval($_GET['id']);

    // 1. Ambil detail pengaduan dulu untuk dicatat di log sebelum dihapus
    $ambil = $conn->query("SELECT nama, kategori, lokasi FROM pengaduan WHERE id = $id");
    
    if($ambil && $ambil->num_rows > 0){
        $data = $ambil->fetch_assoc();
        $pelapor = $data['nama'];
        $info = $data['kategori'] . " di " . $data['lokasi'];

        // 2. Proses hapus data dari database
        $hapus = $conn->query("DELETE FROM pengaduan WHERE id = $id");

        if($hapus){
            // 3. CATAT KE LOG AKTIVITAS
            $aksi = "Hapus Pengaduan";
            $detail = "Menghapus laporan dari $pelapor ($info)";
            tambah_log($conn, $aksi, $detail);

            // Redirect kembali ke halaman utama
            header("Location: data_pengaduan.php");
            exit;
        } else {
            echo "<script>alert('Gagal menghapus data!'); window.location='data_pengaduan.php';</script>";
        }
    } else {
        header("Location: data_pengaduan.php");
        exit;
    }
} else {
    header("Location: data_pengaduan.php");
    exit;
}
?>