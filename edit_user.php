<?php
include 'koneksi.php';

$id = $_GET['id'];
$data = $conn->query("SELECT * FROM user WHERE id='$id'")->fetch_assoc();

if (isset($_POST['update'])) {
    $nisn     = $_POST['nisn'];
    $nama     = $_POST['nama'];
    $kelas    = $_POST['kelas'];
    $jurusan  = $_POST['jurusan'];
    $password = $_POST['password'];

    $conn->query("UPDATE user SET 
        nisn='$nisn',
        nama='$nama',
        kelas='$kelas',
        jurusan='$jurusan',
        password_plain='$password'
        WHERE id='$id'
    ");

    echo "<script>alert('Data berhasil diupdate');window.location='admin_user.php';</script>";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User - SIPAS SEKOLAH</title>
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
        .nav-link { 
            color: #fff !important; 
            font-weight: 600; 
            font-size: 0.95rem; 
            transition: all 0.3s ease; 
            opacity: 0.9; 
        }
        .nav-link:hover { opacity: 1; transform: translateY(-1px); }

        /* HEADER */
        .header-bg {
            background: var(--maroon-gradient);
            height: 150px;
            padding-top: 50px;
            border-radius: 0 0 50px 50px;
            color: white;
            text-align: center;
        }

        /* CARD FORM */
        .card-form {
            border-radius: 25px;
            background: white;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            margin-top: -60px;
            padding: 30px;
        }

        .btn-maroon {
            background: var(--maroon-gradient);
            color: white !important;
            padding: 10px 20px;
            border-radius: 12px;
            font-weight: 700;
            border: none;
            font-size: 0.85rem;
        }

        .btn-maroon:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(128,0,0,0.2);
        }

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
        <a class="navbar-brand d-flex align-items-center" href="admin_user.php">
            <img src="uploads/sipas.png" alt="Logo">
            <span>SIPAS</span>
        </a>
        <div class="d-flex align-items-center gap-4">
            <a class="nav-link" href="admin_user.php">Daftar User</a>
            <a class="nav-link" href="admin_laporan.php">Laporan</a>
        </div>
    </div>
</nav>

<!-- HEADER -->
<header class="header-bg">
    <div class="container text-center">
        <h2 class="fw-bold">Edit User</h2>
        <p class="opacity-75">Perbarui informasi user dengan aman</p>
    </div>
</header>

<!-- FORM CARD -->
<div class="container flex-grow-1 my-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card-form">
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">NISN</label>
                        <input type="text" name="nisn" class="form-control" value="<?= htmlspecialchars($data['nisn']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama</label>
                        <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($data['nama']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kelas</label>
                        <input type="text" name="kelas" class="form-control" value="<?= htmlspecialchars($data['kelas']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jurusan</label>
                        <input type="text" name="jurusan" class="form-control" value="<?= htmlspecialchars($data['jurusan']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="text" name="password" class="form-control" value="<?= htmlspecialchars($data['password_plain']) ?>">
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" name="update" class="btn btn-maroon flex-grow-1">
                            <i class="fa-solid fa-floppy-disk me-2"></i> Update
                        </button>
                        <a href="admin_user.php" class="btn btn-secondary flex-grow-1">
                            <i class="fa-solid fa-arrow-left me-2"></i> Kembali
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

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