<?php
mysqli_report(MYSQLI_REPORT_OFF);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = 'localhost';
$user = 'root';
$pass = 'ISI_PASSWORD_DATABASE_ANDA';
$db   = 'peminatan_sma';

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
    die("Koneksi Database Gagal: " . mysqli_connect_error());
}

function cek_login($role_diizinkan = []) {
    if (!isset($_SESSION['id_user'])) {
        header("Location: index.php");
        exit;
    }
    if (!empty($role_diizinkan) && !in_array($_SESSION['role'], $role_diizinkan)) {
        header("Location: dashboard.php");
        exit;
    }
}
?>
