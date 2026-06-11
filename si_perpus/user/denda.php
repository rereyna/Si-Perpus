<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireUser();
updateStatusTerlambat($conn);

$userId = $_SESSION['user_id'];

$totalDenda = $conn->query("SELECT SUM(jumlah_denda) FROM denda WHERE user_id=$userId AND status='menunggu'")->fetch_row()[0] ?? 0;
$hasDendaBelumBayar = $totalDenda > 0;

$riwayatDenda = $conn->query("
    SELECT d.*, b.judul, p.tanggal_jatuh_tempo
    FROM denda d
    JOIN peminjaman p ON p.id = d.peminjaman_id
    JOIN buku b ON b.id = p.buku_id
    WHERE d.user_id=$userId
    ORDER BY d.status ASC, d.created_at DESC
");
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
    <?php require_once '../includes/sidebar_user.php'; ?>
    <div class="main-content">
        <div class="top-bar">
            <h1>Denda</h1>
            <div class="user-info">
                <span><?= date('l, j F') ?></span>
                <div class="avatar">👤</div>
            </div>
        </div>
        <div class="page-body">

            <div class="card" style="margin-bottom:20px;">
                <div class="card-header">
                    <div>
                        <h2>Riwayat Denda Saya</h2>
                    </div>
                    <?php if ($hasDendaBelumBayar): ?>
                    <div style="font-size:13px;color:var(--text-muted);">
                        Bayar ke Admin perpustakaan
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Total Denda -->
                <div style="padding:20px 22px;border-bottom:1px solid var(--border);">
                    <div style="font-family:'Playfair Display',serif;font-size:40px;font-weight:900;color:#e74c3c;margin-bottom:4px;">
                        Rp. <?= number_format($totalDenda, 0, ',', '.') ?>
                    </div>
                    <div style="font-size:13px;color:var(--text-muted);">Total Denda</div>
                </div>

                <?php if ($hasDendaBelumBayar): ?>
                <!-- Info Denda Belum Bayar -->
                <div style="padding:14px 22px;">
                    <div class="info-box">
                        <div class="title">Info Denda Keterlambatan</div>
                        <p>
                            Anda memiliki denda belum dibayar sebesar Rp.<?= number_format($totalDenda, 0, ',', '.') ?>.<br>
                            Harap segera dibayar ke admin!
                        </p>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Tabel Denda -->
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Judul Buku</th>
                                <th>Jatuh Tempo</th>
                                <th>Status</th>
                                <th>Denda</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while($d = $riwayatDenda->fetch_assoc()): ?>
                        <tr>
                            <td style="font-weight:600;"><?= htmlspecialchars($d['judul']) ?></td>
                            <td><?= date('d M', strtotime($d['tanggal_jatuh_tempo'])) ?></td>
                            <td>
                                <span class="badge badge-<?= $d['status'] === 'menunggu' ? 'terlambat' : 'lunas' ?>">
                                    <?= $d['status'] === 'menunggu' ? 'Belum dibayar' : 'Lunas' ?>
                                </span>
                            </td>
                            <td style="color:#e74c3c;font-weight:700;">
                                Rp. <?= number_format($d['jumlah_denda'], 0, ',', '.') ?>
                            </td>
                            <td>
                                <?php if ($d['status'] === 'menunggu'): ?>
                                <button class="btn btn-sm" style="background:var(--bg-card);border:1px solid var(--border);color:var(--text-light);"
                                    onclick="showDetail(<?= $d['id'] ?>, '<?= addslashes($d['judul']) ?>', '<?= $d['hari_terlambat'] ?>', '<?= number_format($d['jumlah_denda'],0,',','.') ?>')">
                                    Lihat Detail
                                </button>
                                <?php else: ?>
                                <span style="font-size:12px;color:var(--green);">
                                    ✓ Lunas <?= $d['tanggal_bayar'] ? date('d/m/Y', strtotime($d['tanggal_bayar'])) : '' ?>
                                </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Info -->
            <div class="info-box">
                <div class="title">Info Denda Keterlambatan</div>
                <p>Denda dihitung sejak hari pertama keterlambatan sebesar Rp. 2000/hari per buku. Maksimum denda Rp. 100.000.</p>
            </div>
        </div>
    </div>
</div>

<!-- MODAL DETAIL DENDA -->
<div class="modal-overlay" id="modalDetail">
    <div class="modal">
        <div class="modal-header">
            <h3>Detail Denda</h3>
            <button class="modal-close" onclick="closeModal('modalDetail')">×</button>
        </div>
        <div class="modal-body">
            <table style="width:100%;">
                <tr>
                    <td style="padding:8px 0;color:var(--text-muted);font-size:14px;">Judul Buku</td>
                    <td style="padding:8px 0;font-weight:600;" id="dJudul"></td>
                </tr>
                <tr>
                    <td style="padding:8px 0;color:var(--text-muted);font-size:14px;">Hari Terlambat</td>
                    <td style="padding:8px 0;font-weight:600;" id="dHari"></td>
                </tr>
                <tr>
                    <td style="padding:8px 0;color:var(--text-muted);font-size:14px;">Denda/hari</td>
                    <td style="padding:8px 0;font-weight:600;">Rp. 2.000</td>
                </tr>
                <tr style="border-top:1px solid var(--border);">
                    <td style="padding:12px 0;font-weight:700;font-size:15px;">Total Denda</td>
                    <td style="padding:12px 0;font-weight:700;font-size:15px;color:#e74c3c;" id="dTotal"></td>
                </tr>
            </table>
            <div style="margin-top:14px;background:rgba(201,168,76,0.1);border:1px solid rgba(201,168,76,0.3);border-radius:8px;padding:12px;font-size:13px;">
                💡 Silahkan bayar denda ke <b style="color:var(--gold-light);">Admin Perpustakaan SMKN 21 Jakarta</b>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-primary" onclick="closeModal('modalDetail')">Tutup</button>
        </div>
    </div>
</div>

<script>
function closeModal(id) { document.getElementById(id).classList.remove('active'); }
function showDetail(id, judul, hari, total) {
    document.getElementById('dJudul').textContent = judul;
    document.getElementById('dHari').textContent = hari + ' hari';
    document.getElementById('dTotal').textContent = 'Rp. ' + total;
    document.getElementById('modalDetail').classList.add('active');
}
document.querySelectorAll('.modal-overlay').forEach(el => {
    el.addEventListener('click', function(e) { if (e.target === this) this.classList.remove('active'); });
});
</script>
</body>
</html>
