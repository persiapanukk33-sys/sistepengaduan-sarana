<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login_user.php");
    exit();
}

$id_user = $_SESSION['user_id'];
$user_query = $conn->query("SELECT * FROM user WHERE id = '$id_user'");
$user_data = $user_query->fetch_assoc();
$nisn_user = $user_data['nisn'] ?? '';

if(!isset($_GET['id_pengaduan'])){
    header("Location: riwayat.php");
    exit();
}

$id_pengaduan = intval($_GET['id_pengaduan']);

/* =========================
   PROSES UPLOAD FOTO PERBAIKAN
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['foto_bukti'])) {
    $file = $_FILES['foto_bukti'];
    $allowed = ['jpg','jpeg','png'];

    if ($file['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $nama_file = 'perbaikan_'.time().'_'.$file['name'];
            $tujuan = 'uploads/'.$nama_file;

            if (move_uploaded_file($file['tmp_name'], $tujuan)) {
                $stmt = $conn->prepare("INSERT INTO tanggapan (id_pengaduan, tanggapan, foto_bukti, created_at) VALUES (?, ?, ?, NOW())");
                $pesan = 'Foto perbaikan dikirim oleh user';
                $stmt->bind_param('iss', $id_pengaduan, $pesan, $nama_file);
                $stmt->execute();

                $conn->query("UPDATE pengaduan SET status='Selesai' WHERE id='$id_pengaduan' AND nisn='$nisn_user'");

                echo "<script>alert('Foto perbaikan berhasil dikirim'); window.location='riwayat.php';</script>";
                exit;
            } else {
                $error = "Gagal mengunggah file";
            }
        } else {
            $error = "Format file tidak diperbolehkan (jpg, jpeg, png)";
        }
    } else {
        $error = "Upload dibatalkan";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Upload Perbaikan - SIPAS</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{ font-family:'Plus Jakarta Sans',sans-serif; background:#f8f9fa; }
.container{ max-width:500px; margin-top:50px; }
#camera{ width:100%; border-radius:15px; display:none; }
#cameraControls{ margin-top:10px; display:none; text-align:center; }
#imagePreview{ display:none; margin-bottom:10px; border-radius:15px; width:100%; object-fit:cover; }
#placeholder-content{ text-align:center; color:#888; font-size:14px; margin-bottom:10px; }
.btn-maroon{ background:linear-gradient(135deg,#800000 0%,#a52a2a 100%); color:white!important; border:none; border-radius:12px; font-weight:700; }
</style>
</head>
<body>

<div class="container bg-white p-4 rounded shadow">
<h4 class="mb-3">Upload Foto Perbaikan</h4>

<?php if(!empty($error)): ?>
<div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
<input type="hidden" name="id_pengaduan" value="<?= $id_pengaduan ?>">
<div id="placeholder-content">Pilih foto atau gunakan kamera</div>
<img id="imagePreview" />
<video id="camera" autoplay></video>
<div id="cameraControls">
<button type="button" class="btn btn-maroon btn-sm me-2" onclick="capturePhoto()">Ambil Foto</button>
<button type="button" class="btn btn-secondary btn-sm" onclick="stopCamera()">Batal</button>
</div>
<input type="file" name="foto_bukti" id="fotoInput" accept="image/*" class="form-control mb-2">
<button type="submit" class="btn btn-maroon w-100">Kirim Foto Perbaikan</button>
<button type="button" class="btn btn-secondary w-100 mt-2" onclick="openCamera()">Gunakan Kamera</button>
</form>
</div>

<canvas id="canvas" style="display:none;"></canvas>

<script>
const fotoInput = document.getElementById('fotoInput');
const imagePreview = document.getElementById('imagePreview');
const placeholder = document.getElementById('placeholder-content');
const camera = document.getElementById("camera");
const canvas = document.getElementById("canvas");
const cameraControls = document.getElementById("cameraControls");
let streamInstance = null;

if(fotoInput){
    fotoInput.onchange = evt => {
        const [file] = fotoInput.files;
        if (file) {
            imagePreview.src = URL.createObjectURL(file);
            imagePreview.style.display = 'block';
            placeholder.style.display = 'none';
            stopCamera();
        }
    }
}

function openCamera() {
    imagePreview.style.display = 'none';
    placeholder.style.display = 'none';
    navigator.mediaDevices.getUserMedia({ video: { facingMode: "environment" } }).then(stream => {
        streamInstance = stream;
        camera.srcObject = stream;
        camera.style.display = "block";
        cameraControls.style.display = "block";
    }).catch(err => { alert("Akses kamera ditolak."); placeholder.style.display = 'block'; });
}

function capturePhoto() {
    const context = canvas.getContext("2d");
    canvas.width = camera.videoWidth;
    canvas.height = camera.videoHeight;
    context.drawImage(camera, 0, 0);
    const dataURL = canvas.toDataURL("image/png");
    imagePreview.src = dataURL;
    imagePreview.style.display = "block";
    stopCamera();
    fetch(dataURL).then(res => res.blob()).then(blob => {
        const file = new File([blob], "capture.png", { type: "image/png" });
        const container = new DataTransfer();
        container.items.add(file);
        fotoInput.files = container.files;
    });
}

function stopCamera() {
    if (streamInstance) { streamInstance.getTracks().forEach(t => t.stop()); streamInstance = null; }
    camera.style.display = "none";
    cameraControls.style.display = "none";
    if (imagePreview.style.display === 'none') { placeholder.style.display = 'block'; }
}
</script>

</body>
</html>