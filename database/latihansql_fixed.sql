CREATE DATABASE IF NOT EXISTS `latihansql`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_0900_ai_ci;

USE `latihansql`;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(100),
  `username` VARCHAR(50) UNIQUE,
  `email` VARCHAR(100) UNIQUE,
  `kode` VARCHAR(50),
  `password` VARCHAR(255),
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `pengguna` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) UNIQUE,
  `password` VARCHAR(255),
  `alamat` TEXT NULL,
  `no_hp` VARCHAR(15) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `buku` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `judul` VARCHAR(150) NOT NULL,
  `penulis` VARCHAR(100) NOT NULL,
  `id_petugas` INT NOT NULL,
  `kategori` VARCHAR(50) NULL,
  `tahun_terbit` YEAR NOT NULL,
  `update` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `penerbit` VARCHAR(150) NULL,
  `isbn` VARCHAR(30) NULL,
  `stok` INT NOT NULL DEFAULT 1,
  `lokasi_rak` VARCHAR(50) NULL,
  `deskripsi` TEXT NULL,
  `cover` VARCHAR(255) NULL,
  FOREIGN KEY (`id_petugas`) REFERENCES `users` (`id`)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `peminjaman` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `id_buku` INT NOT NULL,
  `id_peminjam` INT NOT NULL,
  `id_petugas` INT NULL,
  `nama` VARCHAR(50) NOT NULL DEFAULT '',
  `alamat` TEXT NOT NULL,
  `no_hp` VARCHAR(12) NOT NULL DEFAULT '',
  `tanggal_pinjam` DATE NOT NULL,
  `tanggal_jatuh_tempo` DATE NOT NULL,
  `tanggal_kembali` DATE DEFAULT NULL,
  INDEX `idx_buku_kembali` (`id_buku`, `tanggal_kembali`),
  FOREIGN KEY (`id_buku`) REFERENCES `buku` (`id`),
  FOREIGN KEY (`id_peminjam`) REFERENCES `pengguna` (`id`),
  FOREIGN KEY (`id_petugas`) REFERENCES `users` (`id`)
) ENGINE=InnoDB;
