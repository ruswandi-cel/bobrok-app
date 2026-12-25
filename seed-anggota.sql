-- Seed 15 anggota asli untuk database bobrok_app yang sudah ada.
-- Jalankan setelah migrate-tracking.sql di phpMyAdmin / MySQL.
-- Aman dijalankan ulang (tidak menduplikasi data berdasarkan username).

USE `bobrok_app`;

-- Ganti data dummy awal 'elliot' menjadi anggota #1 RUSWANDI BOC agar riwayat chat tetap aman
UPDATE `anggota`
SET `nama` = 'RUSWANDI BOC',
    `username` = 'ruswandi',
    `role` = 'leader',
    `no_urut` = 1
WHERE `id` = 1 AND `username` = 'elliot';

INSERT INTO `anggota` (`nama`, `username`, `status`, `role`, `no_urut`) VALUES
  ('RUSWANDI BOC', 'ruswandi',    'online',  'leader', 1),
  ('ERWAN',        'erwan',       'offline', 'member', 2),
  ('MANYIR',       'manyir',      'offline', 'member', 3),
  ('WILDAN',       'wildan',      'offline', 'member', 4),
  ('SURI',         'suri',        'offline', 'member', 5),
  ('AMIN',         'amin',        'offline', 'member', 6),
  ('AWALDI',       'awaldi',      'offline', 'member', 7),
  ('DANDI',        'dandi',       'offline', 'member', 8),
  ('OTONG',        'otong',       'offline', 'member', 9),
  ('HERUL',        'herul',       'offline', 'member', 10),
  ('RIZKI',        'rizki',       'offline', 'member', 11),
  ('ADE MAULANA',  'ade_maulana', 'offline', 'member', 12),
  ('ALFIN',        'alfin',       'offline', 'member', 13),
  ('AQMAL',        'aqmal',       'offline', 'member', 14),
  ('ALDI',         'aldi',        'offline', 'member', 15)
ON DUPLICATE KEY UPDATE
  `nama` = VALUES(`nama`),
  `role` = VALUES(`role`),
  `no_urut` = VALUES(`no_urut`);
