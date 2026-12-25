<?php
require_once __DIR__ . '/auth.php';
cekLogin();
require_once __DIR__ . '/db.php';

$uid = currentUserId();
$uploadDir = __DIR__ . '/uploads/profil';
$schemaOutdated = false;
$error = '';
$success = '';

function deleteOldProfilFile(string $uploadDir, ?string $oldFile): void
{
    $clean = trim((string)($oldFile ?? ''));
    if ($clean === '' || !preg_match('/^[a-zA-Z0-9._-]+$/', $clean)) {
        return;
    }
    $path = $uploadDir . '/' . $clean;
    if (is_file($path)) {
        @unlink($path);
    }
}

function saveResizedSquareAvatar(string $tmpPath, string $mime, string $destPath, int $size = 256): bool
{
    if (!extension_loaded('gd')) {
        return false;
    }

    $src = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($tmpPath),
        'image/png' => @imagecreatefrompng($tmpPath),
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmpPath) : false,
        default => false,
    };

    if (!$src) {
        return false;
    }

    // Perbaiki orientasi kamera HP untuk JPEG bila ekstensi exif aktif
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($tmpPath);
        $orientation = (int)($exif['Orientation'] ?? 1);
        if ($orientation === 3) {
            $rotated = @imagerotate($src, 180, 0);
            if ($rotated) { imagedestroy($src); $src = $rotated; }
        } elseif ($orientation === 6) {
            $rotated = @imagerotate($src, -90, 0);
            if ($rotated) { imagedestroy($src); $src = $rotated; }
        } elseif ($orientation === 8) {
            $rotated = @imagerotate($src, 90, 0);
            if ($rotated) { imagedestroy($src); $src = $rotated; }
        }
    }

    $origW = imagesx($src);
    $origH = imagesy($src);
    if ($origW <= 0 || $origH <= 0) {
        imagedestroy($src);
        return false;
    }

    // Crop tengah persegi agar rapi di pin lingkaran radar
    $side = min($origW, $origH);
    $srcX = (int)(($origW - $side) / 2);
    $srcY = (int)(($origH - $side) / 2);

    $dst = imagecreatetruecolor($size, $size);
    if (!$dst) {
        imagedestroy($src);
        return false;
    }

    if ($mime === 'image/png' || $mime === 'image/webp') {
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefilledrectangle($dst, 0, 0, $size, $size, $transparent);
    }

    imagecopyresampled($dst, $src, 0, 0, $srcX, $srcY, $size, $size, $side, $side);

    $saved = match ($mime) {
        'image/jpeg' => imagejpeg($dst, $destPath, 88),
        'image/png' => imagepng($dst, $destPath, 6),
        'image/webp' => function_exists('imagewebp') ? imagewebp($dst, $destPath, 88) : false,
        default => false,
    };

    imagedestroy($src);
    imagedestroy($dst);
    return $saved;
}

// Ambil data anggota saat ini
try {
    $stmt = $conn->prepare("SELECT * FROM anggota WHERE id = ? LIMIT 1");
    $stmt->execute([$uid]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        http_response_code(404);
        die('Anggota tidak ditemukan.');
    }
    if (!array_key_exists('foto_profil', $user)) {
        $schemaOutdated = true;
    }
} catch (PDOException $ex) {
    error_log('profil.php load error: ' . $ex->getMessage());
    die('Gagal memuat data profil.');
}

$isLeaderUser = isLeader($conn, $uid);
$currentFoto = $schemaOutdated ? null : ($user['foto_profil'] ?? null);

