<?php
session_start();
require __DIR__ . '/config/database.php';
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';

if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    redirect('index.php?page=login');
}

$page = $_GET['page'] ?? 'dashboard';
if (empty($_SESSION['user'])) {
    require __DIR__ . '/pages/login.php';
    exit;
}
requireLogin();

$allowedPages = ['dashboard', 'buku', 'peminjaman'];
if (!in_array($page, $allowedPages, true)) $page = 'dashboard';

require __DIR__ . '/pages/' . $page . '.php';