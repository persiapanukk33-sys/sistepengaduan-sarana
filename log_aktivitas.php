<?php
session_start();
include 'koneksi.php';

// Proteksi Admin
if(!isset($_SESSION['admin'])){
    header("Location: login_admin.php");
    exit;
}

// ================== HAPUS DATA DENGAN LOG LENGKAP ==================
if(isset($_GET['hapus'])){
    $id = intval($_GET['hapus']);
    
    // Ambil data sebelum dihapus untuk detail log
    $cek = $conn->query("SELECT * FROM pengaduan WHERE id=$id");
    
    if($cek && $cek->num_rows > 0){
        $data = $cek->fetch_assoc();
        $nama_pelapor = $conn->real_escape_string($data['nama']);
        $lokasi_brg = $conn->real_escape_string($data['lokasi']);

        // Ambil data ID terkait jika ada
        $id_user_pengadu = $data['id_user'] ?? null;
        $id_kat_pengadu = $data['id_kategori'] ?? null;

        // Proses Hapus
        $hapus = $conn->query("DELETE FROM pengaduan WHERE id=$id");

        if($hapus){
            $id_admin = $_SESSION['admin']['id_admin'] ?? null; 
            $aksi = "Hapus Pengaduan";
            $detail = "Menghapus data pengaduan milik: $nama_pelapor di lokasi: $lokasi_brg";
            
            // Panggil fungsi log (asumsi fungsi sudah ada di koneksi atau file pendukung)
            if (function_exists('tambah_log')) {
                tambah_log($conn, $aksi, $detail, $id_admin, $id, null, $id_user_pengadu, $id_kat_pengadu);
            }

            echo "<script>alert('Data berhasil dihapus dan dicatat ke log');window.location='log_aktivitas.php';</script>";
            exit;
        }
    }
}

// ================== LOGIKA PENCARIAN & TAMPILAN ==================
$keyword = isset($_GET['keyword']) ? $conn->real_escape_string($_GET['keyword']) : '';
$tgl_pilih = isset($_GET['tgl_pilih']) ? $conn->real_escape_string($_GET['tgl_pilih']) : '';

$query_sql = "SELECT l.*, a.email as email_admin, u.nama as nama_user 
              FROM log_aktivitas l 
              LEFT JOIN admin a ON l.id_admin = a.id_admin 
              LEFT JOIN user u ON l.id_user = u.id 
              WHERE 1=1";

