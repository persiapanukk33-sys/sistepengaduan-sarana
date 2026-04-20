<?php
// Tampilkan error untuk melacak jika ada masalah lain
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include 'koneksi.php';

// Proteksi Halaman Admin
if(!isset($_SESSION['admin'])){
    header("Location: login_admin.php");
    exit;
}

// ================== LOGIKA PHP ASLI (Tanpa Merubah Logic) ==================
if(isset($_GET['hapus'])){
    $id = intval($_GET['hapus']);
    $cek = $conn->query("SELECT * FROM pengaduan WHERE id=$id");
    if($cek && $cek->num_rows > 0){
        $data_lama = $cek->fetch_assoc();
        $nama_pelapor = $conn->real_escape_string($data_lama['nama']);
        $lokasi_brg   = $conn->real_escape_string($data_lama['lokasi']);
        $hapus = $conn->query("DELETE FROM pengaduan WHERE id=$id");
        if($hapus){
            $admin_user = is_array($_SESSION['admin']) ? ($_SESSION['admin']['username'] ?? 'Admin') : $_SESSION['admin'];
            $aksi = "Hapus Pengaduan";
            $detail = "Admin ($admin_user) menghapus pengaduan dari: $nama_pelapor (Lokasi: $lokasi_brg)";
            $ip_address = $_SERVER['REMOTE_ADDR'];
            $conn->query("INSERT INTO log_aktivitas (aksi, detail, ip_address) VALUES ('$aksi', '$detail', '$ip_address')");
            header("Location: data_pengaduan.php?status=deleted");
            exit;
        }
    }
}

// ================== LOGIKA SEARCH & FILTER ==================
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$filter_status = isset($_GET['filter']) ? $conn->real_escape_string($_GET['filter']) : '';

$query_str = "SELECT * FROM pengaduan WHERE 1=1";
if($search != '') {
    $query_str .= " AND (nama LIKE '%$search%' OR lokasi LIKE '%$search%')";
}
if($filter_status != '') {
    $query_str .= " AND status='$filter_status'";
}
$query_str .= " ORDER BY tanggal DESC";

$result = $conn->query($query_str);
$total_tampil = $result ? $result->num_rows : 0; 

// Statistik untuk Kartu Atas
$st_total = $conn->query("SELECT COUNT(*) as total FROM pengaduan")->fetch_assoc()['total'] ?? 0;
$st_menunggu = $conn->query("SELECT COUNT(*) as total FROM pengaduan WHERE status='Menunggu'")->fetch_assoc()['total'] ?? 0;
$st_proses = $conn->query("SELECT COUNT(*) as total FROM pengaduan WHERE status='Diproses'")->fetch_assoc()['total'] ?? 0;
$st_selesai = $conn->query("SELECT COUNT(*) as total FROM pengaduan WHERE status='Selesai'")->fetch_assoc()['total'] ?? 0;

