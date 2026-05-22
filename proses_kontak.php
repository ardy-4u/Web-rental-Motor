<?php
require_once 'config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php#kontak');
    exit;
}

if (!$koneksi) {
    header('Location: index.php?kontak=gagal#kontak');
    exit;
}

$nama_depan = clean_text($_POST['nama_depan'] ?? '');
$nama_belakang = clean_text($_POST['nama_belakang'] ?? '');
$telepon = clean_text($_POST['telepon'] ?? '');
$email = clean_text($_POST['email'] ?? '');
$pesan = clean_text($_POST['pesan'] ?? '');

if ($nama_depan === '' || $nama_belakang === '' || $telepon === '' || $email === '' || $pesan === '') {
    header('Location: index.php?kontak=kosong#kontak');
    exit;
}

$stmt = mysqli_prepare($koneksi, "INSERT INTO messages (nama_depan, nama_belakang, telepon, email, pesan) VALUES (?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "sssss", $nama_depan, $nama_belakang, $telepon, $email, $pesan);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

header('Location: index.php?kontak=sukses#kontak');
exit;