// Proses upload / hapus foto profil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($schemaOutdated) {
        $error = 'Database belum dimigrasi. Jalankan migrate-tracking.sql terlebih dahulu agar kolom foto_profil tersedia.';
    } elseif (isset($_POST['hapus_foto'])) {
        try {
            $conn->prepare("UPDATE anggota SET foto_profil = NULL WHERE id = ?")->execute([$uid]);
            deleteOldProfilFile($uploadDir, $currentFoto);
            $currentFoto = null;
            $success = 'Foto profil dihapus. Pin radar kembali menggunakan Logo Bobrok.';
        } catch (PDOException $ex) {
            error_log('profil.php delete error: ' . $ex->getMessage());
            $error = 'Gagal menghapus foto profil.';
        }
    } elseif (isset($_POST['upload_foto'])) {
        if (!isset($_FILES['foto']) || $_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
            $error = 'Pilih file gambar yang valid terlebih dahulu!';
        } else {
            $file = $_FILES['foto'];
            $maxSize = 3 * 1024 * 1024; // 3MB
            $tmpName = $file['tmp_name'];

            $mimeMap = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
            ];

            $mime = is_uploaded_file($tmpName) ? mime_content_type($tmpName) : false;
            $imgInfo = is_uploaded_file($tmpName) ? @getimagesize($tmpName) : false;

            if ($file['size'] > $maxSize) {
                $error = 'Ukuran file maksimal 3MB!';
            } elseif (!$mime || !isset($mimeMap[$mime]) || $imgInfo === false) {
                $error = 'Format file harus JPG, PNG, atau WEBP yang valid!';
            } elseif (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
                $error = 'Gagal membuat folder penyimpanan foto profil!';
            } else {
                $ext = $mimeMap[$mime];
                $newName = 'PROFIL_' . $uid . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $dest = $uploadDir . '/' . $newName;

                $savedOk = saveResizedSquareAvatar($tmpName, $mime, $dest, 256);
                if (!$savedOk) {
                    $savedOk = move_uploaded_file($tmpName, $dest);
                }

                if ($savedOk) {
                    try {
                        $conn->prepare("UPDATE anggota SET foto_profil = ? WHERE id = ?")->execute([$newName, $uid]);
                        deleteOldProfilFile($uploadDir, $currentFoto);
                        $currentFoto = $newName;
                        $success = 'Foto profil berhasil disimpan! Tanda posisi Anda di Radar Live akan memakai foto ini.';
                    } catch (PDOException $ex) {
                        @unlink($dest);
                        if ($ex->getCode() === '42S22') {
                            $schemaOutdated = true;
                            $error = 'Database belum dimigrasi. Jalankan migrate-tracking.sql terlebih dahulu.';
                        } else {
                            error_log('profil.php save error: ' . $ex->getMessage());
                            $error = 'Gagal menyimpan foto profil ke database!';
                        }
                    }
                } else {
                    $error = 'Gagal memproses file gambar yang diupload!';
                }
            }
        }
    }
}

