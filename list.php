<?php
require_once __DIR__ . '/auth.php';
cekLogin();
require_once __DIR__ . '/db.php';

$currentUserId = currentUserId();
try {
    $query = $conn->query("SELECT * FROM anggota ORDER BY no_urut ASC, nama ASC");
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
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="stylesheet" href="style.css">
    <style>
        .table-wrap { overflow-x: auto; border-radius: 14px; border: 1px solid var(--border); background: var(--card-bg); }
        table { width: 100%; border-collapse: collapse; min-width: 480px; }
        th, td { padding: 15px 18px; text-align: left; border-bottom: 1px solid var(--border); }
        th { background: rgba(0, 123, 255, 0.2); color: #f8f9fa; font-size: 12px; letter-spacing: 0.6px; text-transform: uppercase; }
        tr:last-child td { border-bottom: none; }
        .badge { padding: 5px 10px; border-radius: 999px; font-size: 11px; font-weight: bold; }
        .online { background: rgba(46, 204, 113, 0.16); color: #2ecc71; border: 1px solid rgba(46, 204, 113, 0.4); }
        .offline { background: rgba(156, 163, 175, 0.14); color: #9ca3af; border: 1px solid rgba(156, 163, 175, 0.25); }
        .role-leader { background: rgba(0, 230, 118, 0.18); color: #00e676; border: 1px solid rgba(0, 230, 118, 0.45); }
        .role-member { background: rgba(0, 149, 255, 0.14); color: #7cc4ff; border: 1px solid rgba(0, 149, 255, 0.35); }
        .btn-edit { color: #ffc107; text-decoration: none; font-weight: bold; font-size: 13px; }
        .member-cell { display: flex; align-items: center; gap: 10px; }
        .member-thumb { width: 34px; height: 34px; border-radius: 50%; object-fit: cover; border: 1.5px solid rgba(0, 229, 255, 0.5); background: #060709; flex-shrink: 0; }
        .member-thumb.leader { border-color: #00e676; }
        .empty { text-align: center; color: #6c757d; padding: 32px; }
    </style>
</head>
<body class="has-bottom-nav">

    <header class="app-topbar">
        <div class="app-topbar-inner">
            <a href="index.php" class="brand-link">
                <img src="logo.png" alt="Logo Bobrok Team" class="brand-logo-sm">
                <span>👥 ANGGOTA <span style="color:#00aaff;">(<?= count($anggota) ?>)</span></span>
            </a>
            <?php require __DIR__ . '/topbar-nav.php'; ?>
            <div class="topbar-actions" style="display:flex; align-items:center; gap:10px;">
                <a href="profil.php" style="color:#00e5ff; text-decoration:none; font-size:12px; font-weight:700;">📷 Foto Saya</a>
                <a href="index.php" style="color:#adb5bd; text-decoration:none; font-size:12px;">← Dashboard</a>
            </div>
        </div>
    </header>

    <main class="fluid-page">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Urut</th>
                        <th>Nama</th>
                        <th>Role</th>
                        <th>Username</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($anggota)): ?>
                        <?php foreach ($anggota as $row): ?>
                        <?php
                            $isLeaderRow = ($row['role'] ?? '') === 'leader';
                            $fotoUrl = getFotoProfilUrl($row['foto_profil'] ?? null);
                            $isMeRow = ((int)$row['id'] === $currentUserId);
                        ?>
                        <tr>
                            <td style="font-weight:700; color:#00e5ff;">#<?= (int)($row['no_urut'] ?? 1) ?></td>
                            <td>
                                <div class="member-cell">
                                    <img src="<?= e($fotoUrl) ?>" alt="<?= e($row['nama']) ?>" class="member-thumb <?= $isLeaderRow ? 'leader' : '' ?>" onerror="this.onerror=null;this.src='logo.png';">
                                    <strong><?= e($row['nama']) ?></strong>
                                </div>
                            </td>
                            <td>
                                <span class="badge <?= $isLeaderRow ? 'role-leader' : 'role-member' ?>">
                                    <?= $isLeaderRow ? '👑 LEADER' : 'ANGGOTA' ?>
                                </span>
                            </td>
                            <td style="color:#9ca3af;">@<?= e($row['username']) ?></td>
                            <td>
                                <span class="badge <?= ($row['status'] ?? '') === 'online' ? 'online' : 'offline' ?>">
                                    <?= e(strtoupper((string)($row['status'] ?? 'offline'))) ?>
                                </span>
                            </td>
                            <td>
                                <div style="display:flex; gap:10px; align-items:center;">
                                    <?php if ($isMeRow): ?>
                                        <a href="profil.php" style="color:#00e5ff; text-decoration:none; font-weight:bold; font-size:13px;">Foto</a>
                                    <?php endif; ?>
                                    <a href="edit.php?id=<?= (int)$row['id'] ?>" class="btn-edit">Edit</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="empty">Belum ada anggota</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <?php require __DIR__ . '/bottom-nav.php'; ?>

</body>
</html>
