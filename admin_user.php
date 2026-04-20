<?php
session_start();
require_once 'koneksi.php';

// ================== PROTEKSI ==================
if (!isset($_SESSION['admin'])) {
    header("Location: login_admin.php");
    exit;
}

// ================== INISIALISASI ==================
$success    = '';
$error      = '';
$keyword    = $_GET['keyword'] ?? '';
$tgl_pilih  = $_GET['tgl_pilih'] ?? '';
$edit_user  = null;
$admin_nama = $_SESSION['admin']['nama'] ?? ($_SESSION['admin']['username'] ?? 'Admin');
$ip_address = $_SERVER['REMOTE_ADDR'];

/* ================= IMPORT CSV (DENGAN PENYIMPANAN PASSWORD ASLI) ================= */
if (isset($_POST['import_file'])) {
    if (isset($_FILES['file_excel']) && $_FILES['file_excel']['error'] == 0) {
        $file = $_FILES['file_excel']['tmp_name'];
        $ext  = pathinfo($_FILES['file_excel']['name'], PATHINFO_EXTENSION);

        if (strtolower($ext) != 'csv') {
            $error = "File harus format CSV!";
        } else {
            $handle = fopen($file, "r");
            $bom = fread($handle, 3);
            if ($bom != "\xEF\xBB\xBF") rewind($handle);

            $line = fgets($handle);
            $delimiter = (strpos($line, ';') !== false) ? ';' : ',';
            rewind($handle);
            fgetcsv($handle, 1000, $delimiter); 

            $count = 0;
            while (($data = fgetcsv($handle, 1000, $delimiter)) !== FALSE) {
                if (empty($data[0]) || empty($data[1])) continue;

                $nisn     = $conn->real_escape_string(trim($data[0]));
                $nama     = $conn->real_escape_string(trim($data[1]));
                $kelas    = $conn->real_escape_string(trim($data[2] ?? '-'));
                $jurusan  = $conn->real_escape_string(trim($data[3] ?? '-'));
                
                $pass_raw = (!empty(trim($data[4]))) ? trim($data[4]) : $nisn;
                $password_hashed = password_hash($pass_raw, PASSWORD_DEFAULT);

                $cek = $conn->query("SELECT id FROM user WHERE nisn='$nisn'");
                if ($cek->num_rows == 0) {
                    $sql = "INSERT INTO user (nisn, nama, kelas, jurusan, password, password_awal) 
                            VALUES ('$nisn', '$nama', '$kelas', '$jurusan', '$password_hashed', '$pass_raw')";
                    if ($conn->query($sql)) $count++;
                }
            }
            fclose($handle);

            if ($count > 0) {
                $conn->query("INSERT INTO log_aktivitas (aksi, detail, ip_address) 
                VALUES ('Import User', 'Admin ($admin_nama) import $count user', '$ip_address')");
                header("Location: admin_user.php?success=import");
                exit;
            } else { $error = "Gagal import: Data mungkin sudah ada."; }
        }
    }
}

/* ================= PROSES UPDATE ================= */
if (isset($_POST['update_user_data'])) {
    $id      = (int)$_POST['id'];
    $nisn    = $conn->real_escape_string(trim($_POST['nisn']));
    $nama    = $conn->real_escape_string(trim($_POST['nama']));
    $kelas   = $conn->real_escape_string(trim($_POST['kelas']));
    $jurusan = $conn->real_escape_string(trim($_POST['jurusan']));

    if (!empty($nisn) && !empty($nama)) {
        if ($conn->query("UPDATE user SET nisn='$nisn', nama='$nama', kelas='$kelas', jurusan='$jurusan' WHERE id='$id'")) {
            $conn->query("INSERT INTO log_aktivitas (aksi, detail, ip_address) 
            VALUES ('Edit User', 'Admin ($admin_nama) mengubah data: $nama', '$ip_address')");
            header("Location: admin_user.php?success=edit");
            exit;
        }
    } else {
        $error = "NISN dan Nama tidak boleh kosong!";
    }
}

/* ================= RESET PASSWORD (KE DATA AWAL CSV) ================= */
if (isset($_GET['reset'])) {
    $id = (int)$_GET['reset'];
    $user_q = $conn->query("SELECT password_awal, nama FROM user WHERE id='$id'")->fetch_assoc();
    if ($user_q) {
        $nama_u = $user_q['nama'];
        $pass_tujuan = (!empty($user_q['password_awal'])) ? $user_q['password_awal'] : $conn->query("SELECT nisn FROM user WHERE id='$id'")->fetch_assoc()['nisn'];
        
        $pass_hash = password_hash($pass_tujuan, PASSWORD_DEFAULT);
        if ($conn->query("UPDATE user SET password='$pass_hash' WHERE id='$id'")) {
            $conn->query("INSERT INTO log_aktivitas (aksi, detail, ip_address) 
            VALUES ('Reset Password', 'Admin ($admin_nama) reset password: $nama_u ke password awal CSV', '$ip_address')");
            header("Location: admin_user.php?success=reset"); exit;
        }
    }
}

/* ================= HAPUS USER ================= */
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $user_q = $conn->query("SELECT nama FROM user WHERE id='$id'")->fetch_assoc();
    if ($user_q) {
        $nama_u = $user_q['nama'];
        if ($conn->query("DELETE FROM user WHERE id='$id'")) {
            $conn->query("INSERT INTO log_aktivitas (aksi, detail, ip_address) 
            VALUES ('Hapus User', 'Admin ($admin_nama) menghapus user: $nama_u', '$ip_address')");
            header("Location: admin_user.php?success=hapus"); exit;
        }
    }
}

/* ================= AMBIL DATA EDIT ================= */
if (isset($_GET['edit_id'])) {
    $edit_id = (int) $_GET['edit_id'];
    $res = $conn->query("SELECT * FROM user WHERE id='$edit_id'");
    if ($res && $res->num_rows > 0) { $edit_user = $res->fetch_assoc(); }
}

/* ================= LOGIKA FILTER & QUERY DATA ================= */
$where_clauses = [];
if (!empty($keyword)) {
    $k = $conn->real_escape_string($keyword);
    $where_clauses[] = "(nama LIKE '%$k%' OR nisn LIKE '%$k%')";
}
if (!empty($tgl_pilih)) {
    $t = $conn->real_escape_string($tgl_pilih);
    $where_clauses[] = "DATE(created_at) = '$t'";
}

$where_sql = count($where_clauses) > 0 ? "WHERE " . implode(" AND ", $where_clauses) : "";
$users = $conn->query("SELECT * FROM user $where_sql ORDER BY id DESC");
$total_users = $users->num_rows;

/* ================= NOTIFIKASI ================= */
if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'import': $success = "Data berhasil diimport!"; break;
        case 'reset':  $success = "Password direset ke password awal!"; break;
        case 'hapus':  $success = "User berhasil dihapus!"; break;
        case 'edit':   $success = "Data berhasil diupdate!"; break;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola User | SIPAS SEKOLAH</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { --maroon: #800000; --maroon-hover: #a52a2a; --bg-light: #fdfafb; }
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
        
        .main-content { margin-left: 280px; padding: 30px; transition: 0.3s; }
        .box { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); border: 1px solid #eee; margin-bottom: 20px; }
        .box-total { background: var(--maroon); color: white; border-radius: 12px; padding: 15px 20px; box-shadow: 0 4px 15px rgba(128,0,0,0.2); }
        
        .table thead { background: var(--maroon); color: white; }
        .table thead th { border: none; padding: 15px; font-weight: 600; }
        .btn-maroon { background-color: var(--maroon); color: white; border-radius: 8px; font-size: 0.85rem; padding: 10px 20px; border: none; transition: 0.3s; }

        @media (max-width: 991px) {
            .navbar-mobile { display: flex; }
            .sidebar { left: -280px; }
            .sidebar.show { left: 0; }
            .main-content { margin-left: 0; padding: 20px; }
            .overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1050; }
            .overlay.active { display: block; }
        }

        @media (max-width: 768px) {
            .table thead { display: none; }
            .table tbody tr { display: block; background: white; border-radius: 12px; padding: 12px; margin-bottom: 12px; border: 1px solid #eee; }
            .table tbody td { display: flex; justify-content: space-between; align-items: center; border: none !important; padding: 8px 0; }
            .table tbody td::before { content: attr(data-label); font-weight: 600; color: #666; font-size: 11px; }
        }
    </style>
</head>
<body>

<div class="overlay" id="overlay"></div>

<div class="navbar-mobile">
    <button class="btn text-white p-0" id="btnHamburger"><i class="fa fa-bars fs-3"></i></button>
    <span class="text-white fw-bold">SIPAS SEKOLAH</span>
    <img src="uploads/sipas.jpeg" width="35" class="rounded-circle border" onerror="this.src='https://via.placeholder.com/35'">
</div>

<div class="d-flex">
    <div class="sidebar shadow" id="sidebarMenu">
        <div class="sidebar-logo">
            <img src="uploads/sipas.jpeg" alt="Logo" onerror="this.src='https://via.placeholder.com/65'">
            <span>SIPAS SEKOLAH</span>
        </div>
        <a href="dashboard_admin.php"><i class="fa fa-home"></i> Dashboard</a>
        <a href="data_pengaduan.php"><i class="fa fa-file-invoice"></i> Data Pengaduan</a>
        <a href="kategori.php"><i class="fa fa-tags"></i> Kelola Kategori</a>
        <a href="admin_user.php" class="active"><i class="fa fa-users-cog"></i> Kelola User</a>
        <a href="laporan.php"><i class="fa fa-chart-line"></i> Laporan</a>
        <a href="log_aktivitas.php"><i class="fa fa-history"></i> Log Aktivitas</a>
        <hr class="text-white-50 my-4">
        <a href="logout_admin.php" class="text-warning"><i class="fa fa-sign-out-alt"></i> Logout</a>
    </div>

    <div class="main-content flex-fill">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold text-dark mb-1">Kelola Data User</h2>
                <p class="text-muted small">Manajemen data siswa dan akun akses sistem.</p>
            </div>
            <div class="box-total text-center">
                <small class="fw-bold d-block" style="font-size: 10px; letter-spacing: 1px;">TOTAL USER</small>
                <h4 class="fw-bold mb-0"><?= $total_users ?></h4>
            </div>
        </div>

        <?php if($success): ?>
            <div class="alert alert-success border-0 shadow-sm py-3 mb-4"><i class="fa fa-check-circle me-2"></i> <?= $success ?></div>
        <?php endif; ?>

        <?php if($edit_user): ?>
        <div class="box" style="border-left: 5px solid var(--maroon);">
            <h5 class="fw-bold mb-3"><i class="fa fa-edit text-maroon me-2"></i>Edit Data: <?= htmlspecialchars($edit_user['nama']) ?></h5>
            <form id="formUpdate" method="POST" class="row g-3">
                <input type="hidden" name="id" value="<?= $edit_user['id'] ?>">
                <div class="col-md-3">
                    <label class="small fw-bold text-muted">NISN</label>
                    <input type="text" name="nisn" class="form-control form-control-sm" value="<?= htmlspecialchars($edit_user['nisn']) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="small fw-bold text-muted">Nama Lengkap</label>
                    <input type="text" name="nama" class="form-control form-control-sm" value="<?= htmlspecialchars($edit_user['nama']) ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="small fw-bold text-muted">Kelas</label>
                    <input type="text" name="kelas" class="form-control form-control-sm" value="<?= htmlspecialchars($edit_user['kelas']) ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="small fw-bold text-muted">Jurusan</label>
                    <input type="text" name="jurusan" class="form-control form-control-sm" value="<?= htmlspecialchars($edit_user['jurusan']) ?>" required>
                </div>
                <div class="col-md-2 d-flex align-items-end gap-2">
                    <button type="button" onclick="valUpdate()" class="btn btn-maroon btn-sm w-100">Update</button>
                    <input type="hidden" name="update_user_data" value="1">
                    <a href="admin_user.php" class="btn btn-sm btn-light border">Batal</a>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <div class="box py-3 px-4 text-center">
            <button class="btn btn-sm btn-outline-secondary w-100 border-0" type="button" data-bs-toggle="collapse" data-bs-target="#collapseImport">
                <i class="fa fa-file-import me-2"></i> <b>Import Data Siswa via CSV</b>
            </button>
            <div class="collapse mt-3" id="collapseImport">
                <form method="POST" enctype="multipart/form-data" class="bg-light p-4 border rounded">
                    <input type="file" name="file_excel" class="form-control form-control-sm mx-auto mb-3" style="max-width: 350px;" accept=".csv" required>
                    <button type="submit" name="import_file" class="btn btn-maroon btn-sm px-4 shadow-sm">Mulai Import</button>
                </form>
            </div>
        </div>

        <div class="box">
            <form method="GET" action="admin_user.php" class="row g-2">
                <div class="col-md-6 col-12">
                    <label class="small fw-bold text-muted">CARI DATA</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0"><i class="fa fa-search text-muted"></i></span>
                        <input type="text" name="keyword" class="form-control border-start-0 ps-0" placeholder="Ketik Nama atau NISN..." value="<?= htmlspecialchars($keyword) ?>">
                    </div>
                </div>
                <div class="col-md-4 col-12">
                    <label class="small fw-bold text-muted">FILTER TANGGAL</label>
                    <input type="date" name="tgl_pilih" class="form-control form-control-sm" value="<?= $tgl_pilih ?>">
                </div>
                <div class="col-md-2 col-12 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-maroon btn-sm w-100">Filter</button>
                    <?php if($keyword != '' || $tgl_pilih != ''): ?>
                        <a href="admin_user.php" class="btn btn-light btn-sm border" title="Reset Filter"><i class="fa fa-sync"></i></a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="box">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th class="text-center">NISN</th>
                            <th>Nama</th>
                            <th>Kelas</th>
                            <th>Keamanan</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($users && $users->num_rows > 0): while($u = $users->fetch_assoc()): ?>
                        <tr>
                            <td data-label="NISN" class="text-md-center fw-bold text-maroon"><?= htmlspecialchars($u['nisn']) ?></td>
                            <td data-label="NAMA">
                                <div class="fw-bold"><?= htmlspecialchars($u['nama']) ?></div>
                            </td>
                            <td data-label="KELAS"><?= htmlspecialchars($u['kelas']) ?> - <?= htmlspecialchars($u['jurusan']) ?></td>
                            <td data-label="KEAMANAN"><span class="badge bg-success-subtle text-success border" style="font-size: 10px;">Bcrypt</span></td>
                            <td data-label="AKSI" class="text-md-center">
                                <div class="btn-group">
                                    <a href="?edit_id=<?= $u['id'] ?>" class="btn btn-sm btn-outline-dark" title="Edit"><i class="fa fa-edit"></i></a>
                                    <button onclick="valReset(<?= $u['id'] ?>, '<?= addslashes($u['nama']) ?>')" class="btn btn-sm btn-warning" title="Reset ke Password CSV"><i class="fa fa-undo"></i></button>
                                    <button onclick="valHapus(<?= $u['id'] ?>, '<?= addslashes($u['nama']) ?>')" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="fa fa-trash"></i></button>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr><td colspan="5" class="text-center py-5">Tidak ditemukan data user.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Logika Hamburger Menu
    const btn = document.getElementById('btnHamburger');
    const menu = document.getElementById('sidebarMenu');
    const overlay = document.getElementById('overlay');
    btn.onclick = () => { menu.classList.toggle('show'); overlay.classList.toggle('active'); };
    overlay.onclick = () => { menu.classList.remove('show'); overlay.classList.remove('active'); };

    // SweetAlert Validasi
    function valUpdate() {
        Swal.fire({
            title: 'Simpan Perubahan?',
            text: "Data akan diperbarui secara permanen.",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#800000',
            confirmButtonText: 'Ya, Update!'
        }).then((result) => { if (result.isConfirmed) { document.getElementById('formUpdate').submit(); } });
    }

    function valReset(id, nama) {
        Swal.fire({
            title: 'Reset Password?',
            text: "Password " + nama + " akan dikembalikan ke data awal CSV.",
            icon: 'info',
            showCancelButton: true,
            confirmButtonColor: '#ffc107',
            confirmButtonText: 'Ya, Reset!'
        }).then((result) => { if (result.isConfirmed) { window.location.href = "?reset=" + id; } });
    }

    function valHapus(id, nama) {
        Swal.fire({
            title: 'Hapus User?',
            text: "User " + nama + " akan dihapus selamanya!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#800000',
            confirmButtonText: 'Ya, Hapus!'
        }).then((result) => { if (result.isConfirmed) { window.location.href = "?hapus=" + id; } });
    }
</script>
</body>
</html>