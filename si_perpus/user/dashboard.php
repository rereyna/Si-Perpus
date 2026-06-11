<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireUser();
updateStatusTerlambat($conn);

$userId = $_SESSION['user_id'];

// Stats user
$totalPinjam   = $conn->query("SELECT COUNT(*) FROM peminjaman WHERE user_id=$userId")->fetch_row()[0] ?? 0;
$dipinjam      = $conn->query("SELECT COUNT(*) FROM peminjaman WHERE user_id=$userId AND status='dipinjam'")->fetch_row()[0] ?? 0;
$dikembalikan  = $conn->query("SELECT COUNT(*) FROM peminjaman WHERE user_id=$userId AND status='dikembalikan'")->fetch_row()[0] ?? 0;
$totalDenda    = $conn->query("SELECT SUM(jumlah_denda) FROM denda WHERE user_id=$userId AND status='menunggu'")->fetch_row()[0] ?? 0;

// Member since
$user = $conn->query("SELECT * FROM users WHERE id=$userId")->fetch_assoc();

// Pinjam aktif + hampir jatuh tempo
$pinjamAktif = $conn->query("
    SELECT p.*, b.judul, d.jumlah_denda
    FROM peminjaman p
    JOIN buku b ON b.id = p.buku_id
    LEFT JOIN denda d ON d.peminjaman_id = p.id
    WHERE p.user_id=$userId AND p.status IN ('dipinjam','terlambat')
    ORDER BY p.tanggal_jatuh_tempo ASC
");

$hampirTempo = $conn->query("
    SELECT COUNT(*) FROM peminjaman 
    WHERE user_id=$userId AND status='dipinjam' 
    AND tanggal_jatuh_tempo <= DATE_ADD(CURDATE(), INTERVAL 3 DAY)
")->fetch_row()[0] ?? 0;

// Buku tersedia
$bukuTersedia = $conn->query("SELECT * FROM buku WHERE status='aktif' AND stok > 0 ORDER BY id LIMIT 6");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Si Perpus</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="layout">
    <?php require_once '../includes/sidebar_user.php'; ?>
    <div class="main-content">
        <div class="top-bar">
            <h1>Dashboard</h1>
            <div class="user-info">
                <span><?= date('l, j F') ?></span>
                <div class="avatar">👤</div>
            </div>
        </div>
        <div class="page-body">

            <!-- Welcome Banner -->
            <div class="card" style="margin-bottom:20px;padding:22px 24px;background:linear-gradient(135deg,#1a1736,#221d4a);">
                <div style="font-size:14px;color:var(--gold);font-weight:600;margin-bottom:4px;">Selamat Datang Kembali,</div>
                <div style="font-family:'Playfair Display',serif;font-size:36px;font-weight:900;margin-bottom:4px;">
                    <?= htmlspecialchars($user['nama_lengkap']) ?>
                </div>
                <div style="font-size:13px;color:var(--text-muted);font-style:italic;margin-bottom:14px;">
                    Member Sejak <?= date('F Y', strtotime($user['created_at'])) ?>
                </div>
                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                    <span class="badge" style="background:rgba(201,168,76,0.2);border:1px solid var(--gold);color:var(--gold-light);font-size:13px;padding:6px 14px;">
                        <?= $dipinjam ?> Buku dipinjam
                    </span>
                    <?php if ($hampirTempo > 0): ?>
                    <span class="badge" style="background:rgba(231,76,60,0.2);border:1px solid rgba(231,76,60,0.4);color:#e74c3c;font-size:13px;padding:6px 14px;">
                        <?= $hampirTempo ?> Hampir Jatuh Tempo
                    </span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Stats -->
            <div class="stats-grid" style="margin-bottom:20px;">
                <div class="stat-card">
                    <div class="number"><?= $totalPinjam ?></div>
                    <div class="label">Total Pinjam</div>
                </div>
                <div class="stat-card">
                    <div class="number"><?= $dipinjam ?></div>
                    <div class="label">Dipinjam</div>
                </div>
                <div class="stat-card">
                    <div class="number"><?= $dikembalikan ?></div>
                    <div class="label">Dikembalikan</div>
                </div>
                <div class="stat-card denda">
                    <div class="number">Rp. <?= number_format($totalDenda, 0, ',', '.') ?></div>
                    <div class="label">Total Denda</div>
                </div>
            </div>

            <!-- Peminjaman Aktif -->
            <?php if ($pinjamAktif->num_rows > 0): ?>
            <div class="card" style="margin-bottom:20px;">
                <div class="card-header">
                    <h2>Peminjaman Aktif Saya</h2>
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
                            </tr>
                        </thead>
                        <tbody>
                        <?php while($p = $pinjamAktif->fetch_assoc()): ?>
                        <tr>
                            <td style="font-weight:600;"><?= htmlspecialchars($p['judul']) ?></td>
                            <td><?= date('d M', strtotime($p['tanggal_pinjam'])) ?></td>
                            <td style="color:<?= $p['status']==='terlambat'?'#e74c3c':'inherit'?>;">
                                <?= date('d M', strtotime($p['tanggal_jatuh_tempo'])) ?>
                            </td>
                            <td><span class="badge badge-<?= $p['status'] ?>"><?= ucfirst($p['status']) ?></span></td>
                            <td style="color:#e74c3c;font-weight:600;">
                                <?= $p['jumlah_denda'] ? 'Rp. '.number_format($p['jumlah_denda'],0,',','.') : '–' ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <!-- Buku Tersedia -->
            <div>
                <div style="font-family:'Playfair Display',serif;font-size:18px;color:var(--gold-light);margin-bottom:14px;">
                    Buku Tersedia
                </div>
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:12px;">
                <?php while($b = $bukuTersedia->fetch_assoc()): ?>
                    <div class="card" style="padding:14px;text-align:center;cursor:pointer;" title="<?= htmlspecialchars($b['judul']) ?>">
                        <div style="width:64px;height:88px;margin:0 auto 10px;border-radius:6px;overflow:hidden;background:var(--border);display:flex;align-items:center;justify-content:center;font-size:28px;">
                            <?php if ($b['cover']): ?>
                                <img src="../assets/covers/<?= htmlspecialchars($b['cover']) ?>" alt="Cover"
                                     style="width:100%;height:100%;object-fit:cover;">
                            <?php else: ?>
                                📚
                            <?php endif; ?>
                        </div>
                        <div style="font-size:12px;font-weight:600;line-height:1.3;"><?= htmlspecialchars($b['judul']) ?></div>
                        <div style="font-size:11px;color:var(--text-muted);margin-top:4px;"><?= htmlspecialchars($b['penulis']) ?></div>
                        <div style="font-size:11px;color:var(--green);margin-top:6px;">Stok: <?= $b['stok'] ?></div>
                    </div>
                <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
function logout() {
    Swal.fire({
        title: "Yakin mau keluar?",
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Ya, keluar",
        cancelButtonText: "Batal"
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = "logout.php";
        }
    });
}
</script>
</body>
</body>
</html>