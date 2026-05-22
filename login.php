<?php
require_once 'config/koneksi.php';
$pageTitle = "Login - Rental Motor";

$error = '';
$success = '';

if (isset($_GET['daftar']) && $_GET['daftar'] === 'sukses') {
    $success = 'Pendaftaran berhasil. Silakan login.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$koneksi) {
        $error = 'Koneksi database belum aktif.';
    } else {
        $email = clean_text($_POST['email'] ?? '');
        $password = (string)($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            $error = 'Email dan password harus diisi.';
        } else {
            $stmt = mysqli_prepare($koneksi, "SELECT id, nama_lengkap, password, role FROM users WHERE email = ?");
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user = $result ? mysqli_fetch_assoc($result) : null;
            mysqli_stmt_close($stmt);

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                $_SESSION['role'] = $user['role'];

                if ($user['role'] === 'admin') {
                    header('Location: admin/index.php');
                } else {
                    header('Location: index.php');
                }
                exit;
            } else {
                $error = 'Email atau password salah.';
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
      font-size: 42px;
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
        <a href="login.php" class="active-link">Login</a>
    </nav>
  </div>
</header>

<section class="auth-section">
  <div class="auth-box">
    <h1>LOGIN</h1>

    <?php if ($success !== ''): ?>
      <p style="background:#e7f8ed;border:1px solid #b7e7c4;color:#25643a;padding:12px 14px;border-radius:10px;margin-bottom:18px;"><?php echo htmlspecialchars($success); ?></p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
      <p style="background:#fdecec;border:1px solid #f4b2b2;color:#a33b3b;padding:12px 14px;border-radius:10px;margin-bottom:18px;"><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <form method="post" action="login.php">
      <div class="auth-input">
        <label>Email</label>
        <input type="email" name="email" placeholder="Masukkan email" required>
      </div>

      <div class="auth-input">
        <label>Password</label>
        <input type="password" name="password" placeholder="Masukkan password" required>
      </div>

      <button type="submit" class="btn-primary auth-btn">LOGIN</button>
    </form>

    <div class="auth-bottom">
      Belum punya akun?
      <a href="register.php">Daftar Sekarang</a>
    </div>
  </div>
</section>

<script src="assets/js/script.js"></script>
</body>
</html>
