<?php
session_start();
require_once 'includes/config.php';

// Redirect jika sudah login
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') redirect('admin/dashboard.php');
    else redirect('user/dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = $_POST['role'] ?? 'user';

    if (empty($username) || empty($password)) {
        $error = 'Username dan password harus diisi.';
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? AND role = ?");
        $stmt->bind_param("ss", $username, $role);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] === 'nonaktif') {
                $error = 'Akun kamu nonaktif. Hubungi admin.';
            } else {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['username']  = $user['username'];
                $_SESSION['nama']      = $user['nama_lengkap'];
                $_SESSION['role']      = $user['role'];

                if ($user['role'] === 'admin') redirect('admin/dashboard.php');
                else redirect('user/dashboard.php');
            }
        } else {
            $error = 'Username, password, atau role tidak sesuai.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Si Perpus</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="login-page">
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
    <div class="login-right">
        <div class="login-box">
            <h2>Selamat Datang</h2>
            <p class="sub">silahkan masuk ke akun anda</p>

            <div class="role-tabs">
                <button type="button" class="active" id="tabUser" onclick="setRole('user')">User</button>
                <button type="button" id="tabAdmin" onclick="setRole('admin')">Admin</button>
            </div>

            <?php if ($error): ?>
            <div class="flash flash-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="role" id="roleInput" value="user">

                <div class="form-group">
                    <label>username</label>
                    <input type="text" name="username" class="form-control"
                           value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                           placeholder="masukkan username" required>
                </div>

                <div class="form-group">
                    <label>password</label>
                    <input type="password" name="password" class="form-control"
                           placeholder="masukkan password" required>
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:13px;">
                    Masuk
                </button>
            </form>

            <div class="login-footer">
                belum punya akun?
                <a href="register.php">Daftar sekarang</a>
            </div>

            <div style="margin-top:20px;padding:12px;background:rgba(255,255,255,0.04);border-radius:8px;font-size:12px;color:#8b87a8;">
                <b style="color:#c9a84c;">Demo Login:</b><br>
                Admin: <code style="color:#e8c97a;">admin / admin123</code><br>
                User: <code style="color:#e8c97a;">rena / user123</code>
            </div>
        </div>
    </div>
</div>

<script>
function setRole(role) {
    document.getElementById('roleInput').value = role;
    document.getElementById('tabUser').classList.toggle('active', role === 'user');
    document.getElementById('tabAdmin').classList.toggle('active', role === 'admin');
}
</script>
</body>
</html>
