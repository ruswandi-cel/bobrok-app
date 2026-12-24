<?php
require_once __DIR__ . '/db.php';

$items = [];
try {
    $q = $conn->query("SELECT * FROM galeri ORDER BY tanggal_trip DESC");
    $items = $q->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $ex) {
    error_log('galeri.php error: ' . $ex->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Time Machine - BOBROK TEAM</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="stylesheet" href="style.css">
    <style>
        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }
        @media (min-width: 640px) {
            .gallery-grid { grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 14px; }
        }
        .gallery-item {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-top: 2px solid rgba(0, 229, 255, 0.4);
            clip-path: var(--cut-sm);
            overflow: hidden;
            transition: transform 0.18s ease, border-color 0.18s ease;
        }
        .gallery-item:hover {
            transform: translateY(-3px);
            border-color: var(--primary-bright);
            border-top-color: var(--nitro);
        }
        .gallery-item img {
            width: 100%;
            height: 180px;
            object-fit: cover;
            display: block;
            background: #0b0e11;
        }
        .gallery-info { padding: 11px 13px; font-size: 13px; }
        .empty {
            grid-column: 1 / -1;
            text-align: center;
            color: var(--text-muted);
            padding: 64px 20px;
        }
    </style>
</head>
<body class="has-bottom-nav">

    <header class="app-topbar">
        <div class="app-topbar-inner">
            <a href="index.php" class="brand-link">
                <img src="logo.png" alt="Logo Bobrok Team" class="brand-logo-sm">
                <span>🎞️ TIME <span style="color:#00aaff;">MACHINE</span></span>
            </a>
            <?php require __DIR__ . '/topbar-nav.php'; ?>
            <div class="topbar-actions">
                <a href="upload-foto.php" class="btn btn-primary" style="padding:8px 14px; font-size:12px;">+ Upload</a>
            </div>
        </div>
    </header>

    <main class="fluid-page">
        <div class="gallery-grid">
            <?php if (!empty($items)): ?>
                <?php foreach ($items as $f): ?>
                    <?php
                    $tglTs = !empty($f['tanggal_trip']) ? strtotime($f['tanggal_trip']) : false;
                    $fotoName = basename((string)($f['foto'] ?? ''));
                    ?>
                    <div class="gallery-item">
                        <img src="uploads/galeri/<?= e($fotoName) ?>" alt="<?= e($f['judul'] ?? 'Moment') ?>" loading="lazy">
                        <div class="gallery-info">
                            <strong><?= e($f['judul'] ?? '-') ?></strong><br>
                            <small style="color:var(--text-muted);"><?= $tglTs ? date('M Y', $tglTs) : '-' ?></small>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="card empty">
                    <div style="font-size: 52px; margin-bottom: 10px;">📷</div>
                    <h3 style="margin: 0 0 8px 0; color: var(--text-main);">Belum ada foto perjalanan</h3>
                    <p style="font-size: 13px; margin: 0 0 20px 0;">Abadikan momen touring pertama BOBROK TEAM di sini.</p>
                    <a href="upload-foto.php" class="btn btn-primary" style="display:inline-flex;">📸 Upload Foto Pertama</a>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <?php require __DIR__ . '/bottom-nav.php'; ?>

</body>
</html>