$avatarUrl = getFotoProfilUrl($currentFoto);
$hasCustomFoto = ($avatarUrl !== 'logo.png');
$noUrut = (int)($user['no_urut'] ?? 1);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil &amp; Foto Radar - BOBROK HUB</title>
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="stylesheet" href="style.css">
    <style>
        .profile-wrap {
            max-width: 520px;
            margin: 0 auto;
        }
        .profile-card {
            border-top: 3px solid var(--primary-bright);
            text-align: center;
            padding: 26px 22px;
        }
        .avatar-preview-stage {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 14px;
            margin: 10px 0 18px;
        }
        .avatar-big-ring {
            position: relative;
            width: 126px;
            height: 126px;
            padding: 4px;
            border-radius: 50%;
            background: <?= $isLeaderUser
                ? 'conic-gradient(from 210deg, #00e676, #00e5ff, #00e676)'
                : 'conic-gradient(from 210deg, #00e5ff, #007bff, #ff5e00, #00e5ff)' ?>;
            box-shadow: 0 0 28px <?= $isLeaderUser ? 'rgba(0, 230, 118, 0.4)' : 'rgba(0, 170, 255, 0.42)' ?>;
        }
        .avatar-big-ring img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            display: block;
            background: #060709;
        }
        .avatar-badge-preview {
            position: absolute;
            right: 2px;
            bottom: 2px;
            background: <?= $isLeaderUser ? '#00e676' : '#00aaff' ?>;
            color: #061018;
            font-family: var(--font-display);
            font-size: 12px;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 999px;
            border: 2px solid #0b0e11;
        }
        .pin-demo {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid var(--border);
            border-radius: 999px;
            padding: 7px 14px;
            font-size: 12px;
            color: var(--text-muted);
        }
        .pin-demo-circle {
            position: relative;
            width: 38px;
            height: 38px;
            flex-shrink: 0;
        }
        .pin-demo-circle img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 2.5px solid <?= $isLeaderUser ? '#00e676' : '#00e5ff' ?>;
            background: #060709;
        }
        .pin-demo-num {
            position: absolute;
            right: -4px;
            bottom: -4px;
            min-width: 17px;
            height: 17px;
            padding: 0 3px;
            border-radius: 999px;
            background: <?= $isLeaderUser ? '#00e676' : '#00aaff' ?>;
            color: #061018;
            font-family: var(--font-display);
            font-size: 9px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1.5px solid #060709;
        }
        .member-heading {
            margin: 0;
            font-family: var(--font-display);
            font-size: 20px;
            letter-spacing: 0.6px;
        }
        .member-sub {
            color: var(--text-muted);
            font-size: 13px;
            margin-top: 4px;
        }
        .alert-box {
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 13px;
            margin: 12px 0;
            text-align: left;
            line-height: 1.4;
        }
        .alert-err {
            background: rgba(255, 71, 87, 0.12);
            color: #ff6b81;
            border: 1px solid rgba(255, 71, 87, 0.4);
        }
        .alert-ok {
            background: rgba(0, 230, 118, 0.12);
            color: #7ef7b8;
            border: 1px solid rgba(0, 230, 118, 0.4);
        }
        .alert-warn {
            background: rgba(255, 179, 0, 0.12);
            color: #ffd54f;
            border: 1px solid rgba(255, 179, 0, 0.4);
        }
        .upload-box {
            margin-top: 18px;
            padding: 16px;
            border: 1px dashed rgba(0, 229, 255, 0.45);
            border-radius: 12px;
            background: rgba(0, 149, 255, 0.05);
            text-align: left;
        }
        .upload-box label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: var(--text-muted);
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .upload-box input[type="file"] {
            width: 100%;
            padding: 10px;
            background: #0b0e11;
            border: 1px solid #2c3136;
            color: #e5e7eb;
            border-radius: 8px;
            font-size: 13px;
        }
        .hint {
            font-size: 11.5px;
            color: #8b95a5;
            margin-top: 8px;
            line-height: 1.4;
        }
        .btn-row {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: 16px;
        }
        .btn-danger-outline {
            width: 100%;
            padding: 11px 16px;
            border: 1px solid rgba(255, 46, 76, 0.45);
            border-radius: 10px;
            background: rgba(255, 46, 76, 0.1);
            color: #ff8fa3;
            font-family: var(--font-display);
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.15s;
        }
        .btn-danger-outline:hover {
            background: rgba(255, 46, 76, 0.25);
            color: #fff;
        }
        .quick-links {
            display: flex;
            justify-content: center;
            gap: 14px;
            flex-wrap: wrap;
            margin-top: 18px;
            font-size: 13px;
        }
        .quick-links a {
            color: #7cc4ff;
            text-decoration: none;
            font-weight: 600;
        }
        .quick-links a:hover { color: #00e5ff; }
    </style>
</head>
<body class="has-bottom-nav">

    <header class="app-topbar">
        <div class="app-topbar-inner">
            <a href="index.php" class="brand-link">
                <img src="logo.png" alt="Logo Bobrok Team" class="brand-logo-sm">
                <span>PROFIL <span style="color:#00aaff;">RADAR</span></span>
            </a>
            <?php require __DIR__ . '/topbar-nav.php'; ?>
            <div class="topbar-actions" style="display:flex; align-items:center; gap:10px;">
                <a href="tracking.php" style="color:#00e5ff; text-decoration:none; font-size:12px; font-weight:700;">📍 Radar Live</a>
            </div>
        </div>
    </header>

    <main class="fluid-page">
        <div class="profile-wrap">
            <div class="card profile-card">
                <div class="avatar-preview-stage">
                    <div class="avatar-big-ring">
                        <img id="preview-big" src="<?= e($avatarUrl) ?>" alt="Foto Profil <?= e($user['nama']) ?>" onerror="this.onerror=null;this.src='logo.png';">
                        <span class="avatar-badge-preview"><?= $isLeaderUser ? '★' : '#' ?><?= $noUrut ?></span>
                    </div>

                    <div>
                        <h1 class="member-heading"><?= e($user['nama']) ?></h1>
                        <div class="member-sub">
                            @<?= e($user['username']) ?> · <?= $isLeaderUser ? '<b style="color:#00e676;">LEADER</b>' : 'Anggota' ?> · Urutan #<?= $noUrut ?>
                        </div>
                    </div>

                    <div class="pin-demo">
                        <div class="pin-demo-circle">
                            <img id="preview-pin" src="<?= e($avatarUrl) ?>" alt="Preview Pin Peta" onerror="this.onerror=null;this.src='logo.png';">
                            <span class="pin-demo-num"><?= $isLeaderUser ? '★' : '' ?><?= $noUrut ?></span>
                        </div>
                        <span>Pratinjau tanda posisi di <strong>Radar Live</strong></span>
                    </div>
                </div>

                <?php if ($schemaOutdated): ?>
                    <div class="alert-box alert-warn">
                        ⚠️ Database belum dimigrasi. Jalankan <b>migrate-tracking.sql</b> agar kolom <code>foto_profil</code> aktif. Sementara ini semua anggota tampil memakai <b>Logo Bobrok</b>.
                    </div>
                <?php endif; ?>

                <?php if ($error !== ''): ?>
                    <div class="alert-box alert-err"><?= e($error) ?></div>
                <?php endif; ?>

                <?php if ($success !== ''): ?>
                    <div class="alert-box alert-ok"><?= e($success) ?></div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">
                    <div class="upload-box">
                        <label for="foto">📷 Upload / Ganti Foto Profil</label>
                        <input id="foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp" required>
                        <div class="hint">
                            Format JPG, PNG, atau WEBP (maks. 3MB). Foto otomatis dipotong persegi agar pas di pin lingkaran Radar Live. Jika belum upload, pin otomatis memakai <b>Logo Bobrok</b>.
                        </div>
                    </div>

                    <div class="btn-row">
                        <button type="submit" name="upload_foto" class="btn btn-primary" style="width:100%;">
                            💾 Simpan Foto Profil
                        </button>
                    </div>
                </form>

                <?php if ($hasCustomFoto): ?>
                    <form method="POST" style="margin-top:10px;" onsubmit="return confirm('Hapus foto profil dan kembali memakai Logo Bobrok?');">
                        <button type="submit" name="hapus_foto" class="btn-danger-outline">
                            🔄 Hapus Foto (Pakai Logo Bobrok)
                        </button>
                    </form>
                <?php endif; ?>

                <div class="quick-links">
                    <a href="tracking.php">📍 Buka Radar Live</a>
                    <a href="list.php">👥 Daftar Anggota</a>
                    <a href="index.php">← Dashboard</a>
                </div>
            </div>
        </div>
    </main>

    <?php require __DIR__ . '/bottom-nav.php'; ?>

    <script>
        const fileInput = document.getElementById('foto');
        const previewBig = document.getElementById('preview-big');
        const previewPin = document.getElementById('preview-pin');

        if (fileInput) {
            fileInput.addEventListener('change', () => {
                const file = fileInput.files && fileInput.files[0];
                if (!file || !file.type.startsWith('image/')) return;
                const url = URL.createObjectURL(file);
                previewBig.src = url;
                previewPin.src = url;
            });
        }
    </script>
</body>
</html>
