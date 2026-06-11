-- =============================================
-- SI PERPUS - SMKN 21 JAKARTA
-- Database Setup
-- =============================================

CREATE DATABASE IF NOT EXISTS si_perpus CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE si_perpus;

-- Tabel users (member + admin)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_lengkap VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    no_hp VARCHAR(20),
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','user') DEFAULT 'user',
    status ENUM('aktif','nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel buku
CREATE TABLE IF NOT EXISTS buku (
    id INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(200) NOT NULL,
    penulis VARCHAR(100) NOT NULL,
    kategori VARCHAR(50),
    stok INT DEFAULT 0,
    cover VARCHAR(255),
    status ENUM('aktif','nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel peminjaman
CREATE TABLE IF NOT EXISTS peminjaman (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    buku_id INT NOT NULL,
    tanggal_pinjam DATE NOT NULL,
    tanggal_jatuh_tempo DATE NOT NULL,
    tanggal_kembali DATE NULL,
    status ENUM('dipinjam','dikembalikan','terlambat') DEFAULT 'dipinjam',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (buku_id) REFERENCES buku(id)
);

-- Tabel denda
CREATE TABLE IF NOT EXISTS denda (
    id INT AUTO_INCREMENT PRIMARY KEY,
    peminjaman_id INT NOT NULL,
    user_id INT NOT NULL,
    hari_terlambat INT DEFAULT 0,
    jumlah_denda DECIMAL(10,2) DEFAULT 0,
    status ENUM('menunggu','lunas') DEFAULT 'menunggu',
    tanggal_bayar DATE NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (peminjaman_id) REFERENCES peminjaman(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- =============================================
-- DATA AWAL
-- =============================================

-- Admin default (password: admin123)
INSERT INTO users (nama_lengkap, username, email, no_hp, password, role, status) VALUES
('Administrator', 'admin', 'admin@siperpus.com', '081234567890', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'aktif');

-- User contoh (password: user123)
INSERT INTO users (nama_lengkap, username, email, no_hp, password, role, status) VALUES
('Rena Safitri', 'rena', 'rena@gmail.com', '987654321', '$2y$10$TKh8H1.PefBhy8y5QDuJMumxTXYLIKmY3XSSmpnlm8hK.mTuMQsim', 'user', 'aktif'),
('Pia Rahayu', 'pia', 'pia@gmail.com', '1234567789', '$2y$10$TKh8H1.PefBhy8y5QDuJMumxTXYLIKmY3XSSmpnlm8hK.mTuMQsim', 'user', 'nonaktif'),
('Mipan Surya', 'mipan', 'ppp@gmail.com', '1234567789', '$2y$10$TKh8H1.PefBhy8y5QDuJMumxTXYLIKmY3XSSmpnlm8hK.mTuMQsim', 'user', 'nonaktif');

-- Buku contoh
INSERT INTO buku (judul, penulis, kategori, stok, status) VALUES
('Pulang', 'Tere Liye', 'fiksi', 2, 'aktif'),
('Bulan', 'Tere Liye', 'fiksi', 2, 'nonaktif'),
('Laskar Pelangi', 'Andrea Hirata', 'fiksi', 1, 'aktif'),
('Bumi', 'Tere Liye', 'fiksi', 3, 'aktif'),
('Hello Cello', 'Mas Alim', 'fiksi', 2, 'aktif');

-- Peminjaman contoh
INSERT INTO peminjaman (user_id, buku_id, tanggal_pinjam, tanggal_jatuh_tempo, status) VALUES
(2, 3, '2026-05-27', '2026-06-04', 'terlambat'),
(3, 4, '2026-06-02', '2026-06-12', 'dipinjam'),
(4, 5, '2026-05-27', '2026-06-07', 'dikembalikan');

-- Denda contoh
INSERT INTO denda (peminjaman_id, user_id, hari_terlambat, jumlah_denda, status) VALUES
(1, 2, 7, 14000, 'menunggu');
