<?php
session_start();
include 'koneksi.php';

// proteksi admin
if (!isset($_SESSION['admin'])) {
    header("Location: login_admin.php");
    exit();
}

// ambil id pengaduan
$id = $_GET['id'] ?? null;
if (!$id) {
    die("ID tidak ditemukan");
}

// ambil data pengaduan
$data = $conn->query("SELECT * FROM pengaduan WHERE id='$id'");
if (!$data) {
    die("Query error: " . $conn->error);
}
$row = $data->fetch_assoc();

// =======================
// PROSES UPDATE TANGGAPAN
// =======================
if (isset($_POST['submit'])) {

    $tanggapan = $_POST['tanggapan'];
    $status = $_POST['status'];
    $konfirmasi_user = $_POST['konfirmasi_user'];

    // upload foto tanggapan
    $foto_name = $row['foto_tanggapan'];

    if (!empty($_FILES['foto_tanggapan']['name'])) {
        $file = $_FILES['foto_tanggapan']['name'];
        $tmp = $_FILES['foto_tanggapan']['tmp_name'];
        $ext = pathinfo($file, PATHINFO_EXTENSION);

        $foto_name = "tanggapan_" . time() . "." . $ext;
        move_uploaded_file($tmp, "uploads/" . $foto_name);
    }

    $update = $conn->query("
        UPDATE pengaduan SET
            status='$status',
            konfirmasi_user='$konfirmasi_user',
            foto_tanggapan='$foto_name'
        WHERE id='$id'
    ");

    if (!$update) {
        die("Update error: " . $conn->error);
    }

    echo "<script>alert('Tanggapan berhasil disimpan'); window.location='tanggapan.php?id=$id';</script>";
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Tanggapan Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4">
    <div class="card p-4">

        <h4>Tanggapan Pengaduan</h4>

        <p><b>Nama:</b> <?= $row['nama'] ?></p>
        <p><b>Lokasi:</b> <?= $row['lokasi'] ?></p>
        <p><b>Deskripsi:</b> <?= $row['deskripsi'] ?></p>

        <?php if (!empty($row['foto'])): ?>
            <img src="uploads/<?= $row['foto'] ?>" width="200">
        <?php endif; ?>

        <hr>

        <form method="POST" enctype="multipart/form-data">

            <div class="mb-3">
                <label>Status</label>
                <select name="status" class="form-control">
                    <option value="Diproses" <?= $row['status']=="Diproses"?'selected':'' ?>>Diproses</option>
                    <option value="Selesai" <?= $row['status']=="Selesai"?'selected':'' ?>>Selesai</option>
                </select>
            </div>

            <div class="mb-3">
                <label>Konfirmasi User</label>
                <select name="konfirmasi_user" class="form-control">
                    <option value="Belum" <?= $row['konfirmasi_user']=="Belum"?'selected':'' ?>>Belum</option>
                    <option value="Sudah" <?= $row['konfirmasi_user']=="Sudah"?'selected':'' ?>>Sudah</option>
                </select>
            </div>

            <div class="mb-3">
                <label>Upload Foto Tanggapan</label>
                <input type="file" name="foto_tanggapan" class="form-control">
                <?php if (!empty($row['foto_tanggapan'])): ?>
                    <img src="uploads/<?= $row['foto_tanggapan'] ?>" width="150" class="mt-2">
                <?php endif; ?>
            </div>

            <button type="submit" name="submit" class="btn btn-primary">
                Simpan Tanggapan
            </button>

        </form>

    </div>
</div>

</body>
</html>