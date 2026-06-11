<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireAdmin();
updateStatusTerlambat($conn);

// TANDAI LUNAS
if (isset($_GET['lunas'])) {
    $id = (int)$_GET['lunas'];
    $conn->query("UPDATE denda SET status='lunas', tanggal_bayar=CURDATE() WHERE id=$id");
    // Update peminjaman jadi dikembalikan (opsional)
    $denda = $conn->query("SELECT * FROM denda WHERE id=$id")->fetch_assoc();
    if ($denda) {
        $conn->query("UPDATE peminjaman SET status='dikembalikan', tanggal_kembali=CURDATE() WHERE id={$denda['peminjaman_id']}");
        $p = $conn->query("SELECT buku_id FROM peminjaman WHERE id={$denda['peminjaman_id']}")->fetch_assoc();
        if ($p) $conn->query("UPDATE buku SET stok=stok+1 WHERE id={$p['buku_id']}");
    }
    setFlash('success', 'Denda berhasil ditandai lunas!');
    redirect('denda.php');
}

// Stats denda
$totalDendaAktif = $conn->query("SELECT SUM(jumlah_denda) FROM denda WHERE status='menunggu'")->fetch_row()[0] ?? 0;
$kasusTerlambat  = $conn->query("SELECT COUNT(*) FROM denda WHERE status='menunggu'")->fetch_row()[0] ?? 0;

$daftarDenda = $conn->query("
    SELECT d.*, u.username, b.judul, p.tanggal_jatuh_tempo
    FROM denda d
    JOIN users u ON u.id = d.user_id
    JOIN peminjaman p ON p.id = d.peminjaman_id
    JOIN buku b ON b.id = p.buku_id
    ORDER BY d.status ASC, d.created_at DESC
");

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Denda - Si Perpus</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="layout">
    <?php require_once '../includes/sidebar_admin.php'; ?>
    <div class="main-content">
        <div class="top-bar">
            <h1>Denda Keterlambatan</h1>
            <div class="user-info">
                <span>hello Admin!</span>
                <div class="avatar">👤</div>
            </div>
        </div>
        <div class="page-body">
            <?php if ($flash): ?>
            <div class="flash flash-<?= $flash['type'] ?>"><?= $flash['message'] ?></div>
            <?php endif; ?>

            <!-- Stats Denda -->
            <div style="display:grid;grid-template-columns:1fr 1fr 280px;gap:16px;margin-bottom:24px;">
                <div class="stat-card denda">
                    <div class="number">Rp. <?= number_format($totalDendaAktif, 0, ',', '.') ?></div>
                    <div class="label">Total Denda Aktif</div>
                </div>
                <div class="stat-card">
                    <div class="number"><?= $kasusTerlambat ?></div>
                    <div class="label">Kasus Terlambat</div>
                </div>
                <div class="rule-card">
                    <h3>Aturan Denda</h3>
                    <div class="rule-item">
                        <span>Masa Pinjam:</span>
                        <span>7 hari</span>
                    </div>
                    <div class="rule-item">
                        <span>Denda/hari:</span>
                        <span>Rp. 2.000/buku</span>
                    </div>
                    <div class="rule-item">
                        <span>Maks Denda:</span>
                        <span>Rp. 100.000</span>
                    </div>
                </div>
            </div>

            <!-- Tabel Denda -->
            <div class="card">
                <div class="card-header">
                    <div>
                        <h2>Manajemen Denda</h2>
                        <div class="subtitle">Pantau dan Kelola denda keterlambatan</div>
                    </div>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Buku</th>
                                <th>Jatuh Tempo</th>
                                <th>Hari Terlambat</th>
                                <th>Denda</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while($d = $daftarDenda->fetch_assoc()): ?>
                        <tr>
                            <td style="font-weight:600;"><?= htmlspecialchars($d['username']) ?></td>
                            <td><?= htmlspecialchars($d['judul']) ?></td>
                            <td style="font-size:13px;"><?= date('d M Y', strtotime($d['tanggal_jatuh_tempo'])) ?></td>
                            <td><?= $d['hari_terlambat'] ?> Hari</td>
                            <td style="color:#e74c3c;font-weight:700;">
                                Rp. <?= number_format($d['jumlah_denda'], 0, ',', '.') ?>
                            </td>
                            <td><span class="badge badge-<?= $d['status'] ?>"><?= ucfirst($d['status']) ?></span></td>
                            <td style="white-space:nowrap;">
                                <?php if ($d['status'] === 'menunggu'): ?>
                                <a href="?lunas=<?= $d['id'] ?>" class="btn btn-sm btn-success"
                                   onclick="return confirm('Tandai denda ini sebagai lunas? Buku akan otomatis dikembalikan.')">
                                    Lunas
                                </a>
                                <?php else: ?>
                                <span style="font-size:12px;color:var(--green);">✓ Lunas <?= $d['tanggal_bayar'] ? date('d/m', strtotime($d['tanggal_bayar'])) : '' ?></span>
                                <?php endif; ?>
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
</body>
</html>
