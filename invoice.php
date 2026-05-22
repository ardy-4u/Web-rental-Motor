<?php
require_once 'config/koneksi.php';
require_login();

$pageTitle = "Invoice";

$reservationId = (int)($_GET['id'] ?? 0);
$userId = (int)$_SESSION['user_id'];

if (is_admin()) {
    $stmt = mysqli_prepare($koneksi, "SELECT r.*, m.nama AS motor_nama, m.gambar AS motor_gambar, u.nama_lengkap AS user_nama, u.email AS user_email FROM reservations r INNER JOIN motor m ON m.id = r.motor_id LEFT JOIN users u ON u.id = r.user_id WHERE r.id = ?");
    mysqli_stmt_bind_param($stmt, "i", $reservationId);
} else {
    $stmt = mysqli_prepare($koneksi, "SELECT r.*, m.nama AS motor_nama, m.gambar AS motor_gambar, u.nama_lengkap AS user_nama, u.email AS user_email FROM reservations r INNER JOIN motor m ON m.id = r.motor_id LEFT JOIN users u ON u.id = r.user_id WHERE r.id = ? AND (r.user_id = ? OR r.user_id IS NULL)");
    mysqli_stmt_bind_param($stmt, "ii", $reservationId, $userId);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$reservation = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);

if (!$reservation) {
    die('Invoice tidak ditemukan.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($pageTitle); ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    .invoice-box {
      max-width: 900px;
      margin: 30px auto;
      background: #fff;
      border-radius: 18px;
      padding: 24px;
      box-shadow: 0 10px 26px rgba(0,0,0,.08);
      border: 1px solid #eee;
    }
    .invoice-head {
      display: flex;
      justify-content: space-between;
      gap: 20px;
      align-items: center;
      margin-bottom: 20px;
      flex-wrap: wrap;
    }
    .invoice-head img {
      width: 84px;
      height: 84px;
      object-fit: contain;
    }
    .invoice-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 14px;
      margin-top: 18px;
    }
    .invoice-card {
      border: 1px solid #e8e8e8;
      border-radius: 14px;
      padding: 14px;
      background: #fafafa;
    }
    .invoice-actions {
      display: flex;
      gap: 10px;
      margin-top: 18px;
      flex-wrap: wrap;
    }
    @media print {
      .invoice-actions, header, .no-print { display: none !important; }
      body { background: #fff; }
      .invoice-box { box-shadow: none; border: 0; margin: 0; }
    }
    @media (max-width: 700px) {
      .invoice-grid { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>

<div class="invoice-box">
  <div class="invoice-head">
    <div>
      <h1 style="color:#666;">Invoice Booking</h1>
      <p><strong>Kode:</strong> <?php echo htmlspecialchars($reservation['invoice_code']); ?></p>
      <p><strong>Tanggal:</strong> <?php echo htmlspecialchars($reservation['created_at']); ?></p>
    </div>
    <img src="assets/img/logo.png" alt="Logo">
  </div>

  <div class="invoice-grid">
    <div class="invoice-card">
      <p><strong>Nama Pemesan:</strong> <?php echo htmlspecialchars($reservation['nama_pemesan']); ?></p>
      <p><strong>Telepon:</strong> <?php echo htmlspecialchars($reservation['telepon']); ?></p>
      <p><strong>Alamat:</strong> <?php echo htmlspecialchars($reservation['alamat']); ?></p>
      <p><strong>Jenis Sewa:</strong> <?php echo htmlspecialchars($reservation['jenis_sewa']); ?></p>
    </div>
    <div class="invoice-card">
      <p><strong>Motor:</strong> <?php echo htmlspecialchars($reservation['motor_nama']); ?></p>
      <p><strong>Periode:</strong> <?php echo htmlspecialchars($reservation['tanggal_mulai']); ?> s/d <?php echo htmlspecialchars($reservation['tanggal_selesai']); ?></p>
      <p><strong>Status Booking:</strong> <?php echo htmlspecialchars($reservation['status']); ?></p>
      <p><strong>Status Bayar:</strong> <?php echo htmlspecialchars($reservation['status_bayar']); ?></p>
    </div>
  </div>

  <div class="invoice-card" style="margin-top:14px;">
    <p><strong>Catatan:</strong> <?php echo htmlspecialchars($reservation['catatan'] ?: '-'); ?></p>
    <p style="font-size:22px;font-weight:900;color:#f5a400;margin-top:8px;"><strong>Total Bayar:</strong> <?php echo rupiah($reservation['total_harga']); ?></p>
  </div>

  <div class="invoice-actions no-print">
    <a class="btn-primary" href="riwayat.php">Kembali</a>
    <button class="btn-primary" onclick="window.print()">Cetak Invoice</button>
  </div>
</div>

</body>
</html>
