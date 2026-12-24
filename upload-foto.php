<?php
require_once __DIR__ . '/auth.php';
cekLogin();
require_once __DIR__ . '/db.php';

$error = '';
if (isset($_POST['upload'])) {
    $judul = trim((string)($_POST['judul'] ?? ''));
    $tgl_trip = trim((string)($_POST['tanggal_trip'] ?? ''));

    if ($judul === '' || $tgl_trip === '') {
        $error = 'Judul dan tanggal trip wajib diisi!';
    } elseif (!isset($_FILES['foto']) || $_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
        $error = 'Pilih file foto yang valid!';
    } else {
        $file = $_FILES['foto'];
        $max_size = 2 * 1024 * 1024; // 2MB
        $tmp_name = $file['tmp_name'];

        $mimeMap = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        $mime = is_uploaded_file($tmp_name) ? mime_content_type($tmp_name) : false;
        $imgInfo = is_uploaded_file($tmp_name) ? @getimagesize($tmp_name) : false;

        if ($file['size'] > $max_size) {
            $error = 'Ukuran file maksimal 2MB!';
        } elseif (!$mime || !isset($mimeMap[$mime]) || $imgInfo === false) {
            $error = 'Format file harus JPG, PNG, atau WEBP yang valid!';
        } else {
            $uploadDir = __DIR__ . '/uploads/galeri';
            if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
                $error = 'Gagal membuat folder penyimpanan foto!';
            } else {
                $ext = $mimeMap[$mime];
                $newName = 'BOBROK_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $dest = $uploadDir . '/' . $newName;

                if (move_uploaded_file($tmp_name, $dest)) {
                    try {
                        $stmt = $conn->prepare("INSERT INTO galeri (judul, foto, tanggal_trip) VALUES (?, ?, ?)");
                        $stmt->execute([$judul, $newName, $tgl_trip]);
                        echo "<script>alert('Foto berhasil disimpan!'); window.location='galeri.php';</script>";
                        exit;
                    } catch (PDOException $ex) {
                        @unlink($dest);
                        error_log('upload-foto.php db error: ' . $ex->getMessage());
                        $error = 'Gagal menyimpan data foto ke database!';
                    }
                } else {
                    $error = 'Gagal memindahkan file yang diupload!';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Foto - BOBROK HUB</title>
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="stylesheet" href="style.css">
    <style>
        body { display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px; }
        .form-card { width: 100%; max-width: 420px; border-top: 4px solid var(--primary); }
        label { font-size: 12px; color: var(--text-muted); display: block; margin-top: 14px; margin-bottom: 6px; }
        input {
            width: 100%;
            padding: 12px;
            background: #0b0e11;
            border: 1px solid #2c3136;
            color: white;
            border-radius: 8px;
        }
        .hint { font-size: 11px; color: #6c757d; margin-top: 6px; }
        .err {
            background: rgba(255, 71, 87, 0.12);
            color: #ff6b81;
            border: 1px solid rgba(255, 71, 87, 0.4);
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 12px;
        }
        .back-link { display: block; text-align: center; margin-top: 15px; color: #adb5bd; text-decoration: none; font-size: 13px; }
    </style>
</head>
<body>
    <div class="card form-card">
        <h3 style="margin-top:0;">📸 Upload Foto Galeri</h3>

        <?php if ($error !== ''): ?>
            <div class="err"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <label for="judul">Judul Momen</label>
            <input id="judul" type="text" name="judul" placeholder="Contoh: Sunrise di Puncak" required>

            <label for="tanggal_trip">Tanggal Trip</label>
            <input id="tanggal_trip" type="date" name="tanggal_trip" value="<?= date('Y-m-d') ?>" required>

            <label for="foto">Pilih Foto</label>
            <input id="foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp" required>
            <div class="hint">Format: JPG, PNG, WEBP. Maksimal 2MB.</div>

            <button type="submit" name="upload" class="btn btn-primary" style="width:100%; margin-top:20px;">
                ⬆️ Upload Foto
            </button>
            <a href="galeri.php" class="back-link">← Kembali ke Galeri</a>
        </form>
    </div>
</body>
</html>
