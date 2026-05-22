<?php
require_once '../config/koneksi.php';
require_admin();

$pageTitle = "Dashboard Admin";

function fetch_count($koneksi, $sql) {
    $result = mysqli_query($koneksi, $sql);
    $row = $result ? mysqli_fetch_assoc($result) : ['total' => 0];
    return (int)($row['total'] ?? 0);
}

$totalUsers = fetch_count($koneksi, "SELECT COUNT(*) AS total FROM users WHERE role = 'user'");
$totalBooking = fetch_count($koneksi, "SELECT COUNT(*) AS total FROM reservations");
$totalPending = fetch_count($koneksi, "SELECT COUNT(*) AS total FROM reservations WHERE status = 'Menunggu'");
$totalPaid = fetch_count($koneksi, "SELECT COUNT(*) AS total FROM reservations WHERE status_bayar = 'Lunas'");

$latest = [];
$result = mysqli_query($koneksi, "SELECT r.*, m.nama AS motor_nama FROM reservations r INNER JOIN motor m ON m.id = r.motor_id ORDER BY r.created_at DESC LIMIT 8");
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $latest[] = $row;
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
    .admin-wrap {
      display: grid;
      gap: 20px;
    }
    .admin-top {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 16px;
    }
    .stat {
      background: #fff;
      border-radius: 16px;
      padding: 18px;
      border: 1px solid #eee;
      box-shadow: 0 10px 20px rgba(0,0,0,.06);
    }
    .stat h3 {
      font-size: 14px;
      color: #777;
      margin-bottom: 10px;
    }
    .stat .num {
      font-size: 34px;
      font-weight: 900;
      color: #f5a400;
    }
    .panel {
      background: #fff;
      border-radius: 16px;
      padding: 18px;
      border: 1px solid #eee;
      box-shadow: 0 10px 20px rgba(0,0,0,.06);
    }
    .admin-table {
      width: 100%;
      border-collapse: collapse;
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
    .live-indicator {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      font-size: 13px;
      color: #666;
    }
    .dot {
      width: 10px;
      height: 10px;
      border-radius: 50%;
      background: #2eae66;
      display: inline-block;
    }
    @media (max-width: 992px) {
      .admin-top { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 640px) {
      .admin-top { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>

<section class="section white-section">
  <div class="container admin-wrap">
    <div class="admin-nav">
      <a href="index.php" class="active-link">Dashboard</a>
      <a href="reservations.php">Booking</a>
      <a href="motor.php">Motor</a>
      <a href="../riwayat.php">Riwayat User</a>
      <a href="../logout.php">Logout</a>
    </div>

    <div class="live-indicator"><span class="dot"></span> Dashboard realtime dengan auto-refresh</div>

    <div class="admin-top">
      <div class="stat"><h3>User Aktif</h3><div class="num" id="statUsers"><?php echo $totalUsers; ?></div></div>
      <div class="stat"><h3>Total Booking</h3><div class="num" id="statBooking"><?php echo $totalBooking; ?></div></div>
      <div class="stat"><h3>Menunggu</h3><div class="num" id="statPending"><?php echo $totalPending; ?></div></div>
      <div class="stat"><h3>Lunas</h3><div class="num" id="statPaid"><?php echo $totalPaid; ?></div></div>
    </div>

    <div class="panel">
      <h2 style="margin-bottom:14px;color:#666;">Booking Terbaru</h2>
      <table class="admin-table">
        <thead>
          <tr>
            <th>Invoice</th>
            <th>Pemesan</th>
            <th>Motor</th>
            <th>Status</th>
            <th>Status Bayar</th>
            <th>Total</th>
            <th>Tanggal</th>
          </tr>
        </thead>
        <tbody id="latestBody">
          <?php foreach ($latest as $row): ?>
          <tr>
            <td><?php echo htmlspecialchars($row['invoice_code']); ?></td>
            <td><?php echo htmlspecialchars($row['nama_pemesan']); ?></td>
            <td><?php echo htmlspecialchars($row['motor_nama']); ?></td>
            <td><?php echo htmlspecialchars($row['status']); ?></td>
            <td><?php echo htmlspecialchars($row['status_bayar']); ?></td>
            <td><?php echo rupiah($row['total_harga']); ?></td>
            <td><?php echo htmlspecialchars($row['created_at']); ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<script>
async function refreshDashboard() {
  try {
    const res = await fetch('dashboard_data.php', { cache: 'no-store' });
    const data = await res.json();

    document.getElementById('statUsers').textContent = data.counts.users;
    document.getElementById('statBooking').textContent = data.counts.booking;
    document.getElementById('statPending').textContent = data.counts.pending;
    document.getElementById('statPaid').textContent = data.counts.paid;

    const tbody = document.getElementById('latestBody');
    tbody.innerHTML = '';
    data.latest.forEach((row) => {
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td>${row.invoice_code}</td>
        <td>${row.nama_pemesan}</td>
        <td>${row.motor_nama}</td>
        <td>${row.status}</td>
        <td>${row.status_bayar}</td>
        <td>${row.total_harga}</td>
        <td>${row.created_at}</td>
      `;
      tbody.appendChild(tr);
    });
  } catch (e) {}
}
setInterval(refreshDashboard, 10000);
</script>

</body>
</html>
