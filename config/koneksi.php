<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Jakarta');

$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'rental_motor';

$koneksi = @mysqli_connect($host, $user, $pass, $dbname);

if (!$koneksi) {
    $db_error = mysqli_connect_error();
} else {
    mysqli_set_charset($koneksi, 'utf8mb4');
}

function rupiah($angka) {
    return 'Rp. ' . number_format((int)$angka, 0, ',', '.');
}

function clean_text($text) {
    return trim((string)$text);
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function is_admin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function require_admin() {
    if (!is_logged_in() || !is_admin()) {
        header('Location: ../login.php');
        exit;
    }
}

function active_reservation_statuses() {
    return ['Menunggu', 'Dikonfirmasi'];
}

function generate_invoice_code() {
    return 'INV-' . date('YmdHis') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
}

function refresh_motor_status($koneksi, $motor_id) {
    $motor_id = (int)$motor_id;
    if ($motor_id <= 0 || !$koneksi) {
        return;
    }

    $stmt = mysqli_prepare($koneksi, "SELECT status FROM motor WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $motor_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $motor = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);

    if (!$motor) {
        return;
    }

    if ($motor['status'] === 'Perawatan') {
        return;
    }

    $stmt = mysqli_prepare($koneksi, "SELECT COUNT(*) AS total FROM reservations WHERE motor_id = ? AND status IN ('Menunggu','Dikonfirmasi')");
    mysqli_stmt_bind_param($stmt, "i", $motor_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = $result ? mysqli_fetch_assoc($result) : ['total' => 0];
    mysqli_stmt_close($stmt);

    $newStatus = ((int)$row['total'] > 0) ? 'Dipesan' : 'Tersedia';
    $stmt = mysqli_prepare($koneksi, "UPDATE motor SET status = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "si", $newStatus, $motor_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

function set_motor_status($koneksi, $motor_id, $status) {
    $motor_id = (int)$motor_id;
    if ($motor_id <= 0 || !$koneksi) {
        return;
    }
    $stmt = mysqli_prepare($koneksi, "SELECT status FROM motor WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $motor_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $motor = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);

    if (!$motor) {
        return;
    }

    if ($motor['status'] === 'Perawatan' && $status !== 'Perawatan') {
        return;
    }

    $stmt = mysqli_prepare($koneksi, "UPDATE motor SET status = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "si", $status, $motor_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

function file_ext_allowed($filename) {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
}

function safe_upload_name($prefix, $originalName) {
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    return $prefix . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
}
