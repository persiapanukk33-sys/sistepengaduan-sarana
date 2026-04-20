<?php
session_start(); // Pastikan session sudah dimulai di login user
session_unset(); // Hapus semua session
session_destroy(); // Hancurkan session

// Redirect ke halaman login atau index
header("Location: user.php");
exit;
?>