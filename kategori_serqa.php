<?php
session_start();
include 'koneksi.php';

// Proteksi Admin
if(!isset($_SESSION['admin'])){
    header("Location: login_admin.php");
    exit;
}

// Fungsi bantu log
if (!function_exists('tambah_log')) {
    function tambah_log($conn, $aksi, $keterangan, $id_admin = null, $id_pengaduan = null, $id_tanggapan = null, $id_user = null, $id_kategori = null) {
        $admin_nama = $_SESSION['admin']['nama'] ?? ($_SESSION['admin']['username'] ?? 'Admin');
        $ip_address = $_SERVER['REMOTE_ADDR'];
        
        // Gunakan prepared statement untuk keamanan
        $stmt = $conn->prepare("INSERT INTO log_aktivitas (aksi, detail, ip_address, id_admin, id_pengaduan, id_tanggapan, id_user, id_kategori) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $detail = "Admin ($admin_nama) $keterangan";
        
        $stmt->bind_param("sssiiiii", $aksi, $detail, $ip_address, $id_admin, $id_pengaduan, $id_tanggapan, $id_user, $id_kategori);
        $stmt->execute();
    }
}

// ================== PROSES TAMBAH ==================
if(isset($_POST['tambah'])){
    $nama = trim($_POST['nama_kategori']);
    $id_admin = $_SESSION['admin']['id_admin'] ?? null;
    
    if(!empty($nama)){
        $cek = $conn->prepare("SELECT id FROM kategori WHERE nama_kategori = ?");
        $cek->bind_param("s", $nama);
        $cek->execute();
        $result_cek = $cek->get_result();

        if($result_cek->num_rows > 0) {
            header("Location: kategori.php?status=error_duplicate");
            exit;
        }

        $stmt = $conn->prepare("INSERT INTO kategori (nama_kategori) VALUES (?)");
        $stmt->bind_param("s", $nama);
        if($stmt->execute()) {
            $new_id = $conn->insert_id;
            tambah_log($conn, "Tambah Kategori", "menambahkan kategori baru: $nama", $id_admin, null, null, null, $new_id);
            
            if(isset($_POST['simpan_berikutnya']) && $_POST['simpan_berikutnya'] == "1"){
                header("Location: kategori.php?status=success_tambah&next=true");
            } else {
                header("Location: kategori.php?status=success_tambah");
            }
            exit;
        }
    }
}

// ================== PROSES EDIT ===================
if(isset($_POST['edit'])){
    $id = intval($_POST['id_kategori']);
    $nama_baru = trim($_POST['nama_kategori']);
    $id_admin = $_SESSION['admin']['id_admin'] ?? null;
    
    $cek_lama = $conn->prepare("SELECT nama_kategori FROM kategori WHERE id=?");
    $cek_lama->bind_param("i", $id);
    $cek_lama->execute();
    $lama = $cek_lama->get_result()->fetch_assoc();

    if($lama && $nama_baru !== $lama['nama_kategori'] && !empty($nama_baru)){
        $nama_lama = $lama['nama_kategori'];
        $cek_dup = $conn->prepare("SELECT id FROM kategori WHERE nama_kategori = ? AND id != ?");
        $cek_dup->bind_param("si", $nama_baru, $id);
        $cek_dup->execute();
        if($cek_dup->get_result()->num_rows > 0) {
            header("Location: kategori.php?status=error_duplicate");
            exit;
        }

        $stmt = $conn->prepare("UPDATE kategori SET nama_kategori=? WHERE id=?");
        $stmt->bind_param("si", $nama_baru, $id);
        if($stmt->execute()){
            tambah_log($conn, "Edit Kategori", "mengubah kategori '$nama_lama' menjadi '$nama_baru'", $id_admin, null, null, null, $id);
            header("Location: kategori.php?status=success_edit");
            exit;
        }
    } else {
        header("Location: kategori.php");
        exit;
    }
}

// ================== PROSES HAPUS (LOG FIXED) ==================
if(isset($_GET['hapus'])){
    $id = intval($_GET['hapus']);
    $id_admin = $_SESSION['admin']['id_admin'] ?? null;

    // AMBIL DATA DULU SEBELUM DIHAPUS
    $cek = $conn->prepare("SELECT nama_kategori FROM kategori WHERE id=?");
    $cek->bind_param("i", $id);
    $cek->execute();
    $res = $cek->get_result();
    
    if($res->num_rows > 0) {
        $d = $res->fetch_assoc();
        $nama_kat = $d['nama_kategori'];

        /* CATAT LOG DULU SEBELUM DELETE. 
           Jika tabel log_aktivitas punya FK ke tabel kategori, 
           maka log harus dicatat sebelum baris kategori dihapus.
        */
        tambah_log($conn, "Hapus Kategori", "menghapus kategori: $nama_kat", $id_admin, null, null, null, $id);

        // BARU JALANKAN DELETE
        $stmt = $conn->prepare("DELETE FROM kategori WHERE id=?");
        $stmt->bind_param("i", $id);
        
        if($stmt->execute()) {
            header("Location: kategori.php?status=success_hapus");
            exit;
        }
    }
}

$data = $conn->query("SELECT * FROM kategori ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Kategori | SIPAS SEKOLAH</title>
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
        .btn-maroon { background-color: var(--maroon); color: white; border-radius: 8px; font-size: 0.8rem; padding: 8px 16px; border: none; }
        .btn-maroon:hover { background-color: var(--maroon-hover); color: white; }

        @media (max-width: 991px) {
            .navbar-mobile { display: flex; }
            .sidebar { left: -280px; } 
            .sidebar.show { left: 0; }
            .main-content { margin-left: 0; padding: 20px; }
            .overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1050; }
            .overlay.active { display: block; }
        }
        /* ================= RESPONSIVE MOBILE KATEGORI ================= */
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

    /* HEADER FLEX MOBILE */
    .main-content .d-flex.justify-content-between{
        flex-direction:column;
        align-items:flex-start !important;
        gap:10px;
    }

    .main-content .btn-maroon{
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
        padding:14px;
        margin-bottom:12px;
        box-shadow:0 3px 10px rgba(0,0,0,0.05);
    }

    .table tbody td{
        display:flex;
        justify-content:space-between;
        align-items:center;
        border:none !important;
        padding:6px 0;
    }

    .table tbody td:before{
        font-weight:600;
        color:#666;
    }

    .table tbody td:nth-child(1):before{
        content:"No";
    }

    .table tbody td:nth-child(2):before{
        content:"Kategori";
    }

    .table tbody td:nth-child(3):before{
        content:"Aksi";
    }

    /* tombol aksi tetap terlihat */
    .table tbody td:last-child{
        justify-content:flex-end;
    }

    .table tbody td .d-flex{
        justify-content:flex-end !important;
    }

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

<div class="d-flex">
    <div class="sidebar shadow" id="sidebarMenu">
        <div class="sidebar-logo">
            <img src="uploads/sipas.jpeg" alt="Logo">
            <span>SIPAS SEKOLAH</span>
        </div>
        <a href="dashboard_admin.php"><i class="fa fa-home"></i> Dashboard</a>
        <a href="data_pengaduan.php"><i class="fa fa-file-invoice"></i> Data Pengaduan</a>
        <a href="kategori.php" class="active"><i class="fa fa-tags"></i> Kelola Kategori</a>
        <a href="admin_user.php"><i class="fa fa-users-cog"></i> Kelola User</a>
        <a href="laporan.php"><i class="fa fa-chart-line"></i> Laporan</a>
        <a href="log_aktivitas.php"><i class="fa fa-history"></i> Log Aktivitas</a>
        <hr class="text-white-50 my-4">
        <a href="javascript:void(0)" onclick="confirmLogout()" class="text-warning"><i class="fa fa-sign-out-alt"></i> Logout</a>
    </div>

    <div class="main-content flex-fill">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold text-dark mb-1">Kelola Kategori</h2>
                <p class="text-muted small mb-0">Manajemen kategori pengaduan sarana dan prasarana.</p>
            </div>
            <button class="btn btn-maroon shadow-sm" data-bs-toggle="modal" data-bs-target="#tambahModal">
                <i class="fa fa-plus-circle me-1"></i> Tambah Kategori
            </button>
        </div>

        <div class="box">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="fw-bold m-0">Daftar Kategori</h5>
                <span class="text-muted small">Total: <?= $data->num_rows ?> kategori</span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th width="80" class="text-center">NO</th>
                            <th>NAMA KATEGORI</th>
                            <th width="150" class="text-center">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no=1; while($row = $data->fetch_assoc()): ?>
                        <tr>
                            <td class="text-center fw-bold text-maroon"><?= $no++ ?></td>
                            <td>
                                <div class="fw-bold"><?= htmlspecialchars($row['nama_kategori']) ?></div>
                                <div class="text-muted" style="font-size: 10px;">ID: #<?= $row['id'] ?></div>
                            </td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-dark" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['id'] ?>" title="Edit">
                                        <i class="fa fa-edit"></i>
                                    </button>
                                    <button onclick="confirmHapus(<?= $row['id'] ?>, '<?= addslashes($row['nama_kategori']) ?>')" class="btn btn-sm btn-outline-danger" title="Hapus">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <div class="modal fade" id="editModal<?= $row['id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content" style="border-radius:15px; border:none;">
                                    <div class="modal-header" style="background:var(--maroon); color:white;">
                                        <h6 class="modal-title fw-bold"><i class="fa fa-edit me-2"></i>Edit Kategori</h6>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST" onsubmit="return validateForm(this)">
                                        <div class="modal-body p-4">
                                            <input type="hidden" name="id_kategori" value="<?= $row['id'] ?>">
                                            <div class="mb-3">
                                                <label class="small fw-bold mb-2">Nama Kategori</label>
                                                <input type="text" name="nama_kategori" class="form-control" value="<?= htmlspecialchars($row['nama_kategori']) ?>" required>
                                            </div>
                                        </div>
                                        <div class="modal-footer bg-light border-0">
                                            <button type="button" class="btn btn-light btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" name="edit" class="btn btn-maroon btn-sm px-4">Update</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                        <?php if($data->num_rows == 0): ?>
                            <tr><td colspan="3" class="text-center text-muted py-5">Belum ada data kategori.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="tambahModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:15px; border:none;">
            <div class="modal-header" style="background:var(--maroon); color:white;">
                <h6 class="modal-title fw-bold"><i class="fa fa-plus-circle me-2"></i>Tambah Kategori</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" onsubmit="return validateForm(this)">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="small fw-bold mb-2">Nama Kategori</label>
                        <input type="text" name="nama_kategori" class="form-control" placeholder="Contoh: Kerusakan Meja" required>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-light btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tambah" class="btn btn-outline-dark btn-sm px-3">Simpan</button>
                    <button type="submit" name="tambah" class="btn btn-maroon btn-sm px-3" id="btnSimpanBerikutnya">
                        <input type="hidden" name="simpan_berikutnya" id="valBerikutnya" value="0">
                        Simpan Berikutnya
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Sidebar Mobile
    const btn = document.getElementById('btnHamburger');
    const menu = document.getElementById('sidebarMenu');
    const overlay = document.getElementById('overlay');
    btn.onclick = () => { menu.classList.toggle('show'); overlay.classList.toggle('active'); };
    overlay.onclick = () => { menu.classList.remove('show'); overlay.classList.remove('active'); };

    document.getElementById('btnSimpanBerikutnya').onclick = function() {
        document.getElementById('valBerikutnya').value = "1";
    };

    function validateForm(form) {
        const input = form.querySelector('input[name="nama_kategori"]').value.trim();
        if (input === "") {
            Swal.fire({ icon: 'warning', title: 'Perhatian', text: 'Nama kategori tidak boleh kosong!', confirmButtonColor: '#800000' });
            return false;
        }
        return true;
    }

    function confirmHapus(id, nama) {
        Swal.fire({
            title: 'Hapus Kategori?',
            text: `Kategori "${nama}" akan dihapus permanen!`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#800000',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) window.location.href = "kategori.php?hapus=" + id;
        });
    }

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

    // Status Handling
    const urlParams = new URLSearchParams(window.location.search);
    const status = urlParams.get('status');
    const isNext = urlParams.get('next');

    if (status) {
        const alerts = {
            'success_tambah': { icon: 'success', title: 'Berhasil', text: 'Kategori baru ditambahkan.' },
            'success_edit': { icon: 'success', title: 'Berhasil', text: 'Kategori telah diperbarui.' },
            'success_hapus': { icon: 'success', title: 'Berhasil', text: 'Kategori telah dihapus.' },
            'error_duplicate': { icon: 'error', title: 'Gagal', text: 'Nama kategori tersebut sudah ada!' }
        };

        if (alerts[status]) {
            Swal.fire({ ...alerts[status], confirmButtonColor: '#800000' }).then(() => {
                if(isNext === 'true') {
                    var myModal = new bootstrap.Modal(document.getElementById('tambahModal'));
                    myModal.show();
                }
            });
        }
        window.history.replaceState({}, document.title, window.location.pathname);
    }
</script>
</body>
</html>