<?php
session_start();
require_once 'includes/config.php';

if (isset($_SESSION['user_id'])) redirect('index.php');

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = trim($_POST['nama_lengkap'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $no_hp    = trim($_POST['no_hp'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirm  = $_POST['konfirmasi'] ?? '';

    // Username otomatis dari nama depan + random
    $username = strtolower(explode(' ', $nama)[0]) . rand(10,99);

    if (empty($nama) || empty($email) || empty($password)) {
        $error = 'Semua field wajib diisi.';
    } elseif ($password !== $konfirm) {
        $error = 'Password dan konfirmasi tidak cocok.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } else {
        // Cek email duplikat
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = 'Email sudah digunakan.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (nama_lengkap, username, email, no_hp, password, role, status) VALUES (?,?,?,?,?,'user','aktif')");
            $stmt->bind_param("sssss", $nama, $username, $email, $no_hp, $hash);
            if ($stmt->execute()) {
                $success = "Registrasi berhasil! Username kamu: <b>$username</b>. Silahkan login.";
            } else {
                $error = 'Gagal mendaftar. Coba lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - Si Perpus</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="register-page">
    <!-- LEFT PANEL -->
    <div class="login-left">
        <div class="school">SMKN 21 JAKARTA</div>
        <div class="brand-big">Si Perpus</div>
        <div class="tagline-big">Sistem penyewaan buku online yang terpercaya</div>
        <ul>
            <li>Koleksi ribuan buku pilihan</li>
            <li>Peminjaman mudah & cepat</li>
            <li>Notifikasi jatuh tempo otomatis</li>
            <li>Sistem denda transparan</li>
        </ul>
    </div>

    <!-- RIGHT PANEL -->
    <div class="register-right">
        <div class="register-box">
            <h2>Daftar Akun</h2>
            <p class="sub" style="color:#8b87a8;font-size:13px;font-style:italic;margin-bottom:24px;">
                buat akun baru untuk mulai meminjam
            </p>

            <?php if ($error): ?>
            <div class="flash flash-error"><?= $error ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
            <div class="flash flash-success">
                <?= $success ?>
                <br><a href="index.php" style="color:#2ecc71;font-weight:700;">→ Login sekarang</a>
            </div>
            <?php endif; ?>

            <?php if (!$success): ?>
            <form method="POST">
                <div class="form-group">
                    <label>nama lengkap</label>
                    <input type="text" name="nama_lengkap" class="form-control"
                           value="<?= htmlspecialchars($_POST['nama_lengkap'] ?? '') ?>"
                           placeholder="masukkan nama lengkap" required>
                </div>
                <div class="form-group">
                    <label>email</label>
                    <input type="email" name="email" class="form-control"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                           placeholder="masukkan email" required>
                </div>
                <div class="form-group">
                    <label>no Hp</label>
                    <input type="text" name="no_hp" class="form-control"
                           value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>"
                           placeholder="masukkan nomor HP">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control"
                           placeholder="minimal 6 karakter" required>
                </div>
                <div class="form-group">
                    <label>konfirmasi password</label>
                    <input type="password" name="konfirmasi" class="form-control"
                           placeholder="ulangi password" required>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:13px;">
                    Register
                </button>
            </form>
            <?php endif; ?>

            <div class="login-footer">
                sudah punya akun?
                <a href="index.php">login disini</a>
            </div>
        </div>
    </div>
</div>
</body>
</html>
