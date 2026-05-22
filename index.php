<?php
require_once 'config/koneksi.php';

$motorList = [];
if ($koneksi) {
    $result = mysqli_query($koneksi, "SELECT * FROM motor WHERE status = 'Tersedia' ORDER BY id ASC");
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $motorList[] = $row;
        }
    }
}

$contact_success = '';
$contact_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_kontak'])) {
    if (!$koneksi) {
        $contact_error = 'Koneksi database belum aktif.';
    } else {
        $nama_depan = clean_text($_POST['nama_depan'] ?? '');
        $nama_belakang = clean_text($_POST['nama_belakang'] ?? '');
        $telepon = clean_text($_POST['telepon'] ?? '');
        $email = clean_text($_POST['email'] ?? '');
        $pesan = clean_text($_POST['pesan'] ?? '');

        if ($nama_depan === '' || $nama_belakang === '' || $telepon === '' || $email === '' || $pesan === '') {
            $contact_error = 'Semua kolom pesan harus diisi.';
        } else {
            $stmt = mysqli_prepare($koneksi, "INSERT INTO messages (nama_depan, nama_belakang, telepon, email, pesan) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "sssss", $nama_depan, $nama_belakang, $telepon, $email, $pesan);
            if (mysqli_stmt_execute($stmt)) {
                $contact_success = 'Pesan berhasil dikirim. Terima kasih sudah menghubungi kami.';
            } else {
                $contact_error = 'Pesan gagal dikirim.';
            }
            mysqli_stmt_close($stmt);
        }
    }
}

$pageTitle = "Rent-a-Motor Malang";
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo htmlspecialchars($pageTitle); ?></title>
  <link rel="stylesheet" href="assets/css/style.css" />
  <style>
    .motor-quick-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 18px;
      margin-top: 22px;
    }
    .motor-quick-card {
      background: #fff;
      border-radius: 16px;
      padding: 16px;
      box-shadow: 0 10px 24px rgba(0,0,0,.08);
      border: 1px solid #eee;
      display: grid;
      gap: 10px;
    }
    .motor-quick-card img {
      width: 100%;
      height: 180px;
      object-fit: contain;
    }
    .badge {
      display: inline-block;
      padding: 6px 10px;
      border-radius: 999px;
      background: #f7b500;
      color: #fff;
      font-size: 13px;
      font-weight: 700;
      width: fit-content;
    }
    .section-note {
      text-align: center;
      margin-top: 10px;
      color: #777;
    }
  </style>
</head>
<body>

<header class="navbar">
  <div class="container nav-content">
    <a href="index.php" class="brand">
      <img src="assets/img/logo.png" alt="Logo" class="brand-logo" style="width: 80px; height: 80px; margin-right: 10px;" />
    </a>

    <button class="menu-toggle" id="menuToggle">☰</button>

    <nav class="nav-menu" id="navMenu">
      <a href="index.php" class="active-link">Beranda</a>
      <a href="harga.php">Daftar Harga</a>
      <a href="#pesan">Pesan Motor</a>
      <a href="#kontak">Kontak</a>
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

