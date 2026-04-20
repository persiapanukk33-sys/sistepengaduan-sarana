<?php
session_start();
include 'koneksi.php';

// 1. Proteksi Admin
if(!isset($_SESSION['admin'])){
    header("Location: login_admin.php");
    exit;
}

// 2. Ambil ID Admin dari Session Array
$id_admin = $_SESSION['admin']['id_admin'] ?? 0;

// 3. Ambil data pengaduan
$id = intval($_GET['id']);
$query = $conn->query("SELECT * FROM pengaduan WHERE id='$id'");
$data = $query->fetch_assoc();

if (!$data) {
    echo "<script>alert('Data tidak ditemukan!'); window.location='data_pengaduan.php';</script>";
    exit;
}

// Cek apakah status sudah Selesai (Untuk proteksi perubahan)
$is_locked = ($data['status'] == 'Selesai');

// =====================
// AMBIL FOTO BUKTI PERBAIKAN
// =====================
$foto_perbaikan = '';
$q_bukti = $conn->query("
    SELECT foto_bukti 
    FROM tanggapan 
    WHERE id_pengaduan='$id' 
    AND foto_bukti IS NOT NULL 
    ORDER BY id_tanggapan DESC 
    LIMIT 1
");

if($q_bukti && $q_bukti->num_rows > 0){
    $d_bukti = $q_bukti->fetch_assoc();
    $foto_perbaikan = $d_bukti['foto_bukti'];
}

// =====================
// SIMPAN TANGGAPAN & LOG AKTIVITAS (FIXED ID KATEGORI)
// =====================
$is_success = false;
if(isset($_POST['kirim'])){
    if ($is_locked) {
        header("Location: detail_pengaduan.php?id=$id");
        exit;
    }

    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $tanggapan = mysqli_real_escape_string($conn, $_POST['tanggapan']);
    $tgl = date('Y-m-d H:i:s');
    $ip_address = $_SERVER['REMOTE_ADDR'];

    // Update status pengaduan
    $conn->query("UPDATE pengaduan SET status='$status' WHERE id='$id'");

    // Insert ke tabel tanggapan
    $jenis = "Admin";
    $insert = $conn->query("
        INSERT INTO tanggapan
        (id_pengaduan, id_admin, jenis, tanggapan, created_at)
        VALUES
        ('$id', '$id_admin', '$jenis', '$tanggapan', '$tgl')
    ");

    if($insert){
        // AMBIL DATA RELASI UNTUK LOG
        $id_tanggapan_baru = $conn->insert_id;
        $id_user_pelapor = $data['id_user'] ?? NULL;
        $id_kategori = $data['id_kategori'] ?? NULL; // Ambil ID Kategori dari pengaduan
        
        $aksi = "Memberi Tanggapan";
        $detail_log = "Admin memberi tanggapan pada pengaduan milik: " . $data['nama'] . ". Status menjadi: " . $status;

        // Query Log lengkap dengan id_kategori
        $stmt_log = $conn->prepare("INSERT INTO log_aktivitas (aksi, detail, id_admin, id_pengaduan, id_tanggapan, id_user, id_kategori, ip_address, waktu) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        // Parameter bind sesuai kolom: ssiiiiiss
        $stmt_log->bind_param("ssiiiiiss", 
            $aksi, 
            $detail_log, 
            $id_admin, 
            $id, 
            $id_tanggapan_baru, 
            $id_user_pelapor, 
            $id_kategori, 
            $ip_address, 
            $tgl
        );
        
        $stmt_log->execute();
        $is_success = true;
    } else {
        die("Gagal simpan tanggapan: " . $conn->error);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Detail Pengaduan | SIPAS SEKOLAH</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
:root { --maroon: #800000; --maroon-hover: #a52a2a; --bg-light: #fdfafb; }
body { background: var(--bg-light); font-family: 'Poppins', sans-serif; margin: 0; }
.navbar-mobile { background: var(--maroon); padding: 15px 20px; display: none; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 1000; }
.sidebar { width: 280px; min-height: 100vh; background: var(--maroon); color: white; padding: 25px 15px; position: fixed; left: 0; top: 0; transition: all 0.3s ease; z-index: 1100; }
.sidebar-logo { text-align: center; margin-bottom: 30px; }
.sidebar-logo img { width: 65px; border-radius: 50%; border: 3px solid rgba(255,255,255,0.2); padding: 5px; }
.sidebar-logo span { display: block; margin-top: 15px; font-weight: 700; text-transform: uppercase; }
.sidebar a { display: flex; align-items: center; color: rgba(255,255,255,0.8); padding: 12px 20px; border-radius: 10px; text-decoration: none; margin-bottom: 8px; transition: 0.3s; }
.sidebar a i { width: 25px; font-size: 1.1rem; }
.sidebar a:hover { background: var(--maroon-hover); color: white; padding-left: 25px; }
.sidebar a.active { background: white; color: var(--maroon); font-weight: 600; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
.main-content { margin-left: 280px; padding: 30px; }
.box { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); }
.label-detail { font-size: 0.75rem; font-weight: 600; color: #555; }
.value-detail { font-size: 0.85rem; }
.value-small { font-size: 10px; color: #888; }
.desc-box { font-size: 0.85rem; }
@media (max-width: 991px) { .navbar-mobile { display: flex; } .sidebar { left: -280px; } .sidebar.show { left: 0; } .main-content { margin-left: 0; } .overlay { display: none; position: fixed; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1050; } .overlay.active { display: block; } }
.img-detail { width: 100%; max-width: 100%; max-height: 300px; object-fit: contain; border-radius: 10px; border: 1px solid #eee; margin-bottom: 10px; }
.box-foto { background: #f8f9fa; border-radius: 10px; padding: 15px; border: 1px dashed #ddd; height: 100%; }
</style>
</head>
<body>
<div class="overlay" id="overlay"></div>
<div class="navbar-mobile">
    <button class="btn text-white p-0" id="btnHamburger"><i class="fa fa-bars fs-3"></i></button>
    <span class="text-white fw-bold">SIPAS SEKOLAH</span>
    <img src="uploads/sipas.jpeg" width="35" class="rounded-circle border">
</div>

<div class="d-flex">
<div class="sidebar shadow" id="sidebarMenu">
    <div class="sidebar-logo"><img src="uploads/sipas.jpeg"><span>SIPAS SEKOLAH</span></div>
    <a href="dashboard_admin.php"><i class="fa fa-home"></i> Dashboard</a>
    <a href="data_pengaduan.php" class="active"><i class="fa fa-file-invoice"></i> Data Pengaduan</a>
    <a href="kategori.php"><i class="fa fa-tags"></i> Kelola Kategori</a>
    <a href="admin_user.php"><i class="fa fa-users-cog"></i> Kelola User</a>
    <a href="laporan.php"><i class="fa fa-chart-line"></i> Laporan</a>
    <a href="log_aktivitas.php"><i class="fa fa-history"></i> Log Aktivitas</a>
    <hr class="text-white-50 my-4">
    <a href="logout_admin.php" class="text-warning"><i class="fa fa-sign-out-alt"></i> Logout</a>
</div>

<div class="main-content flex-fill">
<h2 class="fw-bold text-dark mb-1">Detail Pengaduan</h2>
<p class="text-muted mb-4 small">Informasi lengkap laporan fasilitas sekolah.</p>

<div class="box">

<?php if($is_locked): ?>
    <div class="alert alert-success d-flex align-items-center mb-4" style="border-radius:12px; border:none; background-color: #d1e7dd; color: #0f5132;">
        <i class="fa fa-check-circle me-2 fs-5"></i>
        <div style="font-size: 0.85rem;">
            <strong>Status Terkunci:</strong> Pengaduan ini telah berstatus <b>Selesai</b>. Perubahan status tidak lagi diizinkan.
        </div>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-4">
        <div class="mb-3">
            <div class="label-detail">Nama</div>
            <div class="value-detail"><?= htmlspecialchars($data['nama']) ?></div>
            <div class="value-small">NISN: <?= $data['nisn'] ?: '-' ?></div>
        </div>
        <div class="mb-3">
            <div class="label-detail">Kategori</div>
            <span class="badge bg-light border text-dark" style="font-size:10px;">#<?= htmlspecialchars($data['id_kategori']) ?></span>
        </div>
        <div class="mb-3">
            <div class="label-detail">Lokasi</div>
            <div class="value-detail"><?= htmlspecialchars($data['lokasi']) ?></div>
        </div>
        <div class="mb-3">
            <div class="label-detail">Tanggal Lapor</div>
            <div class="value-detail"><?= date('d M Y', strtotime($data['tanggal'])) ?></div>
            <div class="value-small"><?= date('H:i', strtotime($data['tanggal'])) ?> WIB</div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="row">
            <div class="col-6">
                <div class="box-foto mb-3">
                    <div class="label-detail mb-2 text-danger"><i class="fa fa-info-circle me-1"></i> Kondisi Awal</div>
                    <?php if($data['foto']): ?>
                        <img src="uploads/<?= $data['foto'] ?>" class="img-detail shadow-sm" onclick="window.open(this.src)">
                    <?php else: ?>
                        <div class="text-muted small p-3 border rounded bg-white text-center">Tidak ada foto</div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-6">
                <div class="box-foto mb-3" style="border-color: #28a745; background-color: #f0fff4;">
                    <div class="label-detail mb-2 text-success"><i class="fa fa-check-circle me-1"></i> Bukti Perbaikan</div>
                    <?php if(!empty($foto_perbaikan)): ?>
                        <img src="uploads/<?= $foto_perbaikan ?>" class="img-detail shadow-sm border-success" onclick="window.open(this.src)" style="border: 2px solid #28a745;">
                        <div class="text-center mt-2">
                            <span class="badge bg-success" style="font-size: 9px;">Dikirim oleh User</span>
                        </div>
                    <?php else: ?>
                        <div class="text-muted small p-3 border rounded bg-white text-center">Belum ada bukti perbaikan</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<hr>
<div class="mb-3">
    <div class="label-detail">Deskripsi Laporan</div>
    <div class="p-3 bg-light rounded desc-box"><?= nl2br(htmlspecialchars($data['deskripsi'] ?? '-')) ?></div>
</div>

<hr>
<form method="POST" id="formTanggapan">
    <div class="mb-3">
        <label class="label-detail">Update Status</label>
        <select name="status" class="form-control" style="font-size:0.85rem;" <?= $is_locked ? 'disabled' : '' ?>>
            <option value="Menunggu" <?= $data['status']=='Menunggu'?'selected':'' ?>>Menunggu</option>
            <option value="Diproses" <?= $data['status']=='Diproses'?'selected':'' ?>>Diproses</option>
            <option value="Selesai" <?= $data['status']=='Selesai'?'selected':'' ?>>Selesai</option>
        </select>
        <?php if($is_locked): ?>
            <input type="hidden" name="status" value="Selesai">
        <?php endif; ?>
    </div>

    <div class="mb-3">
        <label class="label-detail">Tanggapan Admin</label>
        <?php if(!$is_locked): ?>
        <select class="form-control mb-2" style="font-size:0.85rem;" onchange="document.getElementById('tanggapanText').value = this.value">
            <option value="">-- Pilih Cepat --</option>
            <option value="Pengaduan anda sedang di proses">Pengaduan anda sedang di proses</option>
            <option value="Apakah pengaduan anda sudah di perbaiki">Apakah pengaduan anda sudah di perbaiki</option>
            <option value="Terima kasih, laporan telah kami selesaikan dan diverifikasi.">Laporan Selesai</option>
        </select>
        <?php endif; ?>
        <textarea name="tanggapan" id="tanggapanText" class="form-control" style="font-size:0.85rem;" rows="3" placeholder="Ketik tanggapan Anda di sini..." <?= $is_locked ? 'disabled' : '' ?>></textarea>
    </div>

    <div class="d-flex gap-2">
        <?php if(!$is_locked): ?>
        <button type="submit" class="btn btn-sm text-white px-4" style="background:#800000;">
            <i class="fa fa-paper-plane me-1"></i> Update & Kirim Tanggapan
        </button>
        <?php endif; ?>
        <a href="data_pengaduan.php" class="btn btn-secondary btn-sm px-4">Kembali</a>
    </div>
</form>
</div>
</div>
</div>

<script>
const btn = document.getElementById('btnHamburger');
const menu = document.getElementById('sidebarMenu');
const overlay = document.getElementById('overlay');

btn.onclick = () => { 
    menu.classList.toggle('show'); 
    overlay.classList.toggle('active'); 
};

overlay.onclick = () => { 
    menu.classList.remove('show'); 
    overlay.classList.remove('active'); 
};

document.getElementById('formTanggapan').onsubmit = function(e) {
    e.preventDefault();
    if (<?= json_encode($is_locked) ?>) return false;

    const form = this;
    const teks = document.getElementById('tanggapanText').value.trim();

    if (teks === "") {
        Swal.fire({
            icon: 'warning',
            title: 'Tanggapan Kosong',
            text: 'Harap isi kolom tanggapan terlebih dahulu!',
            confirmButtonColor: '#800000'
        });
        return false;
    }

    Swal.fire({
        title: 'Kirim Tanggapan?',
        text: "Status akan diupdate dan aktivitas akan dicatat dalam log.",
        icon: 'info',
        showCancelButton: true,
        confirmButtonColor: '#800000',
        cancelButtonColor: '#aaa',
        confirmButtonText: 'Ya, Kirim!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            const hiddenInput = document.createElement('input');
            hiddenInput.type = 'hidden';
            hiddenInput.name = 'kirim';
            hiddenInput.value = '1';
            form.appendChild(hiddenInput);
            form.submit();
        }
    });
};

<?php if ($is_success): ?>
    Swal.fire({
        icon: 'success',
        title: 'Berhasil!',
        text: 'Tanggapan terkirim dan log aktivitas telah dicatat.',
        confirmButtonColor: '#800000'
    }).then(() => {
        window.location = 'detail_pengaduan.php?id=<?= $id ?>';
    });
<?php endif; ?>
</script>
</body>
</html>