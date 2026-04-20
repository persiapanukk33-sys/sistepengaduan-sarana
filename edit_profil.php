<?php
session_start();
include 'koneksi.php';

// Proteksi halaman
if (!isset($_SESSION['user_id'])) {
    header("Location: login_user.php");
    exit();
}

$id_user = $_SESSION['user_id'];
$error = "";
$success = "";

// Ambil data user
$user_query = $conn->query("SELECT * FROM user WHERE id = '$id_user'");
$user_data = $user_query->fetch_assoc();

// Logika foto / inisial
$path_foto = 'img/' . $user_data['foto'];
$has_foto = (!empty($user_data['foto']) && file_exists($path_foto));

// Proses update
if (isset($_POST['simpan'])) {
    $pw_baru = $conn->real_escape_string($_POST['pw_plain']);

    if ($conn->query("UPDATE user SET password_plain='$pw_baru' WHERE id='$id_user'")) {
        $success = "Profil berhasil diperbarui!";
    } else {
        $error = "Gagal memperbarui password.";
    }

    if (!empty($_FILES['foto']['name'])) {
        $nama_file = $_FILES['foto']['name'];
        $tmp_file = $_FILES['foto']['tmp_name'];
        $ekstensi = pathinfo($nama_file, PATHINFO_EXTENSION);
        $nama_baru = "user_" . $id_user . "_" . time() . "." . $ekstensi;
        $tujuan = "img/" . $nama_baru;

        if (!is_dir('img')) mkdir('img');

        if (move_uploaded_file($tmp_file, $tujuan)) {
            $conn->query("UPDATE user SET foto='$nama_baru' WHERE id='$id_user'");
            $has_foto = true;
            $path_foto = $tujuan;
        } else {
            $error = "Gagal mengunggah foto.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Profil - SIPAS SEKOLAH</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

<style>
:root {
    --maroon: #800000;
    --maroon-gradient: linear-gradient(135deg, #800000 0%, #a52a2a 100%);
    --bg-soft: #f8f9fa;
    --text-dark: #2d3436;
}

body {
    font-family: 'Plus Jakarta Sans', sans-serif;
    background-color: var(--bg-soft);
    color: var(--text-dark);
    display: flex;
    flex-direction: column;
    min-height: 100vh;
    margin: 0;
}

a { text-decoration: none !important; }

/* NAVBAR */
.navbar {
    background: var(--maroon-gradient);
    padding: 16px 0;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}
.navbar-brand { font-weight: 800; color: #fff !important; font-size: 1.4rem; }
.navbar-brand img { height: 35px; margin-right: 12px; }
.nav-link { color: #fff !important; font-weight: 600; font-size: 0.95rem; transition: all 0.3s ease; opacity: 0.9; }
.nav-link:hover { opacity: 1; transform: translateY(-1px); }

/* HEADER */
.header-bg {
    background: var(--maroon-gradient);
    padding-top: 60px;
    padding-bottom: 60px;
    border-radius: 0 0 50px 50px;
    color: white;
    text-align: center;
}
.header-bg h2 { font-size: 2rem; font-weight: 800; margin-bottom: 10px; }
.header-bg p { font-size: 1rem; opacity: 0.75; margin: 0; }

/* CARD EDIT */
.card-edit {
    border-radius: 25px;
    background: white;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    margin-top: -80px;
    padding: 30px;
    text-align: center;
}

.avatar-box, .initial-placeholder {
    width: 100px; height: 100px;
    border-radius: 50%;
    background: var(--maroon-gradient);
    color: white;
    display: flex; align-items: center; justify-content: center;
    font-weight: 700;
    font-size: 1.5rem;
    margin: 0 auto 15px auto;
}

.form-label { font-weight: 600; font-size: 1rem; margin-bottom: 8px; color: var(--text-dark); }
.form-control { border-radius: 12px; padding: 12px 15px; border: 1px solid #eee; font-size: 0.95rem; }
.form-control:focus { border-color: var(--maroon); box-shadow: 0 0 0 0.25rem rgba(128,0,0,0.1); }

.btn-maroon {
    background: var(--maroon-gradient);
    color: white !important;
    padding: 10px 20px;
    border-radius: 12px;
    font-weight: 700;
    border: none;
    font-size: 0.85rem;
}

.alert { border-radius: 12px; }

.main-footer {
    background: white;
    padding: 30px 0;
    margin-top: auto;
    border-top: 1px solid #eee;
}
.footer-content {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 10px;
    color: #636e72;
    font-size: 0.9rem;
}
.footer-content b { color: var(--maroon); }
</style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg">
    <div class="container d-flex justify-content-between">
        <a class="navbar-brand d-flex align-items-center" href="index.php">
            <img src="uploads/sipas.png" alt="Logo">
            <span>SIPAS</span>
        </a>
        <div class="d-flex align-items-center gap-4">
            <a class="nav-link" href="index.php">Beranda</a>
            <a class="nav-link" href="riwayat.php">Riwayat</a>
            <a href="profil.php">
                <?php if ($has_foto): ?>
                    <img src="<?= $path_foto ?>" class="rounded-circle" width="38" height="38" style="object-fit: cover; border: 2px solid white;">
                <?php else: ?>
                    <div class="avatar-box" style="width:38px; height:38px; font-size:0.8rem;"><?= strtoupper(substr($user_data['nama'], 0, 1)) ?></div>
                <?php endif; ?>
            </a>
        </div>
    </div>
</nav>

<!-- HEADER -->
<header class="header-bg">
    <div class="container">
        <h2>Edit Profil</h2>
        <p>Perbarui foto dan password akun Anda</p>
    </div>
</header>

<!-- CARD EDIT -->
<div class="container flex-grow-1">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card-edit">

                <?php if($success): ?>
                    <div class="alert alert-success"><?= $success ?></div>
                <?php endif; ?>
                <?php if($error): ?>
                    <div class="alert alert-danger"><?= $error ?></div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">
                    <?php if($has_foto): ?>
                        <img src="<?= $path_foto ?>" class="avatar-box mb-3">
                    <?php else: ?>
                        <div class="initial-placeholder mb-3"><?= strtoupper(substr($user_data['nama'], 0, 1)) ?></div>
                    <?php endif; ?>

                    <div class="mb-3 text-start">
                        <label class="form-label">Upload Foto Baru</label>
                        <input type="file" name="foto" class="form-control">
                    </div>

                    <div class="mb-3 text-start">
                        <label class="form-label">Password Baru</label>
                        <input type="text" name="pw_plain" class="form-control" value="<?= $user_data['password_plain'] ?>">
                    </div>

                    <div class="d-flex flex-column gap-2">
                        <button type="submit" name="simpan" class="btn btn-maroon w-100"><i class="fa-solid fa-floppy-disk me-2"></i>Simpan Perubahan</button>
                        <a href="profil.php" class="btn btn-maroon w-100"><i class="fa-solid fa-arrow-left me-2"></i>Batal</a>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>

<<!-- FOOTER -->
<footer class="main-footer">
    <div class="container">
        <div class="footer-content">
            <span>&copy; <?= date('Y'); ?></span>
            <span class="mx-1">|</span>
            <span>Aplikasi <b>SIPAS SEKOLAH</b></span>
            <span class="mx-1">|</span>
            <span class="d-none d-md-inline">Semua Hak Dilindungi</span>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>