// Notifikasi Konfirmasi Selesai
$cek_kolom = $conn->query("SHOW COLUMNS FROM pengaduan LIKE 'konfirmasi_user'");
$total_konfirmasi = 0;
if($cek_kolom && $cek_kolom->num_rows > 0) {
    $notif = $conn->query("SELECT COUNT(*) as total FROM pengaduan WHERE konfirmasi_user='Sudah' AND status='Selesai'");
    $total_konfirmasi = ($notif) ? $notif->fetch_assoc()['total'] : 0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Data Pengaduan | SIPAS SEKOLAH</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
:root { --maroon: #800000; --maroon-hover: #a52a2a; --bg-light: #fdfafb; }
body { background: var(--bg-light); font-family: 'Poppins', sans-serif; margin: 0; }

/* Navbar Mobile */
.navbar-mobile { background: var(--maroon); padding: 15px 20px; display: none; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 1000; }

/* Sidebar Asli (Tetap 280px) */
.sidebar { width: 280px; min-height: 100vh; background: var(--maroon); color: white; padding: 25px 15px; position: fixed; left: 0; top: 0; transition: all 0.3s ease; z-index: 1100; }
.sidebar-logo { text-align: center; margin-bottom: 30px; }
.sidebar-logo img { width: 65px; border-radius: 50%; border: 3px solid rgba(255,255,255,0.2); padding: 5px; }
.sidebar-logo span { display: block; margin-top: 15px; font-weight: 700; text-transform: uppercase; }
.sidebar a { display: flex; align-items: center; color: rgba(255,255,255,0.8); padding: 12px 20px; border-radius: 10px; text-decoration: none; margin-bottom: 8px; transition: 0.3s; }
.sidebar a i { width: 25px; font-size: 1.1rem; }
.sidebar a:hover { background: var(--maroon-hover); color: white; padding-left: 25px; }
.sidebar a.active { background: white; color: var(--maroon); font-weight: 600; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }

.main-content { margin-left: 280px; padding: 30px; transition: all 0.3s; }
.box { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); border: 1px solid #eee; }

/* Kartu Statistik */
.card-stat { border-radius: 15px; color: white; padding: 20px; position: relative; overflow: hidden; border: none; margin-bottom: 10px; }
.card-stat i { position: absolute; right: -10px; bottom: -10px; font-size: 3rem; opacity: 0.2; }
.bg-maroon-total { background: linear-gradient(45deg, #4a0000, #800000); } 

/* Table */
.table thead { background: var(--maroon); color: white; }
.table thead th { border: none; padding: 15px; font-size: 0.9rem; }
.badge-status { font-size: 0.75rem; padding: 6px 12px; border-radius: 20px; }
.btn-maroon { background-color: var(--maroon); color: white; border-radius: 8px; }
.overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1050; }

/* MEDIA QUERIES RESPONSIVE */
@media (max-width: 991px) {
    .navbar-mobile { display: flex; }
    .sidebar { left: -280px; }
    .sidebar.show { left: 0; }
    .main-content { margin-left: 0; padding: 20px; }
    .overlay.active { display: block; }
}

@media (max-width: 768px) {
    .box { padding: 15px; }
    /* Form pencarian jadi full width */
    form.d-flex { flex-direction: column; width: 100%; }
    form.d-flex .input-group, form.d-flex select, form.d-flex button { width: 100% !important; }
    
    /* Responsive Table (Card View) */
    .table thead { display: none; }
    .table tbody tr { display: block; background: white; border: 1px solid #eee; border-radius: 12px; margin-bottom: 15px; padding: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.03); }
    .table tbody td { display: flex; justify-content: space-between; align-items: center; text-align: right; border: none !important; padding: 8px 5px; }
    .table tbody td::before { content: attr(data-label); font-weight: 600; color: #888; text-transform: uppercase; font-size: 10px; float: left; }
    .table tbody td .d-flex { justify-content: flex-end; width: 100%; }
}
</style>
</head>
<body>

<div class="overlay" id="overlay"></div>

<div class="navbar-mobile">
    <button class="btn text-white p-0" id="btnHamburger"><i class="fa fa-bars fs-3"></i></button>
    <span class="text-white fw-bold">SIPAS SEKOLAH</span>
    <img src="uploads/sipas.jpeg" width="35" class="rounded-circle border">
</div>

<div class="d-flex flex-row">
    <div class="sidebar shadow" id="sidebarMenu">
        <div class="sidebar-logo">
            <img src="uploads/sipas.jpeg" alt="Logo">
            <span>SIPAS SEKOLAH</span>
        </div>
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
        <h2 class="fw-bold text-dark mb-1">Data Pengaduan</h2>
        <p class="text-muted mb-4 small">Kelola semua laporan fasilitas sekolah.</p>

        <div class="row g-2 mb-4 text-center">
            <div class="col-md-3 col-6">
                <div class="card-stat bg-maroon-total shadow-sm">
                    <small>Total Laporan</small>
                    <h3 class="fw-bold m-0"><?= $st_total ?></h3>
                    <i class="fa fa-database"></i>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card-stat bg-secondary shadow-sm">
                    <small>Menunggu</small>
                    <h3 class="fw-bold m-0"><?= $st_menunggu ?></h3>
                    <i class="fa fa-clock"></i>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card-stat bg-warning text-dark shadow-sm">
                    <small>Diproses</small>
                    <h3 class="fw-bold m-0"><?= $st_proses ?></h3>
                    <i class="fa fa-spinner fa-spin"></i>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card-stat bg-success shadow-sm">
                    <small>Selesai</small>
                    <h3 class="fw-bold m-0"><?= $st_selesai ?></h3>
                    <i class="fa fa-check-circle"></i>
                </div>
            </div>
        </div>

        <?php if($total_konfirmasi > 0): ?>
        <div class="alert alert-light border-start border-4 border-maroon mb-4 shadow-sm py-3" style="font-size: 0.9rem;">
            <i class="fa fa-bell text-maroon me-2"></i>
            Ada <b><?= $total_konfirmasi ?></b> laporan yang sudah dikonfirmasi selesai oleh user.
        </div>
        <?php endif; ?>

        <div class="box">
            <div class="row g-2 mb-4 align-items-center">
                <div class="col-md-4">
                    <h5 class="fw-bold m-0">Daftar Pengaduan</h5>
                </div>
                <div class="col-md-8">
                    <form method="GET" action="" class="d-flex gap-2 justify-content-md-end">
                        <div class="input-group input-group-sm w-50 shadow-sm">
                            <span class="input-group-text bg-white border-end-0"><i class="fa fa-search text-muted"></i></span>
                            <input type="text" name="search" class="form-control border-start-0 ps-0" placeholder="Cari..." value="<?= htmlspecialchars($search) ?>">
                        </div>
                        <select name="filter" class="form-select form-select-sm w-auto shadow-sm">
                            <option value="">Semua Status</option>
                            <option value="Menunggu" <?= $filter_status == 'Menunggu' ? 'selected' : '' ?>>Menunggu</option>
                            <option value="Diproses" <?= $filter_status == 'Diproses' ? 'selected' : '' ?>>Diproses</option>
                            <option value="Selesai" <?= $filter_status == 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                        </select>
                        <button type="submit" class="btn btn-maroon btn-sm px-3 shadow-sm">Filter</button>
                    </form>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>No</th><th>Tanggal</th><th>Pelapor</th><th>Lokasi</th><th>Status</th><th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if($total_tampil > 0): $no=1; while($row=$result->fetch_assoc()): ?>
                        <tr>
                            <td data-label="No" class="fw-bold"><?= $no++ ?></td>
                            <td data-label="Tanggal">
                                <div class="fw-bold small"><?= date('d M Y', strtotime($row['tanggal'])) ?></div>
                                <div class="text-muted" style="font-size: 10px;"><?= date('H:i', strtotime($row['tanggal'])) ?> WIB</div>
                            </td>
                            <td data-label="Pelapor">
                                <div class="fw-bold small"><?= htmlspecialchars($row['nama']) ?></div>
                                <div class="text-muted" style="font-size: 10px;">NISN: <?= htmlspecialchars($row['nisn'] ?? '-') ?></div>
                            </td>
                            <td data-label="Lokasi">
                                <div class="badge bg-light text-dark border mb-1" style="font-size: 10px;">#<?= htmlspecialchars($row['id_kategori'] ?? 'Kat') ?></div>
                                <div class="small"><i class="fa fa-map-marker-alt text-danger"></i> <?= htmlspecialchars($row['lokasi']) ?></div>
                            </td>
                            <td data-label="Status">
                                <?php 
                                    $st = $row['status'];
                                    $bg = ($st == 'Selesai') ? 'bg-success' : (($st == 'Diproses') ? 'bg-warning text-dark' : 'bg-secondary');
                                ?>
                                <span class="badge <?= $bg ?> badge-status"><?= $st ?></span>
                            </td>
                            <td data-label="Aksi" class="text-center">
                                <div class="d-flex justify-content-md-center gap-1">
                                    <a href="detail_pengaduan.php?id=<?= $row['id'] ?>" class="btn btn-maroon btn-sm"><i class="fa fa-eye"></i></a>
                                    <button onclick="hapusData(<?= $row['id'] ?>, '<?= addslashes($row['nama']) ?>')" class="btn btn-outline-danger btn-sm"><i class="fa fa-trash"></i></button>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; else: ?>
                        <tr><td colspan="6" class="text-center py-5 text-muted">Data tidak ditemukan.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
// Kontrol Hamburger Mobile
const btn = document.getElementById('btnHamburger');
const menu = document.getElementById('sidebarMenu');
const overlay = document.getElementById('overlay');

btn.onclick = () => { menu.classList.toggle('show'); overlay.classList.toggle('active'); };
overlay.onclick = () => { menu.classList.remove('show'); overlay.classList.remove('active'); };

function hapusData(id, nama) {
    Swal.fire({
        title: 'Hapus Pengaduan?',
        text: "Laporan dari " + nama + " akan dihapus permanen!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#800000',
        confirmButtonText: 'Ya, Hapus!'
    }).then((result) => { if (result.isConfirmed) { window.location.href = "data_pengaduan.php?hapus=" + id; } })
}

const urlParams = new URLSearchParams(window.location.search);
if (urlParams.get('status') === 'deleted') {
    Swal.fire({ title: 'Berhasil!', text: 'Data pengaduan telah dihapus.', icon: 'success', confirmButtonColor: '#800000' });
    window.history.replaceState({}, document.title, window.location.pathname);
}
</script>
</body>
</html>