<?php
session_start();
include 'koneksi.php';

// Proteksi Admin
if(!isset($_SESSION['admin'])){
    header("Location: login_admin.php");
    exit;
}

// Fungsi bantu log (Sesuai dengan kategori.php)
if (!function_exists('tambah_log')) {
    function tambah_log($conn, $aksi, $keterangan, $id_admin = null, $id_pengaduan = null, $id_tanggapan = null, $id_user = null, $id_kategori = null) {
        $admin_nama = $_SESSION['admin']['nama'] ?? ($_SESSION['admin']['username'] ?? 'Admin');
        $ip_address = $_SERVER['REMOTE_ADDR'];
        
        $stmt = $conn->prepare("INSERT INTO log_aktivitas (aksi, detail, ip_address, id_admin, id_pengaduan, id_tanggapan, id_user, id_kategori) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $detail = "Admin ($admin_nama) $keterangan";
        
        $stmt->bind_param("sssiiiii", $aksi, $detail, $ip_address, $id_admin, $id_pengaduan, $id_tanggapan, $id_user, $id_kategori);
        $stmt->execute();
    }
}

$id_admin_session = $_SESSION['admin']['id_admin'] ?? null;

// ================== LOG AKSES HALAMAN ==================
if(!isset($_GET['status'])){ // Supaya log tidak double saat redirect status
    tambah_log($conn, "Akses Laporan", "membuka halaman rekap laporan", $id_admin_session);
}

// ================== LOG CETAK ==================
if(isset($_GET['cetak'])){
    tambah_log($conn, "Cetak Laporan", "mencetak dokumen laporan", $id_admin_session);
    exit; 
}

$today = date('Y-m-d');
// Sesuaikan dengan logic kategori.php (menggunakan nama_kategori sebagai teks di tabel pengaduan)
$kolom_kategori_db = "id_kategori"; 

/* ====================== LOGIKA FILTER DATA ====================== */
$params = [];
$types = "";
$where = "WHERE 1=1";

if(!empty($_GET['cari'])){
    $cari = "%" . $_GET['cari'] . "%";
    $where .= " AND (nama LIKE ? OR lokasi LIKE ? OR deskripsi LIKE ?)";
    array_push($params, $cari, $cari, $cari);
    $types .= "sss";
}

if(!empty($_GET['status'])){
    $where .= " AND status = ?";
    $params[] = $_GET['status'];
    $types .= "s";
}

if(!empty($_GET['kategori'])){
    $where .= " AND $kolom_kategori_db = ?";
    $params[] = $_GET['kategori'];
    $types .= "s";
}

if(!empty($_GET['tgl'])){
    $where .= " AND DATE(tanggal) = ?";
    $params[] = $_GET['tgl'];
    $types .= "s";
}

if(empty($_GET['tgl']) && !empty($_GET['periode'])){
    if($_GET['periode'] == "mingguan"){
        $where .= " AND tanggal >= DATE_SUB(?, INTERVAL 7 DAY)";
        $params[] = $today;
        $types .= "s";
    } elseif($_GET['periode'] == "bulanan"){
        $where .= " AND MONTH(tanggal) = MONTH(?) AND YEAR(tanggal) = YEAR(?)";
        array_push($params, $today, $today);
        $types .= "ss";
    } elseif($_GET['periode'] == "tahunan"){
        $where .= " AND YEAR(tanggal) = YEAR(?)";
        $params[] = $today;
        $types .= "s";
    }
}

/* ====================== EKSEKUSI QUERY ====================== */
$sql = "SELECT * FROM pengaduan $where ORDER BY tanggal DESC";
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

/* ====================== STATISTIK ====================== */
$stat_sql = "SELECT 
    SUM(CASE WHEN status = 'Menunggu' THEN 1 ELSE 0 END) as mng,
    SUM(CASE WHEN status = 'Diproses' THEN 1 ELSE 0 END) as dpr,
    SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) as sls,
    COUNT(*) as total_data
    FROM pengaduan $where";

$stmt_stat = $conn->prepare($stat_sql);
if (!empty($params)) {
    $stmt_stat->bind_param($types, ...$params);
}
$stmt_stat->execute();
$s_row = $stmt_stat->get_result()->fetch_assoc();

$stat_menunggu = $s_row['mng'] ?? 0;
$stat_diproses = $s_row['dpr'] ?? 0;
$stat_selesai = $s_row['sls'] ?? 0;
$total = $s_row['total_data'] ?? 0;

