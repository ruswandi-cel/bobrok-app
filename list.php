<?php
require_once __DIR__ . '/auth.php';
cekLogin();
require_once __DIR__ . '/db.php';

try {
    $query = $conn->query("SELECT * FROM anggota ORDER BY nama ASC");
    $anggota = $query->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $ex) {
    error_log('list.php error: ' . $ex->getMessage());
    die('Gagal mengambil data anggota!');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Anggota - BOBROK HUB</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { padding: 20px; }
        .container { max-width: 900px; margin: auto; }
        .table-wrap { overflow-x: auto; border-radius: 10px; border: 1px solid #2c3136; }
        table { width: 100%; border-collapse: collapse; background: #15191d; min-width: 480px; }
        th, td { padding: 14px 15px; text-align: left; border-bottom: 1px solid #2c3136; }
        th { background: #007bff; color: white; font-size: 13px; }
        .badge { padding: 5px 10px; border-radius: 4px; font-size: 11px; font-weight: bold; }
        .online { background: #28a745; color: #fff; }
        .offline { background: #6c757d; color: #fff; }
        .btn-edit { color: #ffc107; text-decoration: none; font-weight: bold; font-size: 13px; }
        .btn-back { display: inline-block; margin-bottom: 16px; color: #adb5bd; text-decoration: none; font-size: 14px; }
        .empty { text-align: center; color: #6c757d; padding: 24px; }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="btn-back">← Kembali ke Dashboard</a>
        <h2>Manajemen Anggota (<?= count($anggota) ?>)</h2>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Username</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($anggota)): ?>
                        <?php foreach ($anggota as $row): ?>
                        <tr>
                            <td><strong><?= e($row['nama']) ?></strong></td>
                            <td>@<?= e($row['username']) ?></td>
                            <td>
                                <span class="badge <?= ($row['status'] ?? '') === 'online' ? 'online' : 'offline' ?>">
                                    <?= e(strtoupper((string)($row['status'] ?? 'offline'))) ?>
                                </span>
                            </td>
                            <td>
                                <a href="edit.php?id=<?= (int)$row['id'] ?>" class="btn-edit">Edit</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="empty">Belum ada anggota</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
