<?php
require_once __DIR__ . '/auth.php';
cekLogin();
require_once __DIR__ . '/db.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: checklist.php');
    exit;
}

$id = (int)$_GET['id'];

$stmt = $conn->prepare("SELECT * FROM inventaris WHERE id_barang = ?");
$stmt->execute([$id]);
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    echo "<script>alert('Barang tidak ditemukan!'); window.location='checklist.php';</script>";
    exit;
}

$error = '';
if (isset($_POST['update'])) {
    $nama = trim((string)($_POST['nama_barang'] ?? ''));

    if ($nama === '') {
        $error = 'Nama barang tidak boleh kosong!';
    } else {
        try {
            $upd = $conn->prepare("UPDATE inventaris SET nama_barang = ? WHERE id_barang = ?");
            $upd->execute([$nama, $id]);
            echo "<script>alert('Nama barang diperbarui!'); window.location='checklist.php';</script>";
            exit;
        } catch (PDOException $ex) {
            error_log('edit-barang.php error: ' . $ex->getMessage());
            $error = 'Gagal memperbarui barang!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Barang - BOBROK HUB</title>
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="stylesheet" href="style.css">
    <style>
        body { display: flex; justify-content: center; align-items: center; padding: 20px; min-height: 100vh; }
        .form-card { width: 100%; max-width: 380px; border-top: 4px solid var(--warning); }
        label { font-size: 12px; color: var(--text-muted); display: block; margin-bottom: 6px; }
        input {
            width: 100%;
            padding: 12px;
            background: #0b0e11;
            border: 1px solid #2c3136;
            color: white;
            border-radius: 8px;
        }
        .err {
            background: rgba(255, 71, 87, 0.12);
            color: #ff6b81;
            border: 1px solid rgba(255, 71, 87, 0.4);
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 14px;
        }
        .btn-cancel { display: block; text-align: center; margin-top: 15px; font-size: 13px; color: var(--text-muted); text-decoration: none; }
    </style>
</head>
<body>

<div class="card form-card">
    <h3 style="margin-top:0;">✏️ Edit Nama Barang</h3>

    <?php if ($error !== ''): ?>
        <div class="err"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <label for="nama_barang">Nama Barang</label>
        <input id="nama_barang" type="text" name="nama_barang" value="<?= e($item['nama_barang']) ?>" required>

        <button type="submit" name="update" class="btn btn-primary" style="width:100%; margin-top:18px;">
            💾 Simpan Perubahan
        </button>

        <a href="checklist.php" class="btn-cancel">← Batal</a>
    </form>
</div>

</body>
</html>
