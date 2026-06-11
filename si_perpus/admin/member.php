<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireAdmin();

// TAMBAH MEMBER
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'tambah') {
    $nama     = trim($_POST['nama_lengkap'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $no_hp    = trim($_POST['no_hp'] ?? '');
    $password = $_POST['password'] ?? 'member123';
    $status   = $_POST['status'] ?? 'aktif';
    $hash     = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (nama_lengkap,username,email,no_hp,password,role,status) VALUES (?,?,?,?,?,'user',?)");
    $stmt->bind_param("ssssss", $nama, $username, $email, $no_hp, $hash, $status);
    if ($stmt->execute()) setFlash('success', 'Member berhasil ditambahkan! Password: ' . $password);
    else setFlash('error', 'Gagal: username/email mungkin sudah ada.');
    redirect('member.php');
}

// EDIT MEMBER
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit') {
    $id     = (int)$_POST['id'];
    $nama   = trim($_POST['nama_lengkap'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $no_hp  = trim($_POST['no_hp'] ?? '');
    $status = $_POST['status'] ?? 'aktif';
    $stmt = $conn->prepare("UPDATE users SET nama_lengkap=?,email=?,no_hp=?,status=? WHERE id=?");
    $stmt->bind_param("ssssi", $nama, $email, $no_hp, $status, $id);
    $stmt->execute();
    setFlash('success', 'Member berhasil diupdate!');
    redirect('member.php');
}

// HAPUS
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM users WHERE id=$id AND role='user'");
    setFlash('success', 'Member berhasil dihapus!');
    redirect('member.php');
}

$members = $conn->query("
    SELECT u.*, 
        (SELECT COUNT(*) FROM peminjaman p WHERE p.user_id=u.id AND p.status IN ('dipinjam','terlambat')) AS pinjam_aktif
    FROM users u WHERE u.role='user' ORDER BY u.created_at DESC
");
$flash = getFlash();
$modalTambah = isset($_GET['modal']) && $_GET['modal'] === 'tambah';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Member - Si Perpus</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="layout">
    <?php require_once '../includes/sidebar_admin.php'; ?>
    <div class="main-content">
        <div class="top-bar">
            <h1>Manajemen Member</h1>
            <div class="user-info">
                <span>hello Admin!</span>
                <div class="avatar">👤</div>
            </div>
        </div>
        <div class="page-body">
            <?php if ($flash): ?>
            <div class="flash flash-<?= $flash['type'] ?>"><?= $flash['message'] ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h2>Manajemen member</h2>
                        <div class="subtitle">Kelola akun member perpustakaan</div>
                    </div>
                    <button class="btn btn-primary" onclick="openModal('modalTambah')">
                        <?= icon('plus', 14) ?> Tambah Member
                    </button>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>email</th>
                                <th>no. Hp</th>
                                <th>Pinjam</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while($m = $members->fetch_assoc()): ?>
                        <tr>
                            <td style="font-weight:600;"><?= htmlspecialchars($m['username']) ?></td>
                            <td style="font-size:13px;"><?= htmlspecialchars($m['email']) ?></td>
                            <td style="font-size:13px;"><?= htmlspecialchars($m['no_hp']) ?></td>
                            <td><?= $m['pinjam_aktif'] ?> buku</td>
                            <td><span class="badge badge-<?= $m['status'] ?>"><?= ucfirst($m['status']) ?></span></td>
                            <td style="white-space:nowrap;">
                                <button class="btn-icon" title="Edit"
                                    onclick="openEdit(<?= $m['id'] ?>, '<?= addslashes($m['nama_lengkap']) ?>', '<?= addslashes($m['email']) ?>', '<?= addslashes($m['no_hp']) ?>', '<?= $m['status'] ?>')">
                                    ✏️
                                </button>
                                <a href="?delete=<?= $m['id'] ?>" class="btn-icon delete" title="Hapus"
                                   onclick="return confirm('Yakin hapus member ini?')">🗑️</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH -->
<div class="modal-overlay <?= $modalTambah ? 'active' : '' ?>" id="modalTambah">
    <div class="modal">
        <div class="modal-header">
            <h3>Tambah Member</h3>
            <button class="modal-close" onclick="closeModal('modalTambah')">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="tambah">
            <div class="modal-body">
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" class="form-control" required placeholder="Nama lengkap">
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" class="form-control" required placeholder="Username unik">
                    </div>
                    <div class="form-group">
                        <label>No HP</label>
                        <input type="text" name="no_hp" class="form-control" placeholder="No HP">
                    </div>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" required placeholder="Email">
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label>Password</label>
                        <input type="text" name="password" class="form-control" value="member123" placeholder="Password">
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('modalTambah')"
                    style="background:rgba(255,255,255,0.08);color:#fff;">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDIT -->
<div class="modal-overlay" id="modalEdit">
    <div class="modal">
        <div class="modal-header">
            <h3>Edit Member</h3>
            <button class="modal-close" onclick="closeModal('modalEdit')">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editId">
            <div class="modal-body">
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" id="editNama" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" id="editEmail" class="form-control" required>
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label>No HP</label>
                        <input type="text" name="no_hp" id="editHp" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" id="editStatus" class="form-control">
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('modalEdit')"
                    style="background:rgba(255,255,255,0.08);color:#fff;">Batal</button>
                <button type="submit" class="btn btn-primary">Update</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }
function openEdit(id, nama, email, hp, status) {
    document.getElementById('editId').value = id;
    document.getElementById('editNama').value = nama;
    document.getElementById('editEmail').value = email;
    document.getElementById('editHp').value = hp;
    document.getElementById('editStatus').value = status;
    openModal('modalEdit');
}
document.querySelectorAll('.modal-overlay').forEach(el => {
    el.addEventListener('click', function(e) { if (e.target === this) this.classList.remove('active'); });
});
</script>
</body>
</html>
