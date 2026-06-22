CREATE DATABASE IF NOT EXISTS `db_perpustakaan_cibinong`;
USE `db_perpustakaan_cibinong`;

-- Drop tables if exist
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `attendance`;
DROP TABLE IF EXISTS `fines`;
DROP TABLE IF EXISTS `borrowing`;
DROP TABLE IF EXISTS `books`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- Table usersz
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `nama_lengkap` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NULL,
    `no_telp` VARCHAR(20) NULL,
    `alamat` TEXT NULL,
    `role` ENUM('admin', 'petugas', 'pengunjung') NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table books
CREATE TABLE IF NOT EXISTS `books` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `judul` VARCHAR(255) NOT NULL,
    `pengarang` VARCHAR(100) NOT NULL,
    `penerbit` VARCHAR(100) NOT NULL,
    `tahun_terbit` INT NOT NULL,
    `isbn` VARCHAR(50) NULL,
    `jumlah_salinan` INT NOT NULL DEFAULT 1,
    `deskripsi` TEXT NULL,
    `cover` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table borrowing (peminjaman)
CREATE TABLE IF NOT EXISTS `borrowing` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `book_id` INT NOT NULL,
    `tanggal_pinjam` DATE NOT NULL,
    `tanggal_kembali` DATE NOT NULL,
    `tanggal_realisasi_kembali` DATE NULL,
    `status` ENUM('diajukan', 'dipinjam', 'dikembalikan', 'ditolak') NOT NULL DEFAULT 'diajukan',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table fines (denda)
CREATE TABLE IF NOT EXISTS `fines` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `borrowing_id` INT NOT NULL,
    `jumlah_denda` INT NOT NULL DEFAULT 0,
    `status_pembayaran` ENUM('belum_bayar', 'lunas') NOT NULL DEFAULT 'belum_bayar',
    `keterangan` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`borrowing_id`) REFERENCES `borrowing` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table attendance (kehadiran / buku tamu)
CREATE TABLE IF NOT EXISTS `attendance` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nama` VARCHAR(100) NOT NULL,
    `role` ENUM('pengunjung', 'umum') NOT NULL DEFAULT 'umum',
    `keperluan` TEXT NULL,
    `waktu_hadir` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seeding data
INSERT IGNORE INTO `users` (`id`, `username`, `password`, `nama_lengkap`, `email`, `no_telp`, `alamat`, `role`) VALUES
(1, 'admin', '$2y$10$gWS0Y1ytEU7gcB.6SmUXkulZCRAZF4zoGmOsih4zzHIgHMByd3DxW', 'Administrator Perpus', 'admin@perpuscibinong.go.id', '081234567890', 'Cibinong, Bogor', 'admin'),
(2, 'petugas', '$2y$10$iV.VTty25p.Wi4..nLBZZeHJSsjuSRahRqJZCgl6RpZRHofphxw9u', 'Petugas Budi', 'budi@perpuscibinong.go.id', '081298765432', 'Cibinong Permai', 'petugas'),
(3, 'iqbal', '$2y$10$WRDDkNJJnAOvppvv.RPHZO4y75jc4DdOrnO9hvOG7b6.a7zcIpes.', 'Iqbal Pratama', 'iqbal@gmail.com', '087711223344', 'Jl. Tegar Beriman, Cibinong', 'pengunjung');

INSERT IGNORE INTO `books` (`id`, `judul`, `pengarang`, `penerbit`, `tahun_terbit`, `isbn`, `jumlah_salinan`, `deskripsi`) VALUES
(1, 'Laskar Pelangi', 'Andrea Hirata', 'Bentang Pustaka', 2005, '979-3062-79-7', 5, 'Kisah perjuangan sepuluh anak di Belitung demi meraih pendidikan.'),
(2, 'Bumi', 'Tere Liye', 'Gramedia Pustaka Utama', 2014, '978-602-03-3290-2', 3, 'Petualangan remaja berkekuatan khusus di dunia paralel.'),
(3, 'Dilan 1990', 'Pidi Baiq', 'Pastel Books', 2014, '978-602-7870-43-7', 4, 'Kisah cinta remaja SMA Bandung antara Dilan dan Milea.');
