<?php
// =============================================
// SI PERPUS - Konfigurasi Database
// =============================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'si_perpus');

// Koneksi mysqli
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, 3307);

if ($conn->connect_error) {
    die("<div style='font-family:sans-serif;padding:40px;background:#1a1230;color:#ff6b6b;min-height:100vh;display:flex;align-items:center;justify-content:center;'>
        <div>
            <h2>❌ Koneksi Database Gagal</h2>
            <p>Error: " . $conn->connect_error . "</p>
            <p>Pastikan XAMPP MySQL sudah berjalan dan database <b>si_perpus</b> sudah dibuat.</p>
            <p>Import file <b>database.sql</b> ke phpMyAdmin terlebih dahulu.</p>
        </div>
    </div>");
}

$conn->set_charset("utf8mb4");

// Helper: redirect
function redirect($url) {
    header("Location: $url");
    exit();
}

// Helper: flash message
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// Helper: cek & update status terlambat otomatis
function updateStatusTerlambat($conn) {
    $today = date('Y-m-d');
    $sql = "UPDATE peminjaman SET status='terlambat' 
            WHERE status='dipinjam' AND tanggal_jatuh_tempo < '$today'";
    $conn->query($sql);
    
    // Buat denda otomatis jika belum ada
    $sql2 = "SELECT p.*, d.id as denda_id 
             FROM peminjaman p 
             LEFT JOIN denda d ON d.peminjaman_id = p.id 
             WHERE p.status='terlambat' AND d.id IS NULL";
    $result = $conn->query($sql2);
    while ($row = $result->fetch_assoc()) {
        $hari = (int) ((strtotime($today) - strtotime($row['tanggal_jatuh_tempo'])) / 86400);
        $denda = min($hari * 2000, 100000);
        $conn->query("INSERT INTO denda (peminjaman_id, user_id, hari_terlambat, jumlah_denda, status) 
                      VALUES ({$row['id']}, {$row['user_id']}, $hari, $denda, 'menunggu')");
    }
}
?>
