<?php
session_start();
include 'koneksi.php';

if(!isset($_SESSION['admin'])){
    header("Location: login_admin.php");
    exit;
}

// Statistik Pengaduan (Original)
$total = $conn->query("SELECT COUNT(*) as total FROM pengaduan")->fetch_assoc()['total'] ?? 0;
$menunggu = $conn->query("SELECT COUNT(*) as total FROM pengaduan WHERE status='Menunggu'")->fetch_assoc()['total'] ?? 0;
$diproses = $conn->query("SELECT COUNT(*) as total FROM pengaduan WHERE status='Diproses'")->fetch_assoc()['total'] ?? 0;
$selesai = $conn->query("SELECT COUNT(*) as total FROM pengaduan WHERE status='Selesai'")->fetch_assoc()['total'] ?? 0;

$terbaru = $conn->query("SELECT * FROM pengaduan ORDER BY id DESC LIMIT 5");

// ================== LOGIKA TAMBAHAN ==================
function getTotal($conn, $table){
    $cek = $conn->query("SHOW TABLES LIKE '$table'");
    if($cek && $cek->num_rows > 0){
        $q = $conn->query("SELECT COUNT(*) as total FROM $table");
        return $q ? ($q->fetch_assoc()['total'] ?? 0) : 0;
    }
    return 0;
}

$total_user = getTotal($conn, 'user');
$total_kategori = getTotal($conn, 'kategori');
$total_log = getTotal($conn, 'log_aktivitas');

// kategori terbaru
$kategori_terbaru = false;
$cekKategori = $conn->query("SHOW TABLES LIKE 'kategori'");
if($cekKategori && $cekKategori->num_rows > 0){
    $kategori_terbaru = $conn->query("SELECT * FROM kategori ORDER BY id DESC LIMIT 5");
}

// user login terbaru
$user_login = false;
$cekLog = $conn->query("SHOW TABLES LIKE 'log_aktivitas'");
if($cekLog && $cekLog->num_rows > 0){
    $user_login = $conn->query("SELECT * FROM log_aktivitas WHERE aksi LIKE '%Login%' ORDER BY waktu DESC LIMIT 5");
}

