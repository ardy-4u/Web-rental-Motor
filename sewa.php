<?php
require_once 'config/koneksi.php';
$pageTitle = "Pemesanan Motor";

$motorList = [];
if ($koneksi) {
    $result = mysqli_query($koneksi, "SELECT * FROM motor WHERE status = 'Tersedia' ORDER BY id ASC");
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $motorList[] = $row;
        }
    }
}

$selectedMotor = null;
$selectedMotorId = isset($_GET['motor_id']) ? (int)$_GET['motor_id'] : 0;
$prefNama = clean_text($_GET['nama'] ?? '');
$prefPickup = clean_text($_GET['pickup'] ?? '');
$prefDropoff = clean_text($_GET['dropoff'] ?? '');

foreach ($motorList as $motor) {
    if ((int)$motor['id'] === $selectedMotorId) {
        $selectedMotor = $motor;
        break;
    }
}
if (!$selectedMotor && count($motorList) > 0) {
    $selectedMotor = $motorList[0];
    $selectedMotorId = (int)$selectedMotor['id'];
}

$error = '';
$success = '';
$hasilTotal = 0;
$invoiceLink = '';
$bookingCode = '';

function hitung_total(array $motor, string $jenis, int $durasiHari): int {
    if ($durasiHari < 1) {
        $durasiHari = 1;
    }
    if ($jenis === 'minggu') {
        $jumlah = (int)ceil($durasiHari / 7);
        return $jumlah * (int)$motor['harga_minggu'];
    }
    if ($jenis === 'bulan') {
        $jumlah = (int)ceil($durasiHari / 30);
        return $jumlah * (int)$motor['harga_bulan'];
    }
    return $durasiHari * (int)$motor['harga_hari'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$koneksi) {
        $error = 'Koneksi database belum aktif.';
    } else {
        $nama = clean_text($_POST['nama'] ?? '');
        $telepon = clean_text($_POST['telepon'] ?? '');
        $alamat = clean_text($_POST['alamat'] ?? '');
        $catatan = clean_text($_POST['catatan'] ?? '');
        $jenis_sewa = clean_text($_POST['jenis_sewa'] ?? 'hari');
        $pickup = clean_text($_POST['pickup'] ?? '');
        $dropoff = clean_text($_POST['dropoff'] ?? '');
        $motor_id = (int)($_POST['motor_id'] ?? 0);

        $motor = null;
        foreach ($motorList as $item) {
            if ((int)$item['id'] === $motor_id) {
                $motor = $item;
                break;
            }
        }

        if ($nama === '' || $telepon === '' || $alamat === '' || $pickup === '' || $dropoff === '' || !$motor) {
            $error = 'Semua data pemesanan harus diisi.';
        } elseif ($dropoff < $pickup) {
            $error = 'Tanggal drop-off tidak boleh lebih kecil dari pick-up.';
            $selectedMotor = $motor;
        } else {
            $start = new DateTime($pickup);
            $end = new DateTime($dropoff);
            $durasi = (int)$start->diff($end)->days + 1;
            if ($durasi < 1) {
                $durasi = 1;
            }

            $hasilTotal = hitung_total($motor, $jenis_sewa, $durasi);
            $user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
            $invoiceCode = generate_invoice_code();

            if ($user_id === null) {
                $stmt = mysqli_prepare($koneksi, "INSERT INTO reservations (user_id, motor_id, nama_pemesan, telepon, alamat, jenis_sewa, tanggal_mulai, tanggal_selesai, total_harga, catatan, invoice_code) VALUES (NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "issssssiss", $motor_id, $nama, $telepon, $alamat, $jenis_sewa, $pickup, $dropoff, $hasilTotal, $catatan, $invoiceCode);
            } else {
                $stmt = mysqli_prepare($koneksi, "INSERT INTO reservations (user_id, motor_id, nama_pemesan, telepon, alamat, jenis_sewa, tanggal_mulai, tanggal_selesai, total_harga, catatan, invoice_code) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "iissssssiss", $user_id, $motor_id, $nama, $telepon, $alamat, $jenis_sewa, $pickup, $dropoff, $hasilTotal, $catatan, $invoiceCode);
            }

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);

                set_motor_status($koneksi, $motor_id, 'Dipesan');

                $reservationId = mysqli_insert_id($koneksi);
                $success = 'Pesanan berhasil disimpan. Total biaya: ' . rupiah($hasilTotal);
                $bookingCode = $invoiceCode;
                $invoiceLink = 'invoice.php?id=' . $reservationId;
                $selectedMotor = $motor;
            } else {
                $error = 'Pesanan gagal disimpan.';
                mysqli_stmt_close($stmt);
            }
        }
    }
}

