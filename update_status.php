<?php
session_start();
// Setelah query UPDATE berhasil dijalankan
if ($conn->query($sql_update)) {
    
    // --- TAMBAHKAN BARIS INI ---
    $id_laporan = $_POST['id_pengaduan'];
    createLog($conn, $_SESSION['id_user'], 'UPDATE', 'pengaduan', 'Mengubah status laporan #' . $id_laporan);
    // ---------------------------

    header("location:pengaduan.php");
}
?>