if ($keyword != '') {
    $query_sql .= " AND (l.aksi LIKE '%$keyword%' OR l.detail LIKE '%$keyword%' OR a.email LIKE '%$keyword%' OR u.nama LIKE '%$keyword%')";
}
if ($tgl_pilih != '') {
    $query_sql .= " AND DATE(l.waktu) = '$tgl_pilih'";
}
$query_sql .= " ORDER BY l.id_log DESC"; 
$result = $conn->query($query_sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Log Aktivitas | SIPAS SEKOLAH</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --maroon: #800000;
            --maroon-hover: #a52a2a;
            --bg-light: #fdfafb;
        }
        body { background: var(--bg-light); font-family: 'Poppins', sans-serif; margin: 0; overflow-x: hidden; }
        
        .navbar-mobile {
            background: var(--maroon); padding: 15px 20px; display: none;
            justify-content: space-between; align-items: center;
            position: sticky; top: 0; z-index: 1000; box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        /* SIDEBAR DISAMAKAN DENGAN KATEGORI.PHP */
        .sidebar { width: 280px; min-height: 100vh; background: var(--maroon); color: white; padding: 25px 15px; position: fixed; left: 0; top: 0; transition: all 0.3s ease; z-index: 1100; }
        .sidebar-logo { text-align: center; margin-bottom: 30px; }
        .sidebar-logo img { width: 65px; border-radius: 50%; border: 3px solid rgba(255,255,255,0.2); padding: 5px; }
        .sidebar-logo span { display: block; margin-top: 15px; font-weight: 700; text-transform: uppercase; }
        .sidebar a { display: flex; align-items: center; color: rgba(255,255,255,0.8); padding: 12px 20px; border-radius: 10px; text-decoration: none; margin-bottom: 8px; transition: 0.3s; font-size: 1rem; }
        .sidebar a i { width: 25px; font-size: 1.1rem; }
        .sidebar a:hover { background: var(--maroon-hover); color: white; padding-left: 25px; }
        .sidebar a.active { background: white; color: var(--maroon); font-weight: 600; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
       
        .main-content { margin-left: 280px; padding: 30px; transition: all 0.3s; }
        .box {
            background: white; border-radius: 15px; padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05); border: 1px solid #eee; margin-bottom: 25px;
        }
        .btn-maroon { background-color: var(--maroon); color: white; border-radius: 10px; font-weight: 600; border: none; transition: 0.3s; }
        .btn-maroon:hover { background-color: var(--maroon-hover); color: white; transform: translateY(-2px); }
        
        .table thead { background: var(--maroon); color: white; }
        .table thead th { border: none; padding: 15px; font-size: 0.9rem; }
        .table tbody td { padding: 15px; font-size: 0.85rem; border-bottom: 1px solid #f1f1f1; }

        .badge-aksi {
            font-size: 0.7rem; padding: 5px 12px; border-radius: 20px; font-weight: 600;
            background-color: #fff0f0; color: var(--maroon); border: 1px solid #ffebeb;
        }
        code.ip-text { color: #d63384; background: #f8f9fa; padding: 2px 6px; border-radius: 4px; font-size: 0.75rem; }
        .overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1050; }

        @media (max-width: 991px) {
            .navbar-mobile { display: flex; }
            .sidebar { left: -280px; } 
            .sidebar.show { left: 0; }
            .main-content { margin-left: 0; padding: 20px; }
            .overlay.active { display: block; }
        }
        /* ================= RESPONSIVE MOBILE LOG AKTIVITAS ================= */
@media (max-width:768px){

h2{
font-size:20px;
}

.main-content{
padding:15px !important;
}

.box{
padding:15px !important;
}

/* FILTER */
.box form .col-md-6,
.box form .col-md-3{
width:100%;
}

.box form .d-flex{
flex-direction:column;
gap:8px;
}

.box form .btn{
width:100%;
}

/* TABLE MOBILE CARD */
.table thead{
display:none;
}

.table tbody tr{
display:block;
background:#fff;
border-radius:12px;
padding:12px;
margin-bottom:12px;
box-shadow:0 3px 10px rgba(0,0,0,0.05);
}

.table tbody td{
display:block;
border:none !important;
padding:6px 0;
font-size:12px;
}

/* label kiri */
.table tbody td:before{
display:block;
font-weight:600;
color:#666;
margin-bottom:2px;
}

.table tbody td:nth-child(1):before{content:"No";}
.table tbody td:nth-child(2):before{content:"Waktu";}
.table tbody td:nth-child(3):before{content:"Aksi";}
.table tbody td:nth-child(4):before{content:"Detail";}
.table tbody td:nth-child(5):before{content:"IP Address";}

.badge-aksi{
font-size:10px;
}

code.ip-text{
font-size:10px;
}

}

    </style>
</head>
<body>

<div class="overlay" id="overlay"></div>

<div class="navbar-mobile">
    <button class="btn text-white p-0" id="btnHamburger">
        <i class="fa fa-bars fs-3"></i>
    </button>
    <span class="text-white fw-bold">SIPAS SEKOLAH</span>
    <img src="uploads/sipas.jpeg" width="35" class="rounded-circle border">
</div>

<div class="d-flex">
    <div class="sidebar shadow" id="sidebarMenu">
        <div class="sidebar-logo">
            <img src="uploads/sipas.jpeg" alt="Logo">
            <span>SIPAS SEKOLAH</span>
        </div>
        <a href="dashboard_admin.php"><i class="fa fa-home"></i> Dashboard</a>
        <a href="data_pengaduan.php"><i class="fa fa-file-invoice"></i> Data Pengaduan</a>
        <a href="kategori.php"><i class="fa fa-tags"></i> Kelola Kategori</a>
        <a href="admin_user.php"><i class="fa fa-users-cog"></i> Kelola User</a>
        <a href="laporan.php"><i class="fa fa-chart-line"></i> Laporan</a>
        <a href="log_aktivitas.php" class="active"><i class="fa fa-history"></i> Log Aktivitas</a>
        <hr class="text-white-50 my-4">
        <a href="logout_admin.php" class="text-warning"><i class="fa fa-sign-out-alt"></i> Logout</a>
    </div>

    <div class="main-content flex-fill">
        <div class="mb-4">
            <h2 class="fw-bold text-dark mb-1">Log Aktivitas</h2>
            <p class="text-muted small">Riwayat tindakan sistem dan admin secara real-time.</p>
        </div>

        <div class="box mb-4">
            <form method="GET" action="" class="row g-3">
                <div class="col-md-6">
                    <label class="small fw-bold text-muted mb-1">PENCARIAN</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0"><i class="fa fa-search text-muted"></i></span>
                        <input type="text" name="keyword" class="form-control border-start-0" placeholder="Cari aksi, detail, atau pelaku..." value="<?= htmlspecialchars($keyword) ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="small fw-bold text-muted mb-1">TANGGAL</label>
                    <input type="date" name="tgl_pilih" class="form-control form-control-sm" value="<?= $tgl_pilih ?>">
                </div>
                <div class="col-md-3 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-sm btn-maroon flex-grow-1">Filter</button>
                    <?php if($keyword != '' || $tgl_pilih != ''): ?>
                        <a href="log_aktivitas.php" class="btn btn-sm btn-light border"><i class="fa fa-sync"></i></a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="box">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th class="text-center" width="50">No</th>
                            <th width="150">Waktu</th>
                            <th width="180">Aksi & Pelaku</th>
                            <th>Detail Aktivitas</th>
                            <th class="text-center" width="130">IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = 1; 
                        if($result && $result->num_rows > 0):
                            while($row = $result->fetch_assoc()): 
                                $ip_display = ($row['ip_address'] == '::1') ? '127.0.0.1' : $row['ip_address'];
                                
                                $pelaku = "Sistem";
                                if($row['email_admin']) {
                                    $pelaku = "<i class='fa fa-user-shield me-1'></i> " . explode('@', $row['email_admin'])[0];
                                } elseif($row['nama_user']) {
                                    $pelaku = "<i class='fa fa-user me-1'></i> " . $row['nama_user'];
                                }
                        ?>
                        <tr>
                            <td class="text-center text-muted small"><?= $no++ ?></td>
                            <td>
                                <div class="fw-bold" style="font-size: 0.8rem;"><?= date('d M Y', strtotime($row['waktu'])) ?></div>
                                <div class="text-muted" style="font-size: 0.75rem;"><i class="far fa-clock me-1"></i><?= date('H:i', strtotime($row['waktu'])) ?> WIB</div>
                            </td>
                            <td>
                                <span class="badge-aksi">
                                    <i class="fa-solid fa-bolt-lightning me-1"></i>
                                    <?= htmlspecialchars($row['aksi']) ?>
                                </span>
                                <div class="small text-muted mt-1" style="font-size: 0.7rem;">Oleh: <strong><?= $pelaku ?></strong></div>
                            </td>
                            <td>
                                <div class="text-dark" style="font-size: 0.8rem; line-height: 1.5; max-width: 400px;">
                                    <?= htmlspecialchars($row['detail']) ?>
                                    <?php if($row['id_pengaduan']): ?>
                                        <br><span class="badge bg-light text-dark border mt-1" style="font-size: 0.65rem;">Ref ID: #<?= $row['id_pengaduan'] ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="text-center">
                                <code class="ip-text"><?= $ip_display ?></code>
                            </td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted small">
                                <i class="fa fa-info-circle d-block mb-2 fs-4 opacity-50"></i>
                                Belum ada riwayat aktivitas ditemukan.
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const btn = document.getElementById('btnHamburger');
    const menu = document.getElementById('sidebarMenu');
    const overlay = document.getElementById('overlay');

    btn.onclick = () => { menu.classList.toggle('show'); overlay.classList.toggle('active'); };
    overlay.onclick = () => { menu.classList.remove('show'); overlay.classList.remove('active'); };
</script>
</body>
</html>