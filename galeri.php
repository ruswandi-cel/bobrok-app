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
    <link rel="stylesheet" href="style.css">
    <style>
        .header-bar {
            padding: 20px;
            border-bottom: 1px solid #2c3136;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .gallery-grid {
            max-width: 900px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
            gap: 12px;
            padding: 15px;
        }
        .gallery-item {
            background: #15191d;
            border: 1px solid #2c3136;
            border-radius: 10px;
            overflow: hidden;
        }
        .gallery-item img {
            width: 100%;
            height: 150px;
            object-fit: cover;
            display: block;
            background: #0b0e11;
        }
        .gallery-info { padding: 10px; font-size: 12px; }
        .empty {
            grid-column: 1 / -1;
            text-align: center;
            color: #6c757d;
            padding: 50px 20px;
        }
    </style>
</head>
<body>
    <div class="header-bar">
        <div>
            <a href="index.php" style="color:#adb5bd; text-decoration:none; font-size:14px;">← Kembali</a>
            <h2 style="margin: 8px 0 0 0;">🎞️ Time Machine</h2>
        </div>
        <a href="upload-foto.php" class="btn btn-primary">+ Upload Foto</a>
    </div>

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
                        <small style="color:#6c757d;"><?= $tglTs ? date('M Y', $tglTs) : '-' ?></small>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty">
                <div style="font-size: 42px;">📷</div>
                <p>Belum ada foto perjalanan. Yuk abadikan momen pertama!</p>
                <a href="upload-foto.php" class="btn btn-primary" style="display:inline-flex;">📸 Upload Foto Pertama</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
