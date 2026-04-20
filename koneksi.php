<?php
$host = "sql101.infinityfree.com";
$user = "if0_41659364";
$pass = "6Jzz3Ti3TI";
$db   = "if0_41659364_pengaduan";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

/**
 * Fungsi Log Aktivitas Universal
 * Urutan parameter disesuaikan dengan urutan kolom di tabel log_aktivitas Anda:
 * aksi, detail, id_admin, id_pengaduan, id_tanggapan, id_user, id_kategori, ip_address
 */
function tambah_log($conn, $aksi, $detail, $id_admin = null, $id_pengaduan = null, $id_tanggapan = null, $id_user = null, $id_kategori = null) {
    $ip = $_SERVER['REMOTE_ADDR'];
    
    // Menggunakan Prepared Statement untuk menangani nilai NULL secara otomatis
    $stmt = $conn->prepare("INSERT INTO log_aktivitas (aksi, detail, id_admin, id_pengaduan, id_tanggapan, id_user, id_kategori, ip_address) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    
    // "ssiiiiis" -> string, string, integer(5x), string
    $stmt->bind_param("ssiiiiis", 
        $aksi, 
        $detail, 
        $id_admin, 
        $id_pengaduan, 
        $id_tanggapan, 
        $id_user, 
        $id_kategori, 
        $ip
    );
    
    return $stmt->execute();
}
?>