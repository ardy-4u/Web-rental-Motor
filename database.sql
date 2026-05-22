CREATE DATABASE IF NOT EXISTS rpl_n
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE rpl_n;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_lengkap VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS motor (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  gambar VARCHAR(255) NOT NULL,
  harga_hari INT NOT NULL,
  harga_minggu INT NOT NULL,
  harga_bulan INT NOT NULL,
  mesin VARCHAR(50) NOT NULL,
  transmisi VARCHAR(50) NOT NULL,
  bbm VARCHAR(50) NOT NULL,
  helm VARCHAR(50) NOT NULL,
  jas_hujan VARCHAR(50) NOT NULL,
  status ENUM('Tersedia','Dipesan','Disewa','Perawatan') NOT NULL DEFAULT 'Tersedia'
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reservations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  motor_id INT NOT NULL,
  nama_pemesan VARCHAR(100) NOT NULL,
  telepon VARCHAR(25) NOT NULL,
  alamat TEXT NOT NULL,
  jenis_sewa ENUM('hari','minggu','bulan') NOT NULL,
  tanggal_mulai DATE NOT NULL,
  tanggal_selesai DATE NOT NULL,
  total_harga INT NOT NULL,
  catatan TEXT NULL,
  status ENUM('Menunggu','Dikonfirmasi','Dibatalkan','Selesai') NOT NULL DEFAULT 'Menunggu',
  status_bayar ENUM('Belum Bayar','Menunggu Verifikasi','Lunas','Ditolak') NOT NULL DEFAULT 'Belum Bayar',
  bukti_bayar VARCHAR(255) NULL,
  invoice_code VARCHAR(40) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_reservation_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE SET NULL
    ON UPDATE CASCADE,
  CONSTRAINT fk_reservation_motor
    FOREIGN KEY (motor_id) REFERENCES motor(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_depan VARCHAR(60) NOT NULL,
  nama_belakang VARCHAR(60) NOT NULL,
  telepon VARCHAR(25) NOT NULL,
  email VARCHAR(100) NOT NULL,
  pesan TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO motor (nama, gambar, harga_hari, harga_minggu, harga_bulan, mesin, transmisi, bbm, helm, jas_hujan, status) VALUES
('Honda Vario 125', 'assets/img/v125.png', 95000, 600000, 2400000, '125 cc', 'Automatic', 'Bensin', '2 buah', '1 set', 'Tersedia'),
('Yamaha NMAX', 'assets/img/nmax.png', 125000, 800000, 3200000, '155 cc', 'Automatic', 'Bensin', '2 buah', '1 set', 'Tersedia'),
('Honda Beat', 'assets/img/beat.png', 75000, 450000, 1800000, '110 cc', 'Automatic', 'Bensin', '2 buah', '1 set', 'Tersedia'),
('Honda Mio', 'assets/img/mio.png', 85000, 550000, 2100000, '110 cc', 'Automatic', 'Bensin', '2 buah', '1 set', 'Tersedia'),
('Yamaha Aerox', 'assets/img/aerox.png', 125000, 800000, 3200000, '155 cc', 'Automatic', 'Bensin', '2 buah', '1 set', 'Tersedia'),
('Vario 150', 'assets/img/v150.png', 110000, 700000, 2800000, '150 cc', 'Automatic', 'Bensin', '2 buah', '1 set', 'Tersedia');

INSERT INTO users (nama_lengkap, email, password, role) VALUES
('Administrator', 'admin@rentalmotor.test', '$2y$12$0HrQbEsTOiRIuqfmTfE0SOsWnc6cce/yrehfJ5yGbvS9IxctCP/Na', 'admin');
