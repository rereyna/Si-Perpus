<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireUser();
updateStatusTerlambat($conn);

$userId = $_SESSION['user_id'];

// PINJAM BUKU BARU (user memilih sendiri)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'pinjam') {
    $buku_id    = (int)$_POST['buku_id'];
    $tgl_pinjam = date('Y-m-d');
    $tgl_tempo  = date('Y-m-d', strtotime('+7 days'));

    // Cek stok
    $stok = $conn->query("SELECT stok FROM buku WHERE id=$buku_id AND status='aktif'")->fetch_assoc();
    if (!$stok || $stok['stok'] < 1) {
        setFlash('error', 'Stok buku habis atau buku tidak tersedia.');
    } else {
        // Cek apakah user sudah pinjam buku ini
        $cek = $conn->query("SELECT id FROM peminjaman WHERE user_id=$userId AND buku_id=$buku_id AND status IN ('dipinjam','terlambat')")->num_rows;
        if ($cek > 0) {
            setFlash('error', 'Kamu sudah meminjam buku ini.');
        } else {
            $stmt = $conn->prepare("INSERT INTO peminjaman (user_id,buku_id,tanggal_pinjam,tanggal_jatuh_tempo,status) VALUES (?,?,?,?,'dipinjam')");
            $stmt->bind_param("iiss", $userId, $buku_id, $tgl_pinjam, $tgl_tempo);
            if ($stmt->execute()) {
                $conn->query("UPDATE buku SET stok=stok-1 WHERE id=$buku_id");
                setFlash('success', 'Peminjaman berhasil! Jatuh tempo: ' . date('d M Y', strtotime($tgl_tempo)));
            }
        }
    }
    redirect('peminjaman.php');
}

$filter = $_GET['filter'] ?? 'semua';
$where  = $filter !== 'semua' ? "AND p.status='$filter'" : '';

$riwayat = $conn->query("
    SELECT p.*, b.judul, d.jumlah_denda, d.id as denda_id, d.status as denda_status
    FROM peminjaman p
    JOIN buku b ON b.id = p.buku_id
    LEFT JOIN denda d ON d.peminjaman_id = p.id
    WHERE p.user_id=$userId $where
    ORDER BY p.created_at DESC
");

$bukuTersedia = $conn->query("SELECT id, judul, penulis, stok FROM buku WHERE status='aktif' AND stok > 0 ORDER BY judul");
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Peminjaman Ku - Si Perpus</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="layout">
    <?php require_once '../includes/sidebar_user.php'; ?>
    <div class="main-content">
        <div class="top-bar">
            <h1>Peminjaman</h1>
            <div class="user-info">
                <span><?= date('l, j F') ?></span>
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
                        <h2>Riwayat Peminjaman Saya</h2>
                        <div class="subtitle">Semua Transaksi Peminjaman Anda</div>
                    </div>
                    <button class="btn btn-primary" onclick="openModal('modalPinjam')">
                        <?= icon('plus', 14) ?> Pinjam buku baru
                    </button>
                </div>

                <div style="padding:14px 18px;border-bottom:1px solid var(--border);">
                    <div class="filter-tabs">
                        <?php foreach(['semua','dipinjam','dikembalikan','terlambat'] as $f): ?>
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
                                <th>Judul Buku</th>
                                <th>Tanggal Pinjam</th>
                                <th>Jatuh Tempo</th>
                                <th>Status</th>
                                <th>Denda</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while($r = $riwayat->fetch_assoc()): ?>
                        <tr>
                            <td style="font-weight:600;"><?= htmlspecialchars($r['judul']) ?></td>
                            <td><?= date('d M', strtotime($r['tanggal_pinjam'])) ?></td>
                            <td style="color:<?= $r['status']==='terlambat'?'#e74c3c':'inherit' ?>;">
                                <?= date('d M', strtotime($r['tanggal_jatuh_tempo'])) ?>
                            </td>
                            <td><span class="badge badge-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
                            <td style="color:#e74c3c;font-weight:600;">
                                <?= $r['jumlah_denda'] ? 'Rp. '.number_format($r['jumlah_denda'],0,',','.') : '–' ?>
                            </td>
                            <td>
                                <?php if ($r['status'] === 'terlambat'): ?>
                                <a href="denda.php" class="btn btn-sm btn-danger">Bayar Denda</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Info Denda -->
            <div class="info-box" style="margin-top:16px;">
                <div class="title">Info Denda Keterlambatan</div>
                <p>Denda dihitung sejak hari pertama keterlambatan sebesar Rp. 2000/hari per buku</p>
            </div>
        </div>
    </div>
</div>

<!-- MODAL PINJAM BUKU -->
<div class="modal-overlay" id="modalPinjam">
    <div class="modal">
        <div class="modal-header">
            <h3>Pinjam Buku Baru</h3>
            <button class="modal-close" onclick="closeModal('modalPinjam')">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="pinjam">
            <div class="modal-body">
                <div class="form-group">
                    <label>Pilih Buku</label>
                    <select name="buku_id" class="form-control" required>
                        <option value="">-- Pilih Buku --</option>
                        <?php while($b = $bukuTersedia->fetch_assoc()): ?>
                        <option value="<?= $b['id'] ?>">
                            <?= htmlspecialchars($b['judul']) ?> - <?= htmlspecialchars($b['penulis']) ?> (Stok: <?= $b['stok'] ?>)
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div style="background:rgba(201,168,76,0.1);border:1px solid rgba(201,168,76,0.3);border-radius:8px;padding:12px;font-size:13px;color:var(--text-muted);">
                    📅 Durasi peminjaman: <b style="color:var(--gold-light);">7 hari</b> dari tanggal hari ini<br>
                    💰 Denda keterlambatan: <b style="color:#e74c3c;">Rp. 2.000/hari</b>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('modalPinjam')"
                    style="background:rgba(255,255,255,0.08);color:#fff;">Batal</button>
                <button type="submit" class="btn btn-primary">Pinjam</button>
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
