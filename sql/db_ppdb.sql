-- ============================================================
-- Database: db_ppdb
-- Aplikasi PPDB SMK PGRI 2 Ponorogo
-- Engine: InnoDB (ACID compliant) | Charset: utf8mb4
-- ============================================================

CREATE DATABASE IF NOT EXISTS `db_ppdb`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `db_ppdb`;

CREATE TABLE IF NOT EXISTS `pendaftaran` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nama_lengkap` VARCHAR(100) NOT NULL,
    `nisn` VARCHAR(10) NOT NULL,
    `tempat_lahir` VARCHAR(50) NOT NULL,
    `tanggal_lahir` DATE NOT NULL,
    `jenis_kelamin` VARCHAR(20) NOT NULL,
    `alamat` TEXT NOT NULL,
    `asal_sekolah` VARCHAR(100) NOT NULL,
    `no_hp` VARCHAR(15) NOT NULL,
    `jurusan` VARCHAR(10) NOT NULL,
    `nilai_rata_rata` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `tanggal_daftar` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `status` VARCHAR(25) NOT NULL DEFAULT 'Menunggu Verifikasi',
    CONSTRAINT `uq_pendaftaran_nisn` UNIQUE (`nisn`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;
