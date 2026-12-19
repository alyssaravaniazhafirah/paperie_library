<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$DB_HOST = getenv('DB_HOST') ?: '127.0.0.1';
// Database utama aplikasi PAPERIE LIBRARY sesuai file SQL yang diberikan.
$DB_NAME = getenv('DB_NAME') ?: 'latihansql';
$DB_USER = getenv('DB_USER') ?: 'root';
$DB_PASS = getenv('DB_PASS') ?: '';

try {
    $conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
    $conn->set_charset('utf8mb4');
    $conn->query("SET time_zone = '+07:00'");
} catch (Throwable $e) {
    http_response_code(500);
    die('Koneksi database gagal. Periksa MySQL dan pengaturan koneksipaperielibrary.php.');
}

$koneksi = $conn;