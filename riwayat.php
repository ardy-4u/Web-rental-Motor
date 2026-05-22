<?php
require_once 'config/koneksi.php';
require_login();

$pageTitle = "Riwayat Transaksi";

$userId = (int)$_SESSION['user_id'];
$error = '';
$success = '';

$stmt = mysqli_prepare($koneksi, "SELECT r.*, m.nama AS motor_nama, m.gambar AS motor_gambar FROM reservations r INNER JOIN motor m ON m.id = r.motor_id WHERE r.user_id = ? ORDER BY r.created_at DESC");
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$rows = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
}
mysqli_stmt_close($stmt);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($pageTitle); ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    .history-grid {
      display: grid;
      gap: 18px;
    }
    .history-card {
      background: #fff;
      border-radius: 18px;
      padding: 20px;
      border: 1px solid #eee;
      box-shadow: 0 10px 24px rgba(0,0,0,.06);
      display: grid;
      grid-template-columns: 170px 1fr;
      gap: 18px;
    }
    .history-card img {
      width: 170px;
      height: 170px;
      object-fit: contain;
      border-radius: 16px;
      background: #fafafa;
      padding: 8px;
    }
    .history-meta {
      display: grid;
      gap: 8px;
    }
    .history-meta h3 {
      font-size: 24px;
      color: #555;
    }
    .tag {
      display: inline-block;
      width: fit-content;
      padding: 6px 10px;
      border-radius: 999px;
      background: #f7b500;
      color: #fff;
      font-size: 12px;
      font-weight: 800;
    }
    .tag.gray { background: #8f8f8f; }
    .tag.green { background: #2eae66; }
    .tag.red { background: #d9534f; }
    .history-actions {
      display: flex;
      gap: 10px;
      flex-wrap: wrap;
      margin-top: 8px;
    }
    .upload-box {
      margin-top: 10px;
      display: grid;
      gap: 10px;
    }
    .upload-box input[type="file"] {
      padding: 10px;
      border: 1px solid #ddd;
      border-radius: 10px;
      background: #fff;
    }
    @media (max-width: 768px) {
      .history-card {
        grid-template-columns: 1fr;
      }
      .history-card img {
        width: 100%;
        height: 220px;
      }
    }
  </style>
</head>
<body>

<header class="navbar">
  <div class="container nav-content">
    <a href="index.php" class="brand">
      <img src="assets/img/logo.png" alt="Logo" class="brand-logo">
    </a>
    <button class="menu-toggle" id="menuToggle">☰</button>
    <nav class="nav-menu" id="navMenu">
      <a href="index.php">Beranda</a>
      <a href="harga.php">Daftar Harga</a>
      <a href="riwayat.php" class="active-link">Riwayat</a>
      <?php if (is_logged_in() && is_admin()): ?>
        <a href="admin/index.php">Admin</a>
      <?php endif; ?>
      <a href="logout.php">Logout</a>
    </nav>
  </div>
</header>

<section class="section white-section">
  <div class="container">
    <h2 class="section-title">Riwayat Transaksi</h2>
    <div class="line center"></div>

    <?php if (count($rows) === 0): ?>
      <div style="background:#fff;padding:18px;border:1px dashed #ddd;border-radius:14px;">Belum ada transaksi.</div>
    <?php else: ?>
      <div class="history-grid">
        <?php foreach ($rows as $row): ?>
          <div class="history-card">
            <img src="<?php echo htmlspecialchars($row['motor_gambar']); ?>" alt="<?php echo htmlspecialchars($row['motor_nama']); ?>">
            <div class="history-meta">
              <h3><?php echo htmlspecialchars($row['motor_nama']); ?></h3>
              <div><strong>Invoice:</strong> <?php echo htmlspecialchars($row['invoice_code']); ?></div>
              <div><strong>Periode:</strong> <?php echo htmlspecialchars($row['tanggal_mulai']); ?> s/d <?php echo htmlspecialchars($row['tanggal_selesai']); ?></div>
              <div><strong>Total:</strong> <?php echo rupiah($row['total_harga']); ?></div>
              <div><strong>Status Booking:</strong> <span class="tag"><?php echo htmlspecialchars($row['status']); ?></span></div>
              <div><strong>Status Bayar:</strong> <span class="tag <?php echo $row['status_bayar'] === 'Lunas' ? 'green' : ($row['status_bayar'] === 'Ditolak' ? 'red' : 'gray'); ?>"><?php echo htmlspecialchars($row['status_bayar']); ?></span></div>

              <div class="history-actions">
                <a class="btn-primary" href="invoice.php?id=<?php echo (int)$row['id']; ?>">Lihat Invoice</a>
                <?php if ($row['bukti_bayar']): ?>
                  <a class="btn-primary" href="<?php echo htmlspecialchars($row['bukti_bayar']); ?>" target="_blank">Lihat Bukti</a>
                <?php endif; ?>
              </div>

              <form class="upload-box" method="post" action="upload_bukti.php" enctype="multipart/form-data">
                <input type="hidden" name="reservation_id" value="<?php echo (int)$row['id']; ?>">
                <input type="file" name="bukti_bayar" accept="image/*" <?php echo ($row['status_bayar'] === 'Lunas') ? 'disabled' : ''; ?> required>
                <button type="submit" class="btn-primary" <?php echo ($row['status_bayar'] === 'Lunas') ? 'disabled style="opacity:.5;cursor:not-allowed;"' : ''; ?>>Upload Bukti Pembayaran</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<script src="assets/js/script.js"></script>
</body>
</html>
