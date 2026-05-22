<?php
require_once 'config/koneksi.php';
$pageTitle = "Daftar - Rental Motor";

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$koneksi) {
        $error = 'Koneksi database belum aktif.';
    } else {
        $nama_lengkap = clean_text($_POST['nama_lengkap'] ?? '');
        $email = clean_text($_POST['email'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $konfirmasi = (string)($_POST['konfirmasi_password'] ?? '');

        if ($nama_lengkap === '' || $email === '' || $password === '' || $konfirmasi === '') {
            $error = 'Semua kolom harus diisi.';
        } elseif ($password !== $konfirmasi) {
            $error = 'Konfirmasi password tidak sama.';
        } else {
            $stmt = mysqli_prepare($koneksi, "SELECT id FROM users WHERE email = ?");
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $exists = $result ? mysqli_fetch_assoc($result) : null;
            mysqli_stmt_close($stmt);

            if ($exists) {
                $error = 'Email sudah terdaftar.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare($koneksi, "INSERT INTO users (nama_lengkap, email, password, role) VALUES (?, ?, ?, 'user')");
                mysqli_stmt_bind_param($stmt, "sss", $nama_lengkap, $email, $hash);

                if (mysqli_stmt_execute($stmt)) {
                    header('Location: login.php?daftar=sukses');
                    exit;
                } else {
                    $error = 'Registrasi gagal.';
                }
                mysqli_stmt_close($stmt);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo $pageTitle; ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    .auth-section {
      min-height: calc(100vh - 78px);
      display: grid;
      place-items: center;
      padding: 40px 0;
      background: linear-gradient(180deg, #f7b500 0%, #fff 55%);
    }
    .auth-box {
      width: min(460px, 92%);
      background: #fff;
      border-radius: 20px;
      padding: 34px 28px;
      box-shadow: 0 18px 30px rgba(0,0,0,.12);
    }
    .auth-box h1 {
      text-align: center;
      font-size: 36px;
      color: #666;
      margin-bottom: 20px;
      font-weight: 900;
    }
    .auth-input {
      display: grid;
      gap: 8px;
      margin-bottom: 16px;
    }
    .auth-input label {
      font-weight: 700;
      color: #666;
    }
    .auth-input input {
      width: 100%;
      border: 1px solid #e4e4e4;
      border-radius: 12px;
      padding: 14px 16px;
      font-size: 15px;
      outline: none;
      background: #fff;
    }
    .auth-btn {
      width: 100%;
      margin-top: 6px;
    }
    .auth-bottom {
      text-align: center;
      margin-top: 18px;
      color: #777;
    }
    .auth-bottom a {
      color: #f5a400;
      font-weight: 700;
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
        <a href="login.php">Login</a>
    </nav>
  </div>
</header>

<section class="auth-section">
  <div class="auth-box">
    <h1>DAFTAR AKUN</h1>

    <?php if ($error !== ''): ?>
      <p style="background:#fdecec;border:1px solid #f4b2b2;color:#a33b3b;padding:12px 14px;border-radius:10px;margin-bottom:18px;"><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <form method="post" action="register.php">
      <div class="auth-input">
        <label>Nama Lengkap</label>
        <input type="text" name="nama_lengkap" placeholder="Masukkan nama lengkap" required>
      </div>

      <div class="auth-input">
        <label>Email</label>
        <input type="email" name="email" placeholder="Masukkan email" required>
      </div>

      <div class="auth-input">
        <label>Password</label>
        <input type="password" name="password" placeholder="Masukkan password" required>
      </div>

      <div class="auth-input">
        <label>Konfirmasi Password</label>
        <input type="password" name="konfirmasi_password" placeholder="Konfirmasi password" required>
      </div>

      <button type="submit" class="btn-primary auth-btn">DAFTAR</button>
    </form>

    <div class="auth-bottom">
      Sudah punya akun?
      <a href="login.php">Login</a>
    </div>
  </div>
</section>

<script src="assets/js/script.js"></script>
</body>
</html>
