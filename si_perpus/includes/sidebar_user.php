<?php require_once __DIR__ . '/sidebar_admin.php'; // reuse icon() function ?>

<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="brand">Si Perpus</div>
        <div class="tagline">perpustakaan digital</div>
    </div>

    <div class="sidebar-role" style="background:rgba(201,168,76,0.15);border-color:rgba(201,168,76,0.35);color:#e8c97a;">
        <div class="icon" style="background:rgba(201,168,76,0.2);">👤</div>
        <span>User</span>
    </div>

    <div class="sidebar-menu-title">Menu Utama</div>

    <nav class="sidebar-nav">
        <?php
        $currentPage = basename($_SERVER['PHP_SELF'], '.php');
        $pages = [
            'dashboard'   => ['Dashboard',       'dashboard'],
            'peminjaman'  => ['Peminjaman Ku',   'swap'],
            'denda'       => ['Denda',           'alert'],
        ];
        foreach ($pages as $slug => [$label, $ico]):
            $active = ($currentPage === $slug) ? 'active' : '';
        ?>
        <a href="<?= $slug ?>.php" class="<?= $active ?>">
            <?= icon($ico) ?>
            <?= $label ?>
        </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <a href="../logout.php">
            <a href="../logout.php" onclick="return confirm('Yakin mau keluar?')">
    Keluar
</a>
        </a>
    </div>
</aside>
