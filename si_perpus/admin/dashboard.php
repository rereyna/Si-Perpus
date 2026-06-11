<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireAdmin();
updateStatusTerlambat($conn);

// Stats
$totalBuku    = $conn->query("SELECT COUNT(*) FROM buku")->fetch_row()[0];
$totalMember  = $conn->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetch_row()[0];
$dipinjamAktif= $conn->query("SELECT COUNT(*) FROM peminjaman WHERE status='dipinjam' OR status='terlambat'")->fetch_row()[0];
$totalDenda   = $conn->query("SELECT SUM(jumlah_denda) FROM denda WHERE status='menunggu'")->fetch_row()[0] ?? 0;

// 5 transaksi terbaru
$transaksiTerbaru = $conn->query("
    SELECT p.*, u.username, b.judul 
    FROM peminjaman p 
    JOIN users u ON u.id = p.user_id 
    JOIN buku b ON b.id = p.buku_id 
    ORDER BY p.created_at DESC LIMIT 5
");

// 3 stok buku
$stokBuku = $conn->query("SELECT * FROM buku ORDER BY id ASC LIMIT 3");

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Admin - Si Perpus</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="layout">
    <?php require_once '../includes/sidebar_admin.php'; ?>

    <div class="main-content">
        <div class="top-bar">
            <h1>Dashboard</h1>
            <div class="user-info">
                <span>hello <?= htmlspecialchars($_SESSION['nama']) ?>!</span>
                <div class="avatar">👤</div>
            </div>
        </div>

        <div class="page-body">
            <?php if ($flash): ?>
            <div class="flash flash-<?= $flash['type'] ?>"><?= $flash['message'] ?></div>
            <?php endif; ?>

            <!-- STATS -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="number"><?= $totalBuku ?></div>
                    <div class="label">total buku</div>
                </div>
                <div class="stat-card">
                    <div class="number"><?= $totalMember ?></div>
                    <div class="label">total member</div>
                </div>
                <div class="stat-card">
                    <div class="number"><?= $dipinjamAktif ?></div>
                    <div class="label">dipinjam aktif</div>
                </div>
                <div class="stat-card denda">
                    <div class="number">Rp <?= number_format($totalDenda, 0, ',', '.') ?></div>
                    <div class="label">denda belum lunas</div>
                </div>
            </div>

            <!-- BOTTOM SECTION -->
            <div class="widget-section">
                <!-- Transaksi Terbaru -->
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h2>Transaksi Terbaru</h2>
                        </div>
                        <a href="peminjaman.php" style="font-size:13px;color:var(--gold);">lihat semua →</a>
                    </div>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Buku</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php while($t = $transaksiTerbaru->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($t['username']) ?></td>
                                <td style="font-size:12px;max-width:120px;"><?= htmlspecialchars($t['judul']) ?></td>
                                <td><span class="badge badge-<?= $t['status'] ?>"><?= ucfirst($t['status']) ?></span></td>
                            </tr>
                            <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Stok Buku -->
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h2>Stok buku</h2>
                        </div>
                        <a href="buku.php" style="font-size:13px;color:var(--gold);">kelola →</a>
                    </div>
                    <div class="table-wrapper">
                        <table>
                            <tbody>
                            <?php while($b = $stokBuku->fetch_assoc()): ?>
                            <tr>
                                <td>
                                  <img 
    src="../assets/covers/<?= htmlspecialchars($b['cover']) ?>" 
    alt="cover"
    style="width:40px;height:60px;object-fit:cover;border-radius:4px;"
>
                                </td>
                                <td>
                                    <div style="font-weight:600;"><?= htmlspecialchars($b['judul']) ?></div>
                                    <div style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars($b['penulis']) ?></div>
                                </td>
                                <td>
                                    <span class="badge badge-<?= $b['status'] ?>"><?= ucfirst($b['status']) ?></span>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <div class="title">Aksi Cepat</div>
                <div class="action-grid">
                    <a href="buku.php?modal=tambah" class="action-btn">Tambah buku</a>
                    <a href="member.php?modal=tambah" class="action-btn">Tambah Member</a>
                    <a href="peminjaman.php?modal=tambah" class="action-btn">Input transaksi</a>
                    <a href="denda.php" class="action-btn">Laporan Denda</a>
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
        text: "Kamu akan logout dari sistem",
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
</html>
