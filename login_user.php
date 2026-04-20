<?php
session_start();
include 'koneksi.php';

// Jika sudah login, lempar ke index
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = '';

if (isset($_POST['login'])) {
    $nisn = $conn->real_escape_string(trim($_POST['nisn']));
    $password = trim($_POST['password']);

    // Ambil data user berdasarkan NISN
    $query = "SELECT * FROM user WHERE nisn = '$nisn'";
    $result = $conn->query($query);

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();

        // Verifikasi password hash
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nama']    = $user['nama'];
            $_SESSION['kelas']   = $user['kelas']; // Tambahan untuk context user
            
            // Log Aktivitas - SEKARANG MENYIMPAN ID_USER
            $ip = $_SERVER['REMOTE_ADDR'];
            $nama_u = $user['nama'];
            $id_u = $user['id']; // Ambil ID user dari database

            // Menambahkan kolom id_user ke dalam insert log
            $conn->query("INSERT INTO log_aktivitas (aksi, detail, id_user, ip_address) 
                          VALUES ('Login User', 'User ($nama_u) login ke sistem', '$id_u', '$ip')");

            header("Location: index.php");
            exit();
        } else {
            $error = "Password salah!";
        }
    } else {
        $error = "NISN tidak terdaftar!";
    }
}
// Contoh saat proses login berhasil
if ($login_berhasil) {
    $nama_user = $_SESSION['nama']; // Ambil nama dari session
    $aksi = "Login";
    $keterangan = "User $nama_user berhasil masuk ke sistem"; // Tambahkan nama di sini
    
    // Simpan ke tabel log_aktivitas
    $conn->query("INSERT INTO log_aktivitas (aksi, keterangan, waktu) 
                  VALUES ('$aksi', '$keterangan', NOW())");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login User | SIPAS SEKOLAH</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --maroon: #800000; --maroon-soft: #fdfafb; }
        body { background: var(--maroon-soft); font-family: 'Poppins', sans-serif; min-height: 100vh; display: flex; align-items: center; margin: 0; }
        .card-login { border: none; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); width: 100%; max-width: 400px; margin: auto; background: white; }
        .btn-maroon { background: var(--maroon); color: white; border-radius: 10px; padding: 12px; font-weight: 600; width: 100%; border: none; transition: 0.3s; }
        .btn-maroon:hover { background: #a52a2a; transform: translateY(-2px); color: white; }
        .form-control { border-radius: 10px; padding: 12px; border: 1px solid #dee2e6; }
        .form-control:focus { box-shadow: none; border-color: var(--maroon); }
        
        /* Merapikan Input Group untuk Toggle Password */
        .input-group .form-control { border-right: none; border-radius: 10px 0 0 10px; }
        .input-group-text { background: white; border-left: none; border-radius: 0 10px 10px 0; color: #6c757d; cursor: pointer; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card card-login p-4">
            <div class="text-center mb-4">
                <img src="uploads/sipas.jpeg" height="65" alt="Logo" onerror="this.src='https://via.placeholder.com/65?text=SIPAS'">
                <h4 class="mt-3 fw-bold" style="color: var(--maroon);">SIPAS SEKOLAH</h4>
                <p class="text-muted small">Silakan login dengan NISN Anda</p>
            </div>

            <?php if($error): ?>
                <div class="alert alert-danger py-2 small text-center border-0 mb-3" style="background-color: #ffeef0; color: #d9534f;">
                    <i class="bi bi-exclamation-circle me-1"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted">NISN</label>
                    <input type="text" name="nisn" class="form-control" placeholder="Masukkan NISN" required autofocus>
                </div>
                
                <div class="mb-4">
                    <label class="form-label small fw-bold text-muted">PASSWORD</label>
                    <div class="input-group">
                        <input type="password" name="password" id="passwordInput" class="form-control" placeholder="••••••••" required>
                        <span class="input-group-text" id="togglePassword">
                            <i class="bi bi-eye-slash" id="eyeIcon"></i>
                        </span>
                    </div>
                </div>

                <button type="submit" name="login" class="btn btn-maroon shadow-sm">Masuk Sekarang</button>
            </form>
            
            <div class="text-center mt-4">
                <a href="user.php" class="text-decoration-none small text-muted hover-maroon">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda
                </a>
            </div>
        </div>
    </div>

    <script>
        const togglePassword = document.querySelector('#togglePassword');
        const passwordInput = document.querySelector('#passwordInput');
        const eyeIcon = document.querySelector('#eyeIcon');

        togglePassword.addEventListener('click', function () {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            eyeIcon.classList.toggle('bi-eye');
            eyeIcon.classList.toggle('bi-eye-slash');
        });
    </script>
</body>
</html>