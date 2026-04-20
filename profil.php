<?php
session_start();
include 'koneksi.php';

// Proteksi halaman
if (!isset($_SESSION['user_id'])) {
    header("Location: login_user.php");
    exit();
}

$id_user = $_SESSION['user_id'];
$success_msg = '';
$error_msg = '';

// ================== LOGIC UPDATE FOTO ==================
if (isset($_POST['update_foto'])) {
    if ($_FILES['foto']['error'] == 0) {
        $foto_name = $_FILES['foto']['name'];
        $tmp_name  = $_FILES['foto']['tmp_name'];
        $ext       = strtolower(pathinfo($foto_name, PATHINFO_EXTENSION));
        
        $allowed_ext = array('jpg', 'jpeg', 'png');
        if(!in_array($ext, $allowed_ext)){
            $error_msg = "Format file tidak didukung! Gunakan JPG atau PNG.";
        } else {
            $new_name  = "user_" . $id_user . "_" . time() . "." . $ext;
            $path      = "img/" . $new_name;

            $old = $conn->query("SELECT foto FROM user WHERE id='$id_user'")->fetch_assoc();
            
            if (move_uploaded_file($tmp_name, $path)) {
                if (!empty($old['foto']) && file_exists("img/" . $old['foto'])) {
                    unlink("img/" . $old['foto']);
                }
                $conn->query("UPDATE user SET foto='$new_name' WHERE id='$id_user'");
                $success_msg = "Foto profil berhasil diperbarui!";
            } else {
                $error_msg = "Gagal mengunggah foto.";
            }
        }
    }
}

// ================== LOGIC UPDATE PASSWORD ==================
if (isset($_POST['update_password'])) {
    $pw_baru = $_POST['password_baru'];
    $konfirmasi = $_POST['konfirmasi_password'];

    if(strlen($pw_baru) < 6){
        $error_msg = "Password baru minimal 6 karakter!";
    } elseif ($pw_baru === $konfirmasi) {
        $hash = password_hash($pw_baru, PASSWORD_DEFAULT);
        $conn->query("UPDATE user SET password='$hash' WHERE id='$id_user'");
        $success_msg = "Password berhasil diganti!";
    } else {
        $error_msg = "Konfirmasi password tidak cocok!";
    }
}

// Ambil data user terbaru
$user_query = $conn->query("SELECT * FROM user WHERE id = '$id_user'");
$user_data  = $user_query->fetch_assoc();