// Grafik Bulanan
$bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
$jumlah_menunggu = $jumlah_diproses = $jumlah_selesai = [];
for($i=1;$i<=12;$i++){
    $jumlah_menunggu[] = $conn->query("SELECT COUNT(*) as total FROM pengaduan WHERE MONTH(tanggal)=$i AND status='Menunggu'")->fetch_assoc()['total'] ?? 0;
    $jumlah_diproses[] = $conn->query("SELECT COUNT(*) as total FROM pengaduan WHERE MONTH(tanggal)=$i AND status='Diproses'")->fetch_assoc()['total'] ?? 0;
    $jumlah_selesai[] = $conn->query("SELECT COUNT(*) as total FROM pengaduan WHERE MONTH(tanggal)=$i AND status='Selesai'")->fetch_assoc()['total'] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard | SIPAS SEKOLAH</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root { 
            --maroon: #800000; 
            --maroon-hover: #a52a2a;
            --bg-light: #fdfafb; 
        }

        body { background: var(--bg-light); font-family: 'Poppins', sans-serif; margin: 0; overflow-x: hidden; }

        /* Navbar Mobile Optimized */
        .navbar-mobile {
            background: var(--maroon);
            padding: 12px 15px;
            display: none; 
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        /* Sidebar - Tetap Sesuai Ukuran Anda */
        .sidebar { 
            width: 280px; 
            min-height: 100vh; 
            background: var(--maroon); 
            color: white; 
            padding: 25px 15px; 
            position: fixed;
            left: 0;
            top: 0;
            transition: all 0.3s ease;
            z-index: 1100;
        }

        .sidebar-logo { text-align: center; margin-bottom: 30px; }
        .sidebar-logo img { width: 65px; border-radius: 50%; border: 3px solid rgba(255,255,255,0.2); padding: 5px; }
        .sidebar-logo span { display: block; margin-top: 15px; font-weight: 700; text-transform: uppercase; }

        .sidebar a { 
            display: flex; align-items: center; color: rgba(255,255,255,0.8); 
            padding: 12px 20px; border-radius: 10px; text-decoration: none; margin-bottom: 8px; transition: 0.3s; 
        }
        .sidebar a i { width: 25px; font-size: 1.1rem; }
        .sidebar a:hover { background: var(--maroon-hover); color: white; padding-left: 25px; }
        .sidebar a.active { background: white; color: var(--maroon); font-weight: 600; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }

        .main-content { margin-left: 280px; padding: 30px; transition: all 0.3s; }

        /* Card Stats Responsive Fix */
        .card-stat {
            border-radius: 15px; color: white; padding: 20px; position: relative;
            overflow: hidden; border: none; transition: transform 0.3s ease; height: 100%;
            min-height: 110px;
        }
        .card-stat i { position: absolute; right: -5px; bottom: -5px; font-size: 2.8rem; opacity: 0.2; }
        .card-stat h3 { font-size: 1.8rem; position: relative; z-index: 2; }

        .bg-maroon-dark { background: #4a0000; }
        .bg-maroon-main { background: var(--maroon); }
        .bg-maroon-light { background: #a52a2a; }
        .bg-maroon-soft { background: #c04040; }
        .bg-custom-blue { background: #2c3e50; }
        .bg-custom-teal { background: #16a085; }
        .bg-custom-gray { background: #7f8c8d; }

        .box { background: white; border-radius: 15px; padding: 20px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); border: 1px solid #eee; margin-bottom: 20px; }

        .overlay {
            display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.5); z-index: 1050;
        }

        /* Responsive Breakpoints */
        @media (max-width: 991px) {
            .navbar-mobile { display: flex; }
            .sidebar { left: -280px; } 
            .sidebar.show { left: 0; }
            .main-content { margin-left: 0; padding: 20px; padding-top: 25px; }
            .overlay.active { display: block; }
        }

        @media (max-width: 768px) {
            .card-stat { padding: 15px; }
            .card-stat h3 { font-size: 1.5rem; }
            .card-stat i { font-size: 2.2rem; }
        }

        @media (max-width: 576px) {
            .main-content { padding: 15px; }
            .row.g-2 { --bs-gutter-x: 0.5rem; --bs-gutter-y: 0.5rem; }
            .box { padding: 15px; }
            h2 { font-size: 1.4rem; }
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
    <img src="uploads/sipas.jpeg" width="35" height="35" class="rounded-circle border">
</div>

<div class="d-flex">
    <div class="sidebar shadow" id="sidebarMenu">
        <div class="sidebar-logo">
            <img src="uploads/sipas.jpeg" alt="Logo">
            <span>SIPAS SEKOLAH</span>
        </div>
        <a href="dashboard_admin.php" class="active"><i class="fa fa-home"></i> Dashboard</a>
        <a href="data_pengaduan.php"><i class="fa fa-file-invoice"></i> Data Pengaduan</a>
        <a href="kategori.php"><i class="fa fa-tags"></i> Kelola Kategori</a>
        <a href="admin_user.php"><i class="fa fa-users-cog"></i> Kelola User</a>
        <a href="laporan.php"><i class="fa fa-chart-line"></i> Laporan</a>
        <a href="log_aktivitas.php"><i class="fa fa-history"></i> Log Aktivitas</a>
        <a href="logout_admin.php" class="text-warning"><i class="fa fa-sign-out-alt"></i> Logout</a>
    </div>

    <div class="main-content flex-fill">
        <h2 class="fw-bold text-dark mb-1">Dashboard Admin</h2>
        <p class="text-muted mb-4 small">Pantau statistik pengaduan sekolah hari ini.</p>

        <div class="row g-2 g-md-3 mb-3">
            <div class="col-6 col-lg-3">
                <div class="card-stat bg-maroon-dark shadow-sm">
                    <small class="opacity-75 d-block text-truncate">Total Laporan</small>
                    <h3 class="m-0 fw-bold"><?= $total ?></h3>
                    <i class="fa fa-folder-open"></i>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card-stat bg-maroon-main shadow-sm">
                    <small class="opacity-75 d-block text-truncate">Menunggu</small>
                    <h3 class="m-0 fw-bold"><?= $menunggu ?></h3>
                    <i class="fa fa-clock"></i>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card-stat bg-maroon-light shadow-sm">
                    <small class="opacity-75 d-block text-truncate">Proses</small>
                    <h3 class="m-0 fw-bold"><?= $diproses ?></h3>
                    <i class="fa fa-gears"></i>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card-stat bg-maroon-soft shadow-sm">
                    <small class="opacity-75 d-block text-truncate">Selesai</small>
                    <h3 class="m-0 fw-bold"><?= $selesai ?></h3>
                    <i class="fa fa-check-double"></i>
                </div>
            </div>
        </div>

        <div class="row g-2 g-md-3 mb-4">
            <div class="col-12 col-md-4">
                <div class="card-stat bg-custom-blue shadow-sm">
                    <small class="opacity-75">Total User Terdaftar</small>
                    <h3 class="m-0 fw-bold"><?= $total_user ?></h3>
                    <i class="fa fa-users"></i>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="card-stat bg-custom-teal shadow-sm">
                    <small class="opacity-75">Kategori Masalah</small>
                    <h3 class="m-0 fw-bold"><?= $total_kategori ?></h3>
                    <i class="fa fa-tags"></i>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="card-stat bg-custom-gray shadow-sm">
                    <small class="opacity-75">Log Aktivitas</small>
                    <h3 class="m-0 fw-bold"><?= $total_log ?></h3>
                    <i class="fa fa-history"></i>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-7">
                <div class="box shadow-sm">
                    <h5 class="fw-bold mb-3">Aktivitas Terkini</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle" style="font-size: 0.85rem; min-width: 300px;">
                            <tbody>
                                <?php while($row = $terbaru->fetch_assoc()): ?>
                                <tr>
                                    <td class="py-3">
                                        <div class="fw-bold text-truncate" style="max-width: 150px;"><?= htmlspecialchars($row['nama']) ?></div>
                                        <div class="text-muted" style="font-size: 10px;"><?= htmlspecialchars($row['lokasi']) ?></div>
                                    </td>
                                    <td class="text-end">
                                        <span class="badge bg-maroon-main rounded-pill px-2 py-1" style="font-size: 10px;"><?= $row['status'] ?></span>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>

                    <h5 class="fw-bold mt-4 mb-3">Kategori Terbaru</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle" style="font-size: 0.85rem;">
                            <tbody>
                                <?php if($kategori_terbaru): while($k = $kategori_terbaru->fetch_assoc()): ?>
                                <tr>
                                    <td class="py-2">
                                        <div class="fw-bold"><i class="fa fa-tag me-2 text-muted"></i><?= htmlspecialchars($k['nama_kategori']) ?></div>
                                    </td>
                                </tr>
                                <?php endwhile; else: ?>
                                <tr><td class="text-center text-muted">Data kategori tidak ditemukan</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="box shadow-sm">
                    <h5 class="fw-bold mb-4 text-center">Statistik Bulanan</h5>
                    <div style="position: relative; height: 200px; width: 100%;">
                        <canvas id="myChart"></canvas>
                    </div>
                </div>

                <div class="box shadow-sm">
                    <h5 class="fw-bold mb-3">User Login Terbaru</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle" style="font-size: 0.8rem;">
                            <tbody>
                                <?php if($user_login): while($u = $user_login->fetch_assoc()): 
                                    $detail = $u['detail'] ?? ($u['keterangan'] ?? ''); 
                                    preg_match('/\((.*?)\)/', $detail, $match);
                                    $nama_display = isset($match[1]) ? $match[1] : str_replace(['Admin ', ' masuk ke sistem', ' login ke sistem'], '', $detail);
                                    $tanggal = date('d M Y', strtotime($u['waktu']));
                                    $jam = date('H:i', strtotime($u['waktu']));
                                ?>
                                <tr>
                                    <td class="py-2">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div class="text-truncate" style="max-width: 120px;">
                                                <div class="fw-bold text-dark text-truncate"><i class="fa fa-user-circle me-1 text-maroon"></i><?= htmlspecialchars($nama_display) ?></div>
                                                <div class="text-muted small"><?= $tanggal ?></div>
                                            </div>
                                            <div class="text-end"><span class="badge bg-light text-dark border fw-normal"><?= $jam ?> WIB</span></div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; else: ?>
                                <tr><td class="text-center text-muted">Belum ada data login</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    const btn = document.getElementById('btnHamburger');
    const menu = document.getElementById('sidebarMenu');
    const overlay = document.getElementById('overlay');

    btn.onclick = () => { menu.classList.toggle('show'); overlay.classList.toggle('active'); };
    overlay.onclick = () => { menu.classList.remove('show'); overlay.classList.remove('active'); };

    const ctx = document.getElementById('myChart');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($bulan) ?>,
            datasets: [
                { label: 'Menunggu', data: <?= json_encode($jumlah_menunggu) ?>, backgroundColor: '#800000' },
                { label: 'Proses', data: <?= json_encode($jumlah_diproses) ?>, backgroundColor: '#a52a2a' },
                { label: 'Selesai', data: <?= json_encode($jumlah_selesai) ?>, backgroundColor: '#c04040' }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { 
                y: { beginAtZero: true, ticks: { font: { size: 10 } } }, 
                x: { grid: { display: false }, ticks: { font: { size: 10 } } } 
            }
        }
    });
</script>
</body>
</html>