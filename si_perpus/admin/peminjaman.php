<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireAdmin();
updateStatusTerlambat($conn);

// INPUT TRANSAKSI
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'tambah') {
    $user_id    = (int)$_POST['user_id'];
    $buku_id    = (int)$_POST['buku_id'];
    $tgl_pinjam = $_POST['tanggal_pinjam'];
    $durasi     = (int)($_POST['durasi'] ?? 7);
    $tgl_tempo  = date('Y-m-d', strtotime($tgl_pinjam . " +$durasi days"));

    // Cek stok
    $cekStok = $conn->query("SELECT stok FROM buku WHERE id=$buku_id")->fetch_assoc();
    if (!$cekStok || $cekStok['stok'] < 1) {
        setFlash('error', 'Stok buku habis!');
    } else {
        $stmt = $conn->prepare("INSERT INTO peminjaman (user_id,buku_id,tanggal_pinjam,tanggal_jatuh_tempo,status) VALUES (?,?,?,?,'dipinjam')");
        $stmt->bind_param("iiss", $user_id, $buku_id, $tgl_pinjam, $tgl_tempo);
        if ($stmt->execute()) {
            $conn->query("UPDATE buku SET stok=stok-1 WHERE id=$buku_id");
            setFlash('success', 'Transaksi peminjaman berhasil ditambahkan!');
        }
    }
    redirect('peminjaman.php');
}

// KEMBALIKAN BUKU
if (isset($_GET['kembali'])) {
    $id = (int)$_GET['kembali'];
    $p  = $conn->query("SELECT * FROM peminjaman WHERE id=$id")->fetch_assoc();
    if ($p) {
        $conn->query("UPDATE peminjaman SET status='dikembalikan', tanggal_kembali=CURDATE() WHERE id=$id");
        $conn->query("UPDATE buku SET stok=stok+1 WHERE id={$p['buku_id']}");
        setFlash('success', 'Buku berhasil dikembalikan!');
    }
    redirect('peminjaman.php');
}

// HAPUS TRANSAKSI
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM peminjaman WHERE id=$id");
    setFlash('success', 'Transaksi berhasil dihapus!');
    redirect('peminjaman.php');
}

$filter = $_GET['filter'] ?? 'semua';
$where  = $filter !== 'semua' ? "WHERE p.status='$filter'" : '';

$peminjaman = $conn->query("
    SELECT p.*, u.username, u.nama_lengkap, b.judul,
           d.jumlah_denda, d.id as denda_id
    FROM peminjaman p
    JOIN users u ON u.id = p.user_id
    JOIN buku b ON b.id = p.buku_id
    LEFT JOIN denda d ON d.peminjaman_id = p.id
    $where
    ORDER BY p.created_at DESC
");

$users = $conn->query("SELECT id, username, nama_lengkap FROM users WHERE role='user' AND status='aktif'");
$bukus = $conn->query("SELECT id, judul, stok FROM buku WHERE status='aktif' AND stok > 0");

$flash = getFlash();
$modalTambah = isset($_GET['modal']) && $_GET['modal'] === 'tambah';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Peminjaman - Si Perpus</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="layout">
    <?php require_once '../includes/sidebar_admin.php'; ?>
    <div class="main-content">
        <div class="top-bar">
            <h1>Peminjaman</h1>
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
                        <h2>Manajemen peminjaman</h2>
                        <div class="subtitle">Kelola semua transaksi peminjaman</div>
                    </div>
                    <button class="btn btn-primary" onclick="openModal('modalTambah')">
                        <?= icon('plus', 14) ?> Input Transaksi
                    </button>
                </div>

                <div style="padding:14px 18px;border-bottom:1px solid var(--border);">
                    <div class="filter-tabs">
                        <?php foreach(['semua','dipinjam','terlambat','dikembalikan'] as $f): ?>
                        <a href="?filter=<?= $f ?>" class="filter-tab <?= $filter===$f?'active':'' ?>">
                            <?= ucfirst($f) ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Buku</th>
                                <th>Tanggal pinjam</th>
                                <th>Jatuh Tempo</th>
                                <th>Status</th>
                                <th>Denda</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while($p = $peminjaman->fetch_assoc()): ?>
                        <tr>
                            <td style="font-weight:600;"><?= htmlspecialchars($p['username']) ?></td>
                            <td style="font-size:13px;"><?= htmlspecialchars($p['judul']) ?></td>
                            <td style="font-size:13px;"><?= date('d M', strtotime($p['tanggal_pinjam'])) ?></td>
                            <td style="font-size:13px;color:<?= $p['status']==='terlambat'?'#e74c3c':'inherit'?>;">
                                <?= date('d M', strtotime($p['tanggal_jatuh_tempo'])) ?>
                            </td>
                            <td><span class="badge badge-<?= $p['status'] ?>"><?= ucfirst($p['status']) ?></span></td>
                            <td style="color:#e74c3c;font-weight:600;font-size:13px;">
                                <?= $p['jumlah_denda'] ? 'Rp. '.number_format($p['jumlah_denda'],0,',','.') : '–' ?>
                            </td>
                            <td style="white-space:nowrap;">
                                <?php if ($p['status'] === 'terlambat' && $p['denda_id']): ?>
                                <a href="denda.php" class="btn btn-sm btn-danger">Denda</a>
                                <?php endif; ?>
                                <?php if ($p['status'] === 'dipinjam'): ?>
                                <a href="?kembali=<?= $p['id'] ?>" class="btn btn-sm btn-confirm"
                                   onclick="return confirm('Konfirmasi pengembalian buku?')">Konfirmasi</a>
                                <?php endif; ?>
                                <a href="?delete=<?= $p['id'] ?>" class="btn-icon delete"
                                   onclick="return confirm('Hapus transaksi ini?')">🗑️</a>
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

<!-- MODAL INPUT TRANSAKSI -->
<div class="modal-overlay <?= $modalTambah ? 'active' : '' ?>" id="modalTambah">
    <div class="modal">
        <div class="modal-header">
            <h3>Input Transaksi Peminjaman</h3>
            <button class="modal-close" onclick="closeModal('modalTambah')">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="tambah">
            <div class="modal-body">
                <div class="form-group">
                    <label>Member</label>
                    <select name="user_id" class="form-control" required>
                        <option value="">-- Pilih Member --</option>
                        <?php
                        $users->data_seek(0);
                        while ($u = $users->fetch_assoc()):
                        ?>
                        <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['username']) ?> - <?= htmlspecialchars($u['nama_lengkap']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Buku (Stok > 0)</label>
                    <select name="buku_id" class="form-control" required>
                        <option value="">-- Pilih Buku --</option>
                        <?php
                        $bukus->data_seek(0);
                        while ($b = $bukus->fetch_assoc()):
                        ?>
                        <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['judul']) ?> (Stok: <?= $b['stok'] ?>)</option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label>Tanggal Pinjam</label>
                        <input type="date" name="tanggal_pinjam" class="form-control"
                               value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Durasi (hari)</label>
                        <input type="number" name="durasi" class="form-control" value="7" min="1" max="30">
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

<script>
function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }
document.querySelectorAll('.modal-overlay').forEach(el => {
    el.addEventListener('click', function(e) { if (e.target === this) this.classList.remove('active'); });
});
</script>
</body>
</html>
