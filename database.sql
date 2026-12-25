CREATE DATABASE IF NOT EXISTS `bobrok_app`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `bobrok_app`;

CREATE TABLE IF NOT EXISTS `anggota` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL,
  `password_hash` VARCHAR(255) DEFAULT NULL,
  `foto_profil` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('online', 'offline') NOT NULL DEFAULT 'offline',
  `role` ENUM('leader', 'member') NOT NULL DEFAULT 'member',
  `no_urut` INT UNSIGNED NOT NULL DEFAULT 1,
  `latitude` DECIMAL(10, 7) DEFAULT NULL,
  `longitude` DECIMAL(10, 7) DEFAULT NULL,
  `akurasi` DECIMAL(8, 2) DEFAULT NULL,
  `kecepatan` DECIMAL(6, 2) DEFAULT NULL,
  `heading` DECIMAL(5, 1) DEFAULT NULL,
  `terakhir_online` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_anggota_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `trip` (
  `id_trip` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_trip` VARCHAR(150) NOT NULL,
  `budget_awal` BIGINT NOT NULL DEFAULT 0,
  `tanggal_trip` DATE NOT NULL,
  `titik_kumpul` VARCHAR(150) NOT NULL DEFAULT 'Basecamp Bobrok',
  `jam_kumpul` TIME NOT NULL DEFAULT '20:00:00',
  `pesan_safety` TEXT DEFAULT NULL,
  `peserta_trip` TEXT DEFAULT NULL,
  `status` ENUM('aktif', 'selesai') NOT NULL DEFAULT 'aktif',
  PRIMARY KEY (`id_trip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `belanja` (
  `id_belanja` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_trip` INT UNSIGNED NOT NULL,
  `keterangan` VARCHAR(200) NOT NULL,
  `nominal` BIGINT NOT NULL,
  `waktu` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_belanja`),
  KEY `idx_belanja_trip` (`id_trip`),
  CONSTRAINT `fk_belanja_trip` FOREIGN KEY (`id_trip`) REFERENCES `trip` (`id_trip`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `kas_besar` (
  `id_kas` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `jumlah` BIGINT NOT NULL,
  `keterangan` VARCHAR(255) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_kas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inventaris` (
  `id_barang` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_barang` VARCHAR(150) NOT NULL,
  `status` VARCHAR(100) NOT NULL DEFAULT 'Gudang',
  `kondisi` ENUM('Bagus', 'Rusak') NOT NULL DEFAULT 'Bagus',
  PRIMARY KEY (`id_barang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `galeri` (
  `id_galeri` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `judul` VARCHAR(150) NOT NULL,
  `foto` VARCHAR(255) NOT NULL,
  `tanggal_trip` DATE NOT NULL,
  PRIMARY KEY (`id_galeri`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `chat` (
  `id_chat` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_anggota` INT UNSIGNED NOT NULL,
  `pesan` VARCHAR(500) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_chat`),
  KEY `idx_chat_anggota` (`id_anggota`),
  CONSTRAINT `fk_chat_anggota` FOREIGN KEY (`id_anggota`) REFERENCES `anggota` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

INSERT IGNORE INTO `anggota` (`id`, `nama`, `username`, `status`, `role`, `no_urut`) VALUES
  (1,  'RUSWANDI BOC', 'ruswandi',    'online',  'leader', 1),
  (2,  'ERWAN',        'erwan',       'offline', 'member', 2),
  (3,  'MANYIR',       'manyir',      'offline', 'member', 3),
  (4,  'WILDAN',       'wildan',      'offline', 'member', 4),
  (5,  'SURI',         'suri',        'offline', 'member', 5),
  (6,  'AMIN',         'amin',        'offline', 'member', 6),
  (7,  'AWALDI',       'awaldi',      'offline', 'member', 7),
  (8,  'DANDI',        'dandi',       'offline', 'member', 8),
  (9,  'OTONG',        'otong',       'offline', 'member', 9),
  (10, 'HERUL',        'herul',       'offline', 'member', 10),
  (11, 'RIZKI',        'rizki',       'offline', 'member', 11),
  (12, 'ADE MAULANA',  'ade_maulana', 'offline', 'member', 12),
  (13, 'ALFIN',        'alfin',       'offline', 'member', 13),
  (14, 'AQMAL',        'aqmal',       'offline', 'member', 14),
  (15, 'ALDI',         'aldi',        'offline', 'member', 15);
