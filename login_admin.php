<?php
session_start();
include "koneksi.php";

$error = "";

if(isset($_POST['login'])){
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    $query = mysqli_query($conn, "SELECT * FROM admin WHERE email='$email' AND password='$password'");
    $data = mysqli_fetch_assoc($query);

    if($data){
        $_SESSION['admin'] = [
            'id_admin' => $data['id_admin'],
            'email'    => $data['email']
        ];

        if(function_exists('tambah_log')){
            tambah_log($conn, "Login Admin", "Admin $email masuk ke sistem", $data['id_admin']);
        }

        header("Location: dashboard_admin.php");
        exit;
    } else {
        $error = "Email atau Password salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin | SIPAS SEKOLAH</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">

    <style>
        :root{ --maroon: #800000; }
        body{ background: #fdfafb; font-family: 'Poppins', sans-serif; height: 100vh; overflow-x: hidden; }
        
        .card{ 
            border: none; 
            border-radius: 25px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.08); 
            transition: all 0.3s ease;
        }

        .btn-maroon{ 
            background: var(--maroon); 
            color: white; 
            border-radius: 25px; 
            padding: 12px; 
            font-weight: 600; 
            width: 100%; 
            border: none; 
            margin-top: 10px;
        }
        .btn-maroon:hover{ background: #a52a2a; color: white; transform: translateY(-2px); }

        .logo{
            width: 85px;
            height: 85px;
            object-fit: cover;
            display: block;
            margin: 0 auto 15px;
            border-radius: 50%;
            border: 3px solid #f8f9fa;
        }

        .toggle-password{
            position: absolute;
            right: 15px;
            top: 38px;
            cursor: pointer;
            font-size: 18px;
            color: #888;
            z-index: 10;
        }

        .form-control {
            padding: 10px 20px;
            border: 1px solid #eee;
        }

        .form-control:focus {
            box-shadow: none;
            border-color: var(--maroon);
        }

        /* Responsivitas untuk HP */
        @media (max-width: 576px) {
            .container { padding: 20px; }
            .card { padding: 30px 20px !important; }
            h3 { font-size: 1.5rem; }
            .logo { width: 75px; height: 75px; }
        }
    </style>
</head>
<body class="d-flex align-items-center">

<div class="container">
    <div class="row justify-content-center">
        <div class="col-12 col-sm-8 col-md-6 col-lg-4">
            <div class="card p-4">

                <img src="uploads/sipas.jpeg" class="logo" alt="Logo">

                <h3 class="text-center mb-4 fw-bold" style="color: var(--maroon);">Login Admin</h3>

                <?php if($error): ?>
                    <div class="alert alert-danger py-2 small text-center mb-3" style="border-radius: 15px;"><?= $error ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label class="small fw-bold mb-1 ms-2">Email</label>
                        <input type="email" name="email" class="form-control rounded-pill" placeholder="Masukkan email..." required>
                    </div>

                    <div class="mb-4 position-relative">
                        <label class="small fw-bold mb-1 ms-2">Password</label>
                        <input type="password" name="password" id="password" class="form-control rounded-pill" placeholder="Masukkan password..." required>
                        
                        <span class="toggle-password" onclick="togglePassword()">
                            <i id="eyeIcon" class="bi bi-eye"></i>
                        </span>
                    </div>

                    <button type="submit" name="login" class="btn btn-maroon shadow-sm">Masuk Sekarang</button>
                </form>
                
                <div class="text-center mt-4">
                    <small class="text-muted" style="font-size: 11px;">&copy; 2026 SIPAS SEKOLAH - Sistem Pengaduan Sarana</small>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function togglePassword() {
    var pw = document.getElementById("password");
    var icon = document.getElementById("eyeIcon");

    if (pw.type === "password") {
        pw.type = "text";
        icon.classList.remove("bi-eye");
        icon.classList.add("bi-eye-slash");
    } else {
        pw.type = "password";
        icon.classList.remove("bi-eye-slash");
        icon.classList.add("bi-eye");
    }
}
</script>

</body>
</html>