<?php
require_once 'config/koneksi.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: riwayat.php');
    exit;
}

$reservationId = (int)($_POST['reservation_id'] ?? 0);
$userId = (int)$_SESSION['user_id'];

$stmt = mysqli_prepare($koneksi, "SELECT * FROM reservations WHERE id = ? AND user_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $reservationId, $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$reservation = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);

if (!$reservation) {
    header('Location: riwayat.php?error=notfound');
    exit;
}

if (!isset($_FILES['bukti_bayar']) || $_FILES['bukti_bayar']['error'] !== UPLOAD_ERR_OK) {
    header('Location: riwayat.php?error=upload');
    exit;
}

$tmpName = $_FILES['bukti_bayar']['tmp_name'];
$originalName = $_FILES['bukti_bayar']['name'];

if (!file_ext_allowed($originalName)) {
    header('Location: riwayat.php?error=format');
    exit;
}

$uploadDir = __DIR__ . '/uploads/bukti';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0775, true);
}

$filename = safe_upload_name('bukti', $originalName);
$targetPath = $uploadDir . '/' . $filename;

if (!move_uploaded_file($tmpName, $targetPath)) {
    header('Location: riwayat.php?error=gagal');
    exit;
}

$relativePath = 'uploads/bukti/' . $filename;

$stmt = mysqli_prepare($koneksi, "UPDATE reservations SET bukti_bayar = ?, status_bayar = 'Menunggu Verifikasi' WHERE id = ?");
mysqli_stmt_bind_param($stmt, "si", $relativePath, $reservationId);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

header('Location: riwayat.php?upload=sukses');
exit;