function hitung_persen($jumlah, $total) {
    return ($total > 0) ? round(($jumlah / $total) * 100) : 0;
}

// Ambil list kategori dari tabel kategori (Sesuai kategori.php)
$list_kategori = $conn->query("SELECT nama_kategori FROM kategori ORDER BY nama_kategori ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Laporan | SIPAS SEKOLAH</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root { 
            --maroon: #800000; 
            --maroon-hover: #a52a2a;
            --bg-light: #fdfafb; 
        }
        body { background: var(--bg-light); font-family: 'Poppins', sans-serif; margin: 0; }
        .navbar-mobile { background: var(--maroon); padding: 15px 20px; display: none; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 1000; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .sidebar { width: 280px; min-height: 100vh; background: var(--maroon); color: white; padding: 25px 15px; position: fixed; left: 0; top: 0; transition: all 0.3s ease; z-index: 1100; }
        .sidebar-logo { text-align: center; margin-bottom: 30px; }
        .sidebar-logo img { width: 65px; border-radius: 50%; border: 3px solid rgba(255,255,255,0.2); padding: 5px; }
        .sidebar-logo span { display: block; margin-top: 15px; font-weight: 700; text-transform: uppercase; }
        .sidebar a { display: flex; align-items: center; color: rgba(255,255,255,0.8); padding: 12px 20px; border-radius: 10px; text-decoration: none; margin-bottom: 8px; transition: 0.3s; }
        .sidebar a i { width: 25px; font-size: 1.1rem; }
        .sidebar a:hover { background: var(--maroon-hover); color: white; padding-left: 25px; }
        .sidebar a.active { background: white; color: var(--maroon); font-weight: 600; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .main-content { margin-left: 280px; padding: 30px; transition: all 0.3s; }
        .box { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); border: 1px solid #eee; margin-bottom: 20px; }
        .table thead { background: var(--maroon); color: white; }
        .table thead th { border: none; padding: 15px; font-size: 0.9rem; }
        .table tbody td { padding: 15px; font-size: 0.85rem; border-bottom: 1px solid #f1f1f1; }
        .btn-maroon { background-color: var(--maroon); color: white; border-radius: 8px; font-size: 0.85rem; padding: 10px 20px; border: none; font-weight: 600; transition: 0.3s; }
        .btn-maroon:hover { background-color: var(--maroon-hover); color: white; transform: translateY(-2px); }
        .stat-card { border: 1px solid #f0f0f0; border-radius: 12px; padding: 15px; background: #fff; height: 100%; transition: 0.3s; }
        .stat-card:hover { border-color: var(--maroon); }
        .progress { height: 7px; border-radius: 10px; }
        .text-maroon { color: var(--maroon); }
        .print-footer { display: none; margin-top: 50px; }
        .signature-box { width: 250px; text-align: center; }

        @media print {
            @page { size: landscape; margin: 1.5cm; }
            .sidebar, .no-print, .navbar-mobile, .overlay, .filter-box { display: none !important; }
            .main-content { margin-left: 0 !important; padding: 0 !important; width: 100% !important; }
            .box { box-shadow: none; border: none; padding: 0; margin: 0; }
            body { background: white; }
            .table thead th { background-color: var(--maroon) !important; color: white !important; -webkit-print-color-adjust: exact; }
            .print-footer { display: flex; justify-content: flex-end; }
        }

        @media (max-width: 991px) {
            .navbar-mobile { display: flex; }
            .sidebar { left: -280px; } 
            .sidebar.show { left: 0; }
            .main-content { margin-left: 0; padding: 20px; }
            .overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1050; }
            .overlay.active { display: block; }
        }
        /* ================= RESPONSIVE MOBILE TAMBAHAN ================= */
@media (max-width: 768px){

    h2{
        font-size:20px;
    }

    .main-content{
        padding:15px !important;
    }

    .box{
        padding:15px !important;
    }

    /* HEADER */
    .main-content .d-flex.justify-content-between{
        flex-direction:column;
        gap:10px;
        align-items:flex-start !important;
    }

    .main-content .btn-maroon{
        width:100%;
    }

    /* FILTER */
    .filter-box .col-lg-3,
    .filter-box .col-lg-2{
        width:100%;
    }

    .filter-box .d-flex{
        flex-direction:column;
        gap:8px;
    }

    .filter-box .btn{
        width:100%;
    }

    /* STAT CARD */
    .stat-card{
        padding:12px;
    }

    .row.g-3 .col-md-4{
        width:100%;
    }

    /* TABLE MOBILE CARD */
    .table{
        font-size:12px;
    }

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
        display:flex;
        justify-content:space-between;
        align-items:flex-start;
        border:none !important;
        padding:5px 0;
        gap:10px;
    }

    .table tbody td:before{
        font-weight:600;
        color:#666;
        min-width:90px;
    }

    .table tbody td:nth-child(1):before{content:"No";}
    .table tbody td:nth-child(2):before{content:"Tanggal";}
    .table tbody td:nth-child(3):before{content:"Pelapor";}
    .table tbody td:nth-child(4):before{content:"Kategori";}
    .table tbody td:nth-child(5):before{content:"Deskripsi";}
    .table tbody td:nth-child(6):before{content:"Status";}

    /* PRINT FOOTER MOBILE */
    .signature-box{
        width:100%;
    }

}
    </style>
</head>
<body>

<div class="overlay" id="overlay"></div>

<div class="navbar-mobile no-print">
    <button class="btn text-white p-0" id="btnHamburger"><i class="fa fa-bars fs-3"></i></button>
    <span class="text-white fw-bold">SIPAS SEKOLAH</span>
    <img src="uploads/sipas.jpeg" width="35" class="rounded-circle border">
</div>

<div class="d-flex">
    <div class="sidebar shadow no-print" id="sidebarMenu">
        <div class="sidebar-logo">
            <img src="uploads/sipas.jpeg" alt="Logo">
            <span>SIPAS SEKOLAH</span>
        </div>
        <a href="dashboard_admin.php"><i class="fa fa-home"></i> Dashboard</a>
        <a href="data_pengaduan.php"><i class="fa fa-file-invoice"></i> Data Pengaduan</a>
        <a href="kategori.php"><i class="fa fa-tags"></i> Kelola Kategori</a>
        <a href="admin_user.php"><i class="fa fa-users-cog"></i> Kelola User</a>
        <a href="laporan.php" class="active"><i class="fa fa-chart-line"></i> Laporan</a>
        <a href="log_aktivitas.php"><i class="fa fa-history"></i> Log Aktivitas</a>
        <hr class="text-white-50 my-4">
        <a href="javascript:void(0)" onclick="confirmLogout()" class="text-warning"><i class="fa fa-sign-out-alt"></i> Logout</a>
    </div>

    <div class="main-content flex-fill">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold text-dark mb-1">Rekap Laporan</h2>
                <p class="text-muted small mb-0">Total Data: <strong><?= $total ?></strong> laporan ditemukan.</p>
            </div>
            <button onclick="window.print()" class="btn btn-maroon shadow-sm no-print">
                <i class="fa fa-print me-1"></i> Cetak Laporan
            </button>
        </div>

        <div class="box no-print filter-box">
            <h6 class="fw-bold mb-3"><i class="fa fa-filter me-2 text-maroon"></i>Filter Laporan</h6>
            <form method="GET" class="row g-3">
                <div class="col-lg-3">
                    <label class="form-label small fw-bold">Cari Keyword</label>
                    <input type="text" name="cari" class="form-control form-control-sm" placeholder="Nama, Lokasi..." value="<?= htmlspecialchars(@$_GET['cari']) ?>">
                </div>
                <div class="col-lg-2">
                    <label class="form-label small fw-bold">Periode</label>
                    <select name="periode" class="form-select form-select-sm">
                        <option value="">Semua Waktu</option>
                        <option value="mingguan" <?= (@$_GET['periode']=="mingguan")?'selected':'' ?>>7 Hari Terakhir</option>
                        <option value="bulanan" <?= (@$_GET['periode']=="bulanan")?'selected':'' ?>>Bulan Ini</option>
                        <option value="tahunan" <?= (@$_GET['periode']=="tahunan")?'selected':'' ?>>Tahun Ini</option>
                    </select>
                </div>
                <div class="col-lg-2">
                    <label class="form-label small fw-bold">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">Semua Status</option>
                        <option value="Menunggu" <?= (@$_GET['status']=="Menunggu")?'selected':'' ?>>Menunggu</option>
                        <option value="Diproses" <?= (@$_GET['status']=="Diproses")?'selected':'' ?>>Diproses</option>
                        <option value="Selesai" <?= (@$_GET['status']=="Selesai")?'selected':'' ?>>Selesai</option>
                    </select>
                </div>
                <div class="col-lg-2">
                    <label class="form-label small fw-bold">Kategori</label>
                    <select name="kategori" class="form-select form-select-sm">
                        <option value="">Semua Kategori</option>
                        <?php while($k=$list_kategori->fetch_assoc()): ?>
                            <option value="<?= $k['nama_kategori'] ?>" <?= (@$_GET['kategori']==$k['nama_kategori'])?'selected':'' ?>><?= $k['nama_kategori'] ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-lg-3 d-flex align-items-end gap-2">
                    <div class="flex-grow-1">
                        <label class="form-label small fw-bold">Tgl Spesifik</label>
                        <input type="date" name="tgl" class="form-control form-control-sm" value="<?= @$_GET['tgl'] ?>">
                    </div>
                    <button type="submit" class="btn btn-sm btn-maroon py-2 px-3">Filter</button>
                    <a href="laporan.php" class="btn btn-sm btn-light border py-2 px-2" title="Reset"><i class="fa fa-sync-alt"></i></a>
                </div>
            </form>
        </div>

        <div class="box">
            <div class="row g-3 mb-4 no-print">
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="small fw-bold text-warning">Menunggu (<?= $stat_menunggu ?>)</span>
                            <span class="small fw-bold"><?= hitung_persen($stat_menunggu, $total) ?>%</span>
                        </div>
                        <div class="progress"><div class="progress-bar bg-warning" style="width: <?= hitung_persen($stat_menunggu, $total) ?>%"></div></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="small fw-bold text-primary">Diproses (<?= $stat_diproses ?>)</span>
                            <span class="small fw-bold"><?= hitung_persen($stat_diproses, $total) ?>%</span>
                        </div>
                        <div class="progress"><div class="progress-bar bg-primary" style="width: <?= hitung_persen($stat_diproses, $total) ?>%"></div></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="small fw-bold text-success">Selesai (<?= $stat_selesai ?>)</span>
                            <span class="small fw-bold"><?= hitung_persen($stat_selesai, $total) ?>%</span>
                        </div>
                        <div class="progress"><div class="progress-bar bg-success" style="width: <?= hitung_persen($stat_selesai, $total) ?>%"></div></div>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th class="text-center">NO</th>
                            <th>TANGGAL</th>
                            <th>PELAPOR</th>
                            <th>KATEGORI & LOKASI</th>
                            <th>DESKRIPSI</th>
                            <th class="text-center">STATUS</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($result->num_rows > 0): $no=1; while($row=$result->fetch_assoc()): ?>
                        <tr>
                            <td class="text-center fw-bold text-maroon"><?= $no++ ?></td>
                            <td><?= date('d/m/Y', strtotime($row['tanggal'])) ?></td>
                            <td class="fw-bold text-dark"><?= htmlspecialchars($row['nama'] ?? 'User') ?></td>
                            <td>
                                <span class="text-maroon fw-bold small">#<?= htmlspecialchars($row[$kolom_kategori_db]) ?></span>
                                <div class="text-muted" style="font-size: 11px;"><i class="fa fa-map-marker-alt"></i> <?= htmlspecialchars($row['lokasi']) ?></div>
                            </td>
                            <td class="text-muted"><?= mb_strimwidth(htmlspecialchars($row['deskripsi']), 0, 50, "...") ?></td>
                            <td class="text-center">
                                <?php 
                                if($row['status']=="Menunggu") echo '<span class="badge bg-warning text-dark px-3 rounded-pill">Menunggu</span>';
                                elseif($row['status']=="Diproses") echo '<span class="badge bg-primary px-3 rounded-pill">Diproses</span>';
                                else echo '<span class="badge bg-success px-3 rounded-pill">Selesai</span>';
                                ?>
                            </td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">Data tidak ditemukan.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="print-footer">
                <div class="signature-box">
                    <p class="mb-0">Dicetak pada: <?= date('d F Y') ?></p>
                    <p class="fw-bold mb-5">Admin Sarpras Sekolah,</p>
                    <br><br>
                    <p class="fw-bold text-decoration-underline">( ____________________ )</p>
                    <p class="small text-muted">NIP. ............................</p>
                </div>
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

    function confirmLogout() {
        Swal.fire({
            title: 'Logout?',
            text: "Sesi Anda akan berakhir.",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#800000',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Logout',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) window.location.href = "logout_admin.php";
        });
    }

    window.onbeforeprint = function() {
        fetch('laporan.php?cetak=1');
    };
</script>
</body>
</html>