if (!$selectedMotor && count($motorList) > 0) {
    $selectedMotor = $motorList[0];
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
    .booking-wrap {
      display: grid;
      grid-template-columns: 1fr 0.9fr;
      gap: 26px;
      align-items: start;
    }
    .booking-box {
      background: #fff;
      border-radius: 18px;
      padding: 24px;
      box-shadow: 0 10px 30px rgba(0,0,0,.08);
      border: 1px solid #eee;
    }
    .booking-box h2 {
      font-size: 30px;
      color: #666;
      margin-bottom: 16px;
    }
    .booking-info {
      background: #fff;
      border-radius: 18px;
      padding: 24px;
      box-shadow: 0 10px 30px rgba(0,0,0,.08);
      border: 1px solid #eee;
      display: grid;
      gap: 14px;
    }
    .booking-info img {
      width: 100%;
      max-height: 280px;
      object-fit: contain;
    }
    .booking-info table {
      width: 100%;
      border-collapse: collapse;
    }
    .booking-info td {
      border: 1px solid #e7e7e7;
      padding: 10px 12px;
      font-size: 14px;
    }
    .booking-info td:first-child {
      width: 40%;
      background: #fafafa;
      font-weight: 600;
    }
    .booking-total {
      font-size: 24px;
      font-weight: 900;
      color: #f5a400;
    }
    .booking-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 14px;
      margin-bottom: 14px;
    }
    .booking-grid .input-group {
      grid-template-columns: 110px 1fr;
    }
    .booking-grid .input-group select,
    .booking-grid .input-group textarea,
    .booking-grid .input-group input {
      width: 100%;
      border: 0;
      outline: none;
      padding: 14px 14px;
      font-size: 15px;
      color: #555;
      background: #fff;
    }
    .booking-grid .input-group.wide {
      grid-column: 1 / -1;
    }
    @media (max-width: 992px) {
      .booking-wrap {
        grid-template-columns: 1fr;
      }
      .booking-grid {
        grid-template-columns: 1fr;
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
    <h2 class="section-title">Form Pemesanan</h2>
    <div class="line center"></div>

    <?php if ($error !== ''): ?>
      <p style="background:#fdecec;border:1px solid #f4b2b2;color:#a33b3b;padding:14px 16px;border-radius:10px;margin-bottom:18px;"><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
      <p style="background:#e7f8ed;border:1px solid #b7e7c4;color:#25643a;padding:14px 16px;border-radius:10px;margin-bottom:18px;"><?php echo htmlspecialchars($success); ?></p>
      <?php if ($invoiceLink !== ''): ?>
        <p style="margin-bottom:18px;"><a class="btn-primary" href="<?php echo htmlspecialchars($invoiceLink); ?>">Lihat Invoice</a></p>
      <?php endif; ?>
    <?php endif; ?>

    <?php if (count($motorList) === 0): ?>
      <div style="background:#fff;padding:18px;border:1px dashed #ddd;border-radius:14px;">Tidak ada motor tersedia saat ini.</div>
    <?php else: ?>
      <div class="booking-wrap">
        <div class="booking-box">
          <h2>Pemesanan Motor</h2>

          <form method="post" action="sewa.php">
            <div class="booking-grid">
              <div class="input-group">
                <span>Nama</span>
                <input type="text" name="nama" value="<?php echo htmlspecialchars($prefNama); ?>" placeholder="Nama lengkap" required>
              </div>
              <div class="input-group">
                <span>Telepon</span>
                <input type="text" name="telepon" placeholder="Nomor telepon" required>
              </div>
              <div class="input-group wide">
                <span>Alamat</span>
                <input type="text" name="alamat" placeholder="Alamat lengkap" required>
              </div>
              <div class="input-group">
                <span>Motor</span>
                <select name="motor_id" required style="border:0;outline:none;padding:14px 14px;font-size:15px;color:#555;background:#fff;">
                  <option value="">Pilih motor</option>
                  <?php foreach ($motorList as $motor): ?>
                    <option value="<?php echo (int)$motor['id']; ?>" <?php echo ((int)$motor['id'] === $selectedMotorId) ? 'selected' : ''; ?>>
                      <?php echo htmlspecialchars($motor['nama']); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="input-group">
                <span>Jenis</span>
                <select name="jenis_sewa" required style="border:0;outline:none;padding:14px 14px;font-size:15px;color:#555;background:#fff;">
                  <option value="hari">Harian</option>
                  <option value="minggu">Mingguan</option>
                  <option value="bulan">Bulanan</option>
                </select>
              </div>
              <div class="input-group">
                <span>Pick-up</span>
                <input type="date" name="pickup" value="<?php echo htmlspecialchars($prefPickup); ?>" required>
              </div>
              <div class="input-group">
                <span>Drop-off</span>
                <input type="date" name="dropoff" value="<?php echo htmlspecialchars($prefDropoff); ?>" required>
              </div>
              <div class="input-group wide">
                <span>Catatan</span>
                <input type="text" name="catatan" placeholder="Contoh: ambil motor jam 9 pagi">
              </div>
            </div>

            <button type="submit" class="btn-primary reserve-btn" id="cekKetersediaan">SIMPAN PESANAN</button>
          </form>
        </div>

        <div class="booking-info">
          <?php if ($selectedMotor): ?>
            <img src="<?php echo htmlspecialchars($selectedMotor['gambar']); ?>" alt="<?php echo htmlspecialchars($selectedMotor['nama']); ?>">
            <div class="booking-total"><?php echo htmlspecialchars($selectedMotor['nama']); ?></div>
            <table>
              <tr><td>Harga / hari</td><td><?php echo rupiah($selectedMotor['harga_hari']); ?></td></tr>
              <tr><td>Harga / minggu</td><td><?php echo rupiah($selectedMotor['harga_minggu']); ?></td></tr>
              <tr><td>Harga / bulan</td><td><?php echo rupiah($selectedMotor['harga_bulan']); ?></td></tr>
              <tr><td>Status</td><td><?php echo htmlspecialchars($selectedMotor['status']); ?></td></tr>
            </table>
          <?php else: ?>
            <p>Data motor belum tersedia.</p>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<script src="assets/js/script.js"></script>
</body>
</html>
