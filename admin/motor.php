<?php
require_once '../config/koneksi.php';
require_admin();

$pageTitle = "Kelola Motor";
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $motorId = (int)($_POST['motor_id'] ?? 0);
    $status = clean_text($_POST['status'] ?? 'Tersedia');
    $allowed = ['Tersedia', 'Dipesan', 'Disewa', 'Perawatan'];

    if ($motorId <= 0 || !in_array($status, $allowed, true)) {
        $error = 'Data tidak valid.';
    } else {
        $stmt = mysqli_prepare($koneksi, "UPDATE motor SET status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $status, $motorId);
        if (mysqli_stmt_execute($stmt)) {
            $success = 'Status motor berhasil diperbarui.';
        } else {
            $error = 'Gagal memperbarui motor.';
        }
        mysqli_stmt_close($stmt);
    }
}

$rows = [];
$result = mysqli_query($koneksi, "SELECT * FROM motor ORDER BY id ASC");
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
    .motor-grid {
      display: grid;
      gap: 14px;
    }
    .motor-item {
      display: grid;
      grid-template-columns: 110px 1fr auto;
      gap: 14px;
      align-items: center;
      background: #fff;
      border: 1px solid #eee;
      border-radius: 16px;
      padding: 14px;
      box-shadow: 0 10px 20px rgba(0,0,0,.06);
    }
    .motor-item img {
      width: 110px;
      height: 110px;
      object-fit: contain;
      background: #fafafa;
      border-radius: 12px;
    }
    select {
      padding: 10px;
      border-radius: 10px;
      border: 1px solid #ddd;
      background: #fff;
    }
    @media (max-width: 800px) {
      .motor-item { grid-template-columns: 1fr; }
      .motor-item img { width: 100%; height: 180px; }
    }
  </style>
</head>
<body>
<section class="section white-section">
  <div class="container">
    <div class="admin-nav">
      <a href="index.php">Dashboard</a>
      <a href="reservations.php">Booking</a>
      <a href="motor.php" class="active-link">Motor</a>
      <a href="../riwayat.php">Riwayat User</a>
      <a href="../logout.php">Logout</a>
    </div>

    <h2 class="section-title">Kelola Status Motor</h2>
    <div class="line center"></div>

    <?php if ($success !== ''): ?>
      <p style="background:#e7f8ed;border:1px solid #b7e7c4;color:#25643a;padding:14px 16px;border-radius:10px;margin-bottom:18px;"><?php echo htmlspecialchars($success); ?></p>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
      <p style="background:#fdecec;border:1px solid #f4b2b2;color:#a33b3b;padding:14px 16px;border-radius:10px;margin-bottom:18px;"><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <div class="motor-grid">
      <?php foreach ($rows as $row): ?>
        <div class="motor-item">
          <img src="../<?php echo htmlspecialchars($row['gambar']); ?>" alt="<?php echo htmlspecialchars($row['nama']); ?>">
          <div>
            <h3 style="margin-bottom:8px;color:#555;"><?php echo htmlspecialchars($row['nama']); ?></h3>
            <p>Harga / hari: <?php echo rupiah($row['harga_hari']); ?></p>
            <p>Status sekarang: <strong><?php echo htmlspecialchars($row['status']); ?></strong></p>
          </div>
          <form method="post" action="motor.php" style="display:grid;gap:8px;min-width:180px;">
            <input type="hidden" name="motor_id" value="<?php echo (int)$row['id']; ?>">
            <select name="status">
              <?php foreach (['Tersedia','Dipesan','Disewa','Perawatan'] as $st): ?>
                <option value="<?php echo $st; ?>" <?php echo ($row['status'] === $st) ? 'selected' : ''; ?>><?php echo $st; ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="btn-primary">Simpan</button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
</body>
</html>
