<?php
// =============================================
// SI PERPUS - Auth Helper
// =============================================

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        redirect('../index.php');
    }
}

function requireAdmin() {
    if (!isLoggedIn() || !isAdmin()) {
        redirect('../index.php');
    }
}

function requireUser() {
    if (!isLoggedIn() || isAdmin()) {
        redirect('../index.php');
    }
}
?>
