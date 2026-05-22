<?php
require_once '../config/koneksi.php';
require_admin();

$pageTitle = "Kelola Booking";

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reservationId = (int)($_POST['reservation_id'] ?? 0);
    $status = clean_text($_POST['status'] ?? 'Menunggu');
    $statusBayar = clean_text($_POST['status_bayar'] ?? 'Belum Bayar');

    $allowedStatus = ['Menunggu', 'Dikonfirmasi', 'Dibatalkan', 'Selesai'];
    $allowedBayar = ['Belum Bayar', 'Menunggu Verifikasi', 'Lunas', 'Ditolak'];

    if ($reservationId <= 0 || !in_array($status, $allowedStatus, true) || !in_array($statusBayar, $allowedBayar, true)) {
        $error = 'Data tidak valid.';
    } else {
        $stmt = mysqli_prepare($koneksi, "SELECT motor_id FROM reservations WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $reservationId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $reservation = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($stmt);

        if (!$reservation) {
            $error = 'Booking tidak ditemukan.';
        } else {
            $stmt = mysqli_prepare($koneksi, "UPDATE reservations SET status = ?, status_bayar = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ssi", $status, $statusBayar, $reservationId);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);

                if ($status === 'Selesai' || $status === 'Dibatalkan') {
                    refresh_motor_status($koneksi, (int)$reservation['motor_id']);
                } elseif ($status === 'Dikonfirmasi' || $status === 'Menunggu') {
                    set_motor_status($koneksi, (int)$reservation['motor_id'], 'Dipesan');
                }

                if ($statusBayar === 'Lunas' && $status !== 'Dibatalkan') {
                    set_motor_status($koneksi, (int)$reservation['motor_id'], 'Disewa');
                }

                $success = 'Data booking berhasil diperbarui.';
            } else {
                $error = 'Gagal memperbarui data booking.';
                mysqli_stmt_close($stmt);
            }
        }
    }
}

$rows = [];
$result = mysqli_query($koneksi, "SELECT r.*, m.nama AS motor_nama, m.gambar AS motor_gambar, u.nama_lengkap AS user_nama FROM reservations r INNER JOIN motor m ON m.id = r.motor_id LEFT JOIN users u ON u.id = r.user_id ORDER BY r.created_at DESC");
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($pageTitle); ?></title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <style>
    .panel {
      background: #fff;
      border-radius: 16px;
      padding: 18px;
      border: 1px solid #eee;
      box-shadow: 0 10px 20px rgba(0,0,0,.06);
      overflow-x: auto;
    }
    .admin-table {
      width: 100%;
      border-collapse: collapse;
      min-width: 1000px;
    }
    .admin-table th, .admin-table td {
      border-bottom: 1px solid #eee;
      padding: 12px 10px;
      text-align: left;
      vertical-align: top;
      font-size: 14px;
    }
    .admin-nav {
      display: flex;
      gap: 10px;
      flex-wrap: wrap;
      margin-bottom: 18px;
    }
    .admin-nav a {
      padding: 10px 14px;
      border-radius: 12px;
      background: #f7f7f7;
      border: 1px solid #e9e9e9;
    }
    .mini {
      width: 100px;
      border-radius: 10px;
    }
    select, button {
      padding: 8px 10px;
      border-radius: 10px;
      border: 1px solid #ddd;
      background: #fff;
    }
  </style>
</head>
<body>
<section class="section white-section">
  <div class="container">
    <div class="admin-nav">
      <a href="index.php">Dashboard</a>
      <a href="reservations.php" class="active-link">Booking</a>
      <a href="motor.php">Motor</a>
      <a href="../riwayat.php">Riwayat User</a>
      <a href="../logout.php">Logout</a>
    </div>

    <h2 class="section-title">Kelola Booking</h2>
    <div class="line center"></div>

    <?php if ($success !== ''): ?>
      <p style="background:#e7f8ed;border:1px solid #b7e7c4;color:#25643a;padding:14px 16px;border-radius:10px;margin-bottom:18px;"><?php echo htmlspecialchars($success); ?></p>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
      <p style="background:#fdecec;border:1px solid #f4b2b2;color:#a33b3b;padding:14px 16px;border-radius:10px;margin-bottom:18px;"><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <div class="panel">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Invoice</th>
            <th>User</th>
            <th>Pemesan</th>
            <th>Motor</th>
            <th>Periode</th>
            <th>Total</th>
            <th>Bukti</th>
            <th>Status</th>
            <th>Status Bayar</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $row): ?>
            <tr>
              <td><?php echo htmlspecialchars($row['invoice_code']); ?></td>
              <td><?php echo htmlspecialchars($row['user_nama'] ?: '-'); ?></td>
              <td><?php echo htmlspecialchars($row['nama_pemesan']); ?></td>
              <td><?php echo htmlspecialchars($row['motor_nama']); ?></td>
              <td><?php echo htmlspecialchars($row['tanggal_mulai']); ?> s/d <?php echo htmlspecialchars($row['tanggal_selesai']); ?></td>
              <td><?php echo rupiah($row['total_harga']); ?></td>
              <td>
                <?php if ($row['bukti_bayar']): ?>
                  <a href="../<?php echo htmlspecialchars($row['bukti_bayar']); ?>" target="_blank">Lihat</a>
                <?php else: ?>
                  -
                <?php endif; ?>
              </td>
              <td><?php echo htmlspecialchars($row['status']); ?></td>
              <td><?php echo htmlspecialchars($row['status_bayar']); ?></td>
              <td>
                <form method="post" action="reservations.php" style="display:grid;gap:8px;min-width:180px;">
                  <input type="hidden" name="reservation_id" value="<?php echo (int)$row['id']; ?>">
                  <select name="status">
                    <?php foreach (['Menunggu','Dikonfirmasi','Dibatalkan','Selesai'] as $st): ?>
                      <option value="<?php echo $st; ?>" <?php echo ($row['status'] === $st) ? 'selected' : ''; ?>><?php echo $st; ?></option>
                    <?php endforeach; ?>
                  </select>
                  <select name="status_bayar">
                    <?php foreach (['Belum Bayar','Menunggu Verifikasi','Lunas','Ditolak'] as $st): ?>
                      <option value="<?php echo $st; ?>" <?php echo ($row['status_bayar'] === $st) ? 'selected' : ''; ?>><?php echo $st; ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" class="btn-primary">Simpan</button>
                  <a class="btn-primary" href="../invoice.php?id=<?php echo (int)$row['id']; ?>">Invoice</a>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
</body>
</html>
