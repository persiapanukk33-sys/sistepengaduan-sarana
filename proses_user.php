<?php
include 'koneksi.php';

$id = $_GET['id'];

$conn->query("UPDATE pengaduan 
              SET status='Selesai',
                  konfirmasi_user='Sudah'
              WHERE id=$id");

header("Location: riwayat.php");
exit;
?>