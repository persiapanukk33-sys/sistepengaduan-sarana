<?php
// login_user.php
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>SIPAS Sekolah</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
:root {
    --maroon: #800000;
    --maroon-gradient: linear-gradient(90deg, #800000, #a52a2a);
    --maroon-soft: #fdfafb;
    --maroon-hero-bg: linear-gradient(135deg, #fff0f0, #ffe6e6);
    --maroon-box: #fff5f5;
}

body{
    min-height:100vh;
    font-family:'Poppins', sans-serif;
    background:#ffffff;
    color:#333;
    scroll-behavior: smooth;
}

/* NAVBAR - Warna disamakan Maroon */
.navbar{
    background: var(--maroon-gradient);
    padding:18px 0;
    box-shadow:0 6px 18px rgba(0,0,0,0.15);
}
.navbar-brand{
    font-weight:700;
    letter-spacing:1px;
    color:#fff !important;
    display:flex;
    align-items:center;
}
.navbar-brand img{
    height: 40px;
    width: 40px;
    margin-right: 10px;
    border-radius: 50%;
    object-fit: cover;
}
.navbar .nav-link, .navbar .btn-masuk{
    font-weight:500;
}
.navbar .nav-link{
    color:#fff !important;
}
.navbar .nav-link:hover{
    opacity:0.8;
}
.btn-masuk{
    background:#ffffff;
    color: var(--maroon);
    font-weight:600;
    border-radius:25px;
    padding:6px 20px;
    border:none;
    transition: 0.3s;
}
.btn-masuk:hover{
    background: var(--maroon-soft);
    color: var(--maroon);
}

/* HERO - Maroon muda gradient responsif */
.hero{
    min-height: calc(100vh - 90px);
    display:flex;
    align-items:center;
    justify-content:center;
    text-align:center;
    background: var(--maroon-hero-bg);
    padding:60px 20px;
    position: relative;
}
.hero-box{
    background: white;
    border-radius:26px;
    padding:60px 50px;
    box-shadow:0 20px 40px rgba(0,0,0,0.08);
    max-width:700px;
    margin:auto;
    border: 1px solid #ffe6e6;
}
.hero small{
    letter-spacing:3px;
    color: var(--maroon);
    font-weight:600;
}
.hero h1{
    font-size:48px;
    font-weight:700;
    margin-top:15px;
    letter-spacing:2px;
    color: var(--maroon);
}
.hero h2{
    font-size:22px;
    font-weight:500;
    margin-top:10px;
    color:#555;
}
.hero p{
    font-size:18px;
    margin-top:25px;
    color:#555;
}

/* ALUR */
.alur-section{
    padding:80px 0;
    background: var(--maroon-soft);
}
.alur-title{
    color: var(--maroon);
    font-weight:700;
    letter-spacing:2px;
}
.alur-box{
    background: #a52a2a;
    border-radius:22px;
    padding:30px 25px;
    box-shadow:0 10px 25px rgba(0,0,0,0.1);
    height:100%;
    transition:0.3s;
    color:white;
    font-weight:500;
}
.alur-box:hover{
    background: var(--maroon);
    transform:translateY(-6px);
}
.alur-number{
    width:50px;
    height:50px;
    background: white;
    color: var(--maroon);
    font-weight:700;
    font-size:20px;
    border-radius:50%;
    display:flex;
    align-items:center;
    justify-content:center;
    margin:0 auto 15px;
}
.alur-icon{
    font-size:50px;
    margin-bottom:15px;
}
.alur-box img{
    width:100px;
    margin-bottom:15px;
    border-radius:12px;
}

 /* FOOTER */
        .main-footer { background: white; padding: 30px 0; margin-top: auto; border-top: 1px solid #eee; }
        .footer-content { display: flex; justify-content: center; align-items: center; gap: 10px; color: #636e72; font-size: 0.9rem; }
        .footer-content b { color: var(--maroon); }
</style>
</head>
<body>

<nav class="navbar navbar-expand-lg">
    <div class="container d-flex justify-content-between align-items-center">
        <a class="navbar-brand" href="index.php">
            <img src="uploads/sipas.jpeg" alt="Logo SIPAS">
            SIPAS SEKOLAH
        </a>
        <div class="d-flex align-items-center gap-3">
            <a href="login_user.php" class="btn btn-masuk">Masuk</a>
        </div>
    </div>
</nav>

<section class="hero">
    <div class="hero-box">
        <small class="text-uppercase">Selamat Datang di Website</small>
        <h1>SIPAS SEKOLAH</h1>
        <h2>Sistem Pengaduan Sarana Sekolah</h2>
        <p>
            Ada kerusakan fasilitas sekolah?<br>
            Yuk ajukan pengaduan untuk
            <b>perbaikan atau pergantian</b>.
        </p>
    </div>
</section>

<section class="alur-section">
    <div class="container text-center">
        <h2 class="alur-title mb-4">Alur Pengaduan SIPAS</h2>
        <p class="mb-5 text-muted">
            Ikuti langkah berikut untuk menyampaikan pengaduan fasilitas sekolah
        </p>

        <div class="row g-4 justify-content-center">
            <div class="col-md-4 col-lg">
                <div class="alur-box">
                    <div class="alur-number">1</div>
                    <img src="uploads/akun.png" alt="Daftar/Masuk">
                    <h5> Masuk</h5>
                    <p>Pengguna membuat akun atau login ke sistem SIPAS.</p>
                </div>
            </div>

            <div class="col-md-4 col-lg">
                <div class="alur-box">
                    <div class="alur-number">2</div>
                    <img src="uploads/pengaduan.png" alt="Isi Pengaduan">
                    <h5>Isi Pengaduan</h5>
                    <p>Isi form pengaduan sesuai fasilitas yang rusak.</p>
                </div>
            </div>

            <div class="col-md-4 col-lg">
                <div class="alur-box">
                    <div class="alur-number">3</div>
                    <img src="uploads/verivikasi.png" alt="Verifikasi">
                    <h5>Verifikasi</h5>
                    <p>Admin memverifikasi laporan pengaduan.</p>
                </div>
            </div>

            <div class="col-md-6 col-lg">
                <div class="alur-box">
                    <div class="alur-number">4</div>
                    <img src="uploads/loading.png" alt="Proses Perbaikan">
                    <h5>Proses Perbaikan</h5>
                    <p>Pengaduan diproses untuk perbaikan atau penggantian.</p>
                </div>
            </div>

            <div class="col-md-6 col-lg">
                <div class="alur-box">
                    <div class="alur-number">5</div>
                    <img src="uploads/ceklis.png" alt="Selesai">
                    <h5>Selesai</h5>
                    <p>Pengaduan selesai dan tersimpan di sistem.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FOOTER -->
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