$foto_nama = $user_data['foto'] ?? ''; 
$path_foto = 'img/' . $foto_nama;
$has_foto  = (!empty($foto_nama) && file_exists($path_foto));
$inisial   = !empty($user_data['nama']) ? strtoupper(substr($user_data['nama'], 0, 1)) : '?';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Profil - SIPAS SEKOLAH</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root { 
            --maroon: #800000; 
            --maroon-gradient: linear-gradient(135deg, #800000 0%, #a52a2a 100%); 
            --bg-soft: #fdfafa; 
        }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: var(--bg-soft); min-height: 100vh; display: flex; flex-direction: column; }
        
        /* NAVBAR - IDENTIK DENGAN HALAMAN LAIN */
        .navbar { background: var(--maroon-gradient); padding: 16px 0; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .navbar-brand { font-weight: 800; color: #ffffff !important; font-size: 1.4rem; }
        .navbar-brand img { height: 40px; width: 40px; margin-right: 10px; border-radius: 50%; object-fit: cover; }
        .nav-link { color: #ffffff !important; font-weight: 600; font-size: 0.95rem; opacity: 0.9; transition: all 0.3s ease; }
        
        /* Hamburger Responsive */
        .navbar-toggler { border: none; padding: 0; }
        .navbar-toggler:focus { box-shadow: none; }

        /* PROFILE NAV AVATAR */
        .avatar-box-nav { width: 38px; height: 38px; background: rgba(255,255,255,0.2); color: white; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.8rem; border: 2px solid white; }
        .profile-circle-nav { width: 38px; height: 38px; object-fit: cover; border: 2px solid white; }

        /* KONTEN PROFIL */
        .header-bg { background: var(--maroon-gradient); padding: 50px 0 90px 0; color: white; text-align: center; border-radius: 0 0 50px 50px; }
        .card-profile { background: white; border-radius: 25px; box-shadow: 0 10px 30px rgba(0,0,0,0.04); margin-top: -60px; padding: 35px 20px; text-align: center; border: none; }
        
        @media (max-width: 991.98px) {
            .navbar-collapse { margin-top: 15px; padding-bottom: 10px; }
            .header-bg { padding: 40px 0 80px 0; }
        }

        .avatar-container { position: relative; width: 100px; height: 100px; margin: 0 auto 15px; }
        .avatar-main { width: 100%; height: 100%; border-radius: 20px; object-fit: cover; display: flex; align-items: center; justify-content: center; font-size: 2.5rem; font-weight: 800; color: white; background: var(--maroon-gradient); border: 3px solid white; }
        .btn-edit-foto { position: absolute; bottom: -3px; right: -3px; background: white; border: none; width: 32px; height: 32px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.12); color: var(--maroon); display: flex; align-items: center; justify-content: center; cursor: pointer; }
        
        .table-profile { margin-top: 15px; border: none; }
        .table-profile th { color: #999; font-weight: 600; text-align: left; width: 35%; text-transform: uppercase; font-size: 0.7rem; border: none; padding-bottom: 12px; }
        .table-profile td { font-weight: 700; color: #333; text-align: left; border: none; padding-bottom: 12px; font-size: 0.9rem; }
        
        .btn-maroon { background: var(--maroon-gradient); color: white !important; border-radius: 12px; padding: 12px; font-weight: 700; border: none; width: 100%; font-size: 0.85rem; transition: 0.3s; }
        .btn-maroon:hover { opacity: 0.9; transform: translateY(-2px); }
        
        .modal-content { border-radius: 20px; border: none; }
        .modal-header { background: var(--maroon-gradient); color: white; border-radius: 20px 20px 0 0; }
        .form-control { border-radius: 10px; padding: 12px; background: #fdfafb; border: 1px solid #eee; }
        
        /* FOOTER */
        .main-footer { background: white; padding: 30px 0; margin-top: auto; border-top: 1px solid #eee; }
        .footer-content { display: flex; justify-content: center; align-items: center; gap: 10px; color: #636e72; font-size: 0.9rem; }
        
        .pw-wrapper { position: relative; }
        .toggle-pw { position: absolute; right: 15px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #95a5a6; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="index.php">
            <img src="uploads/sipas.jpeg" alt="Logo">
            <span>SIPAS</span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navSIPAS">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navSIPAS">
            <div class="navbar-nav ms-auto align-items-lg-center gap-lg-4">
                <a class="nav-link" href="index.php">Beranda</a>
                <a class="nav-link" href="riwayat.php">Riwayat</a>
                <a href="profil.php" class="nav-link p-0">
                    <?php if ($has_foto): ?>
                        <img src="<?= $path_foto ?>" class="rounded-circle profile-circle-nav">
                    <?php else: ?>
                        <div class="avatar-box-nav"><?= $inisial ?></div>
                    <?php endif; ?>
                </a>
            </div>
        </div>
    </div>
</nav>

<header class="header-bg">
    <div class="container">
        <h2 class="fw-bold mb-1">Pengaturan Akun</h2>
        <p class="opacity-75">Kelola foto dan keamanan password Anda</p>
    </div>
</header>

<div class="container mb-5">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card-profile">
                <div class="avatar-container">
                    <?php if ($has_foto): ?>
                        <img src="<?= $path_foto ?>" class="avatar-main">
                    <?php else: ?>
                        <div class="avatar-main"><?= $inisial ?></div>
                    <?php endif; ?>
                    <button class="btn-edit-foto" data-bs-toggle="modal" data-bs-target="#modalFoto">
                        <i class="fa-solid fa-camera"></i>
                    </button>
                </div>

                <h5 class="fw-bold mb-1 text-dark"><?= strtoupper($user_data['nama'] ?? 'User') ?></h5>
                <p class="text-muted small mb-3"><?= strtoupper($user_data['kelas'] ?? '-') ?> | <?= strtoupper($user_data['jurusan'] ?? '-') ?></p>
                
                <table class="table table-profile mx-auto">
                    <tr>
                        <th><i class="fa-solid fa-id-card me-1"></i> NISN</th>
                        <td>: <?= $user_data['nisn'] ?? '-' ?></td>
                    </tr>
                </table>
                <hr class="my-3">

                <button type="button" class="btn btn-maroon mb-3" data-bs-toggle="modal" data-bs-target="#modalPassword">
                    <i class="fa-solid fa-key me-1"></i> Ganti Password
                </button>
                
                <a href="#" id="btnLogout" class="text-danger small fw-bold text-decoration-none d-block">
                    <i class="fa-solid fa-right-from-bracket me-1"></i> Keluar Aplikasi
                </a>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalFoto" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Update Foto</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formFoto" method="POST" enctype="multipart/form-data">
                <div class="modal-body p-4 text-center">
                    <input type="file" name="foto" id="inputFoto" class="form-control mb-1" accept="image/*" required>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" id="btnUpdateFoto" class="btn btn-maroon">Upload Foto</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalPassword" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Ganti Password</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formPassword" method="POST">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">PASSWORD BARU</label>
                        <div class="pw-wrapper">
                            <input type="password" name="password_baru" id="pwBaru" class="form-control" required minlength="6">
                            <i class="fa-solid fa-eye toggle-pw" onclick="toggleVisibility('pwBaru', this)"></i>
                        </div>
                    </div>
                    <div class="mb-1">
                        <label class="form-label small fw-bold text-muted">KONFIRMASI PASSWORD</label>
                        <div class="pw-wrapper">
                            <input type="password" name="konfirmasi_password" id="pwKonf" class="form-control" required>
                            <i class="fa-solid fa-eye toggle-pw" onclick="toggleVisibility('pwKonf', this)"></i>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" id="btnUpdatePassword" class="btn btn-maroon">Ganti Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<footer class="main-footer">
    <div class="container text-center">
        <div class="footer-content">
            <span>&copy; <?= date('Y'); ?> | Aplikasi <b>SIPAS SEKOLAH</b></span>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
function toggleVisibility(id, icon) {
    const input = document.getElementById(id);
    if (input.type === "password") {
        input.type = "text";
        icon.classList.replace("fa-eye", "fa-eye-slash");
    } else {
        input.type = "password";
        icon.classList.replace("fa-eye-slash", "fa-eye");
    }
}

document.getElementById('btnLogout').addEventListener('click', function(e) {
    e.preventDefault();
    Swal.fire({
        title: 'Keluar?',
        text: "Anda akan keluar dari aplikasi SIPAS.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#800000',
        cancelButtonColor: '#aaa',
        confirmButtonText: 'Ya, Logout!',
        cancelButtonText: 'Batal'
    }).then((result) => { if (result.isConfirmed) window.location.href = 'logout_user.php'; });
});

document.getElementById('btnUpdateFoto').addEventListener('click', function() {
    if (!document.getElementById('inputFoto').files[0]) {
        Swal.fire('Error', 'Pilih foto dulu!', 'error'); return;
    }
    Swal.fire({
        title: 'Update Foto?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#800000',
        confirmButtonText: 'Ya, Update!'
    }).then((result) => {
        if (result.isConfirmed) {
            const h = document.createElement('input'); h.type = 'hidden'; h.name = 'update_foto'; h.value = '1';
            document.getElementById('formFoto').appendChild(h); document.getElementById('formFoto').submit();
        }
    });
});

document.getElementById('btnUpdatePassword').addEventListener('click', function() {
    const p = document.getElementById('pwBaru').value;
    const k = document.getElementById('pwKonf').value;
    if (p.length < 6) { Swal.fire('Error', 'Minimal 6 karakter!', 'error'); return; }
    if (p !== k) { Swal.fire('Error', 'Konfirmasi tidak cocok!', 'error'); return; }

    Swal.fire({
        title: 'Ganti Password?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#800000',
        confirmButtonText: 'Ya, Ganti!'
    }).then((result) => {
        if (result.isConfirmed) {
            const h = document.createElement('input'); h.type = 'hidden'; h.name = 'update_password'; h.value = '1';
            document.getElementById('formPassword').appendChild(h); document.getElementById('formPassword').submit();
        }
    });
});

<?php if($success_msg): ?> Swal.fire('Berhasil', '<?= $success_msg ?>', 'success'); <?php endif; ?>
<?php if($error_msg): ?> Swal.fire('Gagal', '<?= $error_msg ?>', 'error'); <?php endif; ?>
</script>

</body>
</html>