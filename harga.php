<?php
require_once 'config/koneksi.php';
$pageTitle = "Daftar Harga - Rental Motor";

$motorList = [];
if ($koneksi) {
    $result = mysqli_query($koneksi, "SELECT * FROM motor WHERE status = 'Tersedia' ORDER BY id ASC");
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $motorList[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo $pageTitle; ?></title>
  <link rel="stylesheet" href="assets/css/style.css" />
  <style>
    * { box-sizing: border-box; }
    html, body { overflow-x: hidden; }
    .motor-grid {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 24px;
      align-items: start;
    }
    .motor-card {
      background: #fff;
      border-radius: 18px;
      overflow: hidden;
      box-shadow: 0 8px 24px rgba(0,0,0,.08);
      border: 1px solid #eee;
      display: flex;
      flex-direction: column;
      min-width: 0;
      height: 100%;
    }
    .motor-image-wrap {
      width: 100%;
      padding: 18px 18px 10px;
      display: flex;
      justify-content: center;
      align-items: center;
      overflow: hidden;
    }
    .motor-image {
      width: 100%;
      max-width: 210px;
      aspect-ratio: 1 / 1;
      object-fit: cover;
      border-radius: 16px;
      display: block;
    }
    .motor-body {
      padding: 0 18px 18px;
      display: flex;
      flex-direction: column;
      flex: 1;
      min-width: 0;
    }
    .motor-body h3 {
      margin: 8px 0 10px;
      font-size: 22px;
      line-height: 1.2;
      color: #4a4a4a;
      word-break: break-word;
    }
    .price-box {
      display: grid;
      gap: 8px;
      margin-bottom: 14px;
    }
    .price-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      border: 1px solid #e8e8e8;
      border-radius: 10px;
      padding: 10px 12px;
      background: #fff;
      min-width: 0;
    }
    .price-label {
      font-weight: 600;
      color: #555;
      flex: 0 0 auto;
    }
    .price-value {
      font-weight: 900;
      color: #f5a400;
      text-align: right;
      word-break: break-word;
    }
    .motor-specs {
      display: grid;
      gap: 8px;
      margin-bottom: 16px;
      font-size: 14px;
    }
    .motor-specs span {
      color: #666;
      display: block;
    }
    .motor-body .btn-primary {
      margin-top: auto;
    }
    .empty-state {
      text-align: center;
      padding: 24px;
      color: #777;
      background: #fff;
      border: 1px dashed #ddd;
      border-radius: 18px;
    }
    @media (max-width: 992px) {
      .motor-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 640px) {
      .motor-grid { grid-template-columns: 1fr; }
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
      <a href="harga.php" class="active-link">Daftar Harga</a>
      <a href="index.php#kontak">Kontak</a>
      <?php if (is_logged_in() && is_admin()): ?>
        <a href="admin/index.php">Admin</a>
      <?php endif; ?>
      <?php if (is_logged_in()): ?>
        <a href="riwayat.php">Riwayat</a>
        <a href="logout.php">Logout</a>
      <?php else: ?>
        <a href="login.php">Login</a>
      <?php endif; ?>
    </nav>
  </div>
</header>

<section class="section white-section">
  <div class="container">
    <h2 class="section-title">Daftar Harga Motor</h2>
    <div class="line center"></div>

    <?php if (count($motorList) === 0): ?>
      <div class="empty-state">Motor yang tersedia sedang habis dibooking.</div>
    <?php else: ?>
      <div class="motor-grid">
        <?php foreach ($motorList as $motor): ?>
          <div class="motor-card">
            <div class="motor-image-wrap">
              <img src="<?php echo htmlspecialchars($motor['gambar']); ?>" alt="<?php echo htmlspecialchars($motor['nama']); ?>" class="motor-image">
            </div>
            <div class="motor-body">
              <h3><?php echo htmlspecialchars($motor['nama']); ?></h3>
              <div class="price-box">
                <div class="price-row"><span class="price-label">Harian</span><span class="price-value"><?php echo rupiah($motor['harga_hari']); ?></span></div>
                <div class="price-row"><span class="price-label">Mingguan</span><span class="price-value"><?php echo rupiah($motor['harga_minggu']); ?></span></div>
                <div class="price-row"><span class="price-label">Bulanan</span><span class="price-value"><?php echo rupiah($motor['harga_bulan']); ?></span></div>
              </div>
              <div class="motor-specs">
                <span><strong>Mesin:</strong> <?php echo htmlspecialchars($motor['mesin']); ?></span>
                <span><strong>Transmisi:</strong> <?php echo htmlspecialchars($motor['transmisi']); ?></span>
                <span><strong>Status:</strong> <?php echo htmlspecialchars($motor['status']); ?></span>
              </div>
              <a class="btn-primary" href="sewa.php?motor_id=<?php echo (int)$motor['id']; ?>">PESAN SEKARANG</a>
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
