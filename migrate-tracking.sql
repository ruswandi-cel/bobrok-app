-- Migrasi aman untuk database bobrok_app yang sudah ada
-- Jalankan di phpMyAdmin / MySQL sekali saja untuk fitur tracking akurat & role leader.

USE `bobrok_app`;

ALTER TABLE `anggota`
  ADD COLUMN IF NOT EXISTS `password_hash` VARCHAR(255) DEFAULT NULL AFTER `username`,
  ADD COLUMN IF NOT EXISTS `foto_profil` VARCHAR(255) DEFAULT NULL AFTER `password_hash`,
  ADD COLUMN IF NOT EXISTS `role` ENUM('leader', 'member') NOT NULL DEFAULT 'member' AFTER `status`,
  ADD COLUMN IF NOT EXISTS `akurasi` DECIMAL(8, 2) DEFAULT NULL AFTER `longitude`,
  ADD COLUMN IF NOT EXISTS `kecepatan` DECIMAL(6, 2) DEFAULT NULL AFTER `akurasi`,
  ADD COLUMN IF NOT EXISTS `heading` DECIMAL(5, 1) DEFAULT NULL AFTER `kecepatan`;

-- Jadikan anggota dengan id = 1 (atau no_urut paling kecil) sebagai Leader awal bila belum ada
UPDATE `anggota`
SET `role` = 'leader'
WHERE `id` = 1;

-- Pastikan tabel titik_rest tersedia
CREATE TABLE IF NOT EXISTS `titik_rest` (
  `id_rest` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_trip` INT UNSIGNED DEFAULT NULL,
  `urutan` INT UNSIGNED NOT NULL DEFAULT 1,
  `nama_rest` VARCHAR(150) NOT NULL,
  `latitude` DECIMAL(10, 7) NOT NULL,
  `longitude` DECIMAL(10, 7) NOT NULL,
  `catatan` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('belum', 'tercapai') NOT NULL DEFAULT 'belum',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_rest`),
  KEY `idx_rest_trip` (`id_trip`),
  CONSTRAINT `fk_rest_trip` FOREIGN KEY (`id_trip`) REFERENCES `trip` (`id_trip`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