<section class="hero">
  <div class="container hero-grid harga-hero">

    <div class="reservation-card">
      <h2>RESERVASI</h2>
      <div class="line"></div>

      <form class="reserve-form" id="reservationForm" action="sewa.php" method="get">
        <div class="input-group">
          <span>Nama</span>
          <input type="text" name="nama" placeholder="Nama lengkap" required>
        </div>

        <div class="input-group">
          <span>Motor</span>
          <select name="motor_id" required style="border:0;outline:none;padding:14px 14px;font-size:15px;color:#555;background:#fff;">
            <option value="">Pilih motor</option>
            <?php foreach ($motorList as $motor): ?>
              <option value="<?php echo (int)$motor['id']; ?>"><?php echo htmlspecialchars($motor['nama']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="input-group">
          <span>Pick-up</span>
          <input type="date" name="pickup" required>
        </div>

        <div class="input-group">
          <span>Drop-off</span>
          <input type="date" name="dropoff" required>
        </div>

        <button type="submit" class="btn-primary" id="cekKetersediaan">LANJUTKAN PESANAN</button>
      </form>
    </div>

    <div class="hero-info">
      <h1>DAFTAR MOTOR DAN HARGA</h1>
      <p>
        Pilih motor sesuai kebutuhanmu. Ada pilihan harian,
        nyaman, dan siap dipakai jalan jauh.
      </p>
      <div class="hero-image-wrap">
        <img src="assets/img/motor.png" alt="Motor" class="hero-image" />
      </div>
    </div>

  </div>
</section>

<section class="section white-section" id="pesan">
  <div class="container">
    <h2 class="section-title">Motor Tersedia</h2>
    <div class="line center"></div>
    <?php if (count($motorList) === 0): ?>
      <p class="section-note">Semua motor sedang dibooking atau belum ada data motor tersedia.</p>
    <?php else: ?>
      <div class="motor-quick-grid">
        <?php foreach ($motorList as $motor): ?>
          <div class="motor-quick-card">
            <img src="<?php echo htmlspecialchars($motor['gambar']); ?>" alt="<?php echo htmlspecialchars($motor['nama']); ?>">
            <span class="badge"><?php echo htmlspecialchars($motor['status']); ?></span>
            <h3><?php echo htmlspecialchars($motor['nama']); ?></h3>
            <p><?php echo rupiah($motor['harga_hari']); ?> / hari</p>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="section" id="kontak">
  <div class="container">
    <h2 class="section-title">Kontak Kami</h2>
    <div class="line center"></div>

    <?php if ($contact_success !== ''): ?>
      <p style="background:#e7f8ed;border:1px solid #b7e7c4;color:#25643a;padding:14px 16px;border-radius:10px;margin-bottom:18px;"><?php echo htmlspecialchars($contact_success); ?></p>
    <?php endif; ?>

    <?php if ($contact_error !== ''): ?>
      <p style="background:#fdecec;border:1px solid #f4b2b2;color:#a33b3b;padding:14px 16px;border-radius:10px;margin-bottom:18px;"><?php echo htmlspecialchars($contact_error); ?></p>
    <?php endif; ?>

    <div class="contact-grid">
      <form class="contact-form" method="post" action="index.php">
        <div class="form-row">
          <input type="text" name="nama_depan" placeholder="Nama Depan" required>
          <input type="text" name="nama_belakang" placeholder="Nama Belakang" required>
        </div>
        <div class="form-row">
          <input type="text" name="telepon" placeholder="Telephone" required>
          <input type="email" name="email" placeholder="Email" required>
        </div>
        <textarea name="pesan" placeholder="Pesan" required></textarea>
        <button class="btn-primary" type="submit" name="submit_kontak">KIRIM PESAN</button>
      </form>

      <div class="contact-side">
        <div class="care-box">
          <img src="assets/img/cs.png" alt="Customer Care">
          <div>
            <h3>Customer Care</h3>
            <p><strong>Phone:</strong> +6285604909049</p>
            <p><strong>Email:</strong> care@rentalmotorutm.net</p>
          </div>
        </div>

        <div class="social-box">
          <h3>Social Media</h3>
          <a href="#">Facebook</a>
          <a href="#">Instagram</a>
          <a href="#">Twitter</a>
        </div>
      </div>
    </div>
  </div>
</section>

<footer class="footer">
  <div class="container">
    <div class="footer-links">
      <a href="#kontak">Kontak</a>
      <a href="login.php">Login</a>
      <a href="register.php">Daftar</a>
      <?php if (is_logged_in()): ?>
        <a href="riwayat.php">Riwayat</a>
      <?php endif; ?>
    </div>
    <p>©2026 Rent A Motor | Rental Motor UTM</p>
  </div>
</footer>

<script src="assets/js/script.js"></script>
</body>
</html>
