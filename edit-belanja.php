<?php
require_once __DIR__ . '/auth.php';
cekLogin();
require_once __DIR__ . '/db.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: input-belanja.php');
    exit;
}

$id_edit = (int)$_GET['id'];

$st = $conn->prepare("SELECT * FROM belanja WHERE id_belanja = ?");
$st->execute([$id_edit]);
$data = $st->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    echo "<script>alert('Data tidak ditemukan!'); window.location='input-belanja.php';</script>";
    exit;
}

$error = '';
if (isset($_POST['update'])) {
    $ket = trim((string)($_POST['keterangan'] ?? ''));
    $nom = isset($_POST['nominal']) && is_numeric($_POST['nominal']) ? (int)$_POST['nominal'] : 0;

    if ($ket === '' || $nom <= 0) {
        $error = 'Keterangan wajib diisi dan nominal harus lebih dari 0!';
    } else {
        try {
            $upd = $conn->prepare("UPDATE belanja SET keterangan = ?, nominal = ? WHERE id_belanja = ?");
            $upd->execute([$ket, $nom, $id_edit]);
            echo "<script>alert('Data berhasil diperbarui!'); window.location='input-belanja.php';</script>";
            exit;
        } catch (PDOException $ex) {
            error_log('edit-belanja.php error: ' . $ex->getMessage());
            $error = 'Gagal memperbarui data!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Belanja - BOBROK HUB</title>
<link rel="icon" type="image/png" href="logo.png">
<link rel="stylesheet" href="style.css">
<style>
body {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    padding: 20px;
}
.card-edit {
    width: 100%;
    max-width: 400px;
    border-top: 5px solid #ffc107;
}
h2 { margin: 0 0 20px 0; color: #ffc107; text-align: center; }
label { font-size: 12px; color: #adb5bd; display: block; margin-top: 10px; }
input {
    width: 100%;
    padding: 12px;
    margin-top: 5px;
    background: #0b0e11;
    border: 1px solid #2c3136;
    color: white;
    border-radius: 8px;
    font-size: 15px;
}
input:focus { border-color: #ffc107; outline: none; }
.btn-save {
    width: 100%;
    padding: 14px;
    background: #ffc107;
    border: none;
    color: #000;
    border-radius: 8px;
    cursor: pointer;
    font-weight: bold;
    font-size: 15px;
    margin-top: 22px;
}
.btn-save:hover { background: #ffca2c; }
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

<div class="card card-edit">
    <h2>✏️ Edit Pengeluaran</h2>

    <?php if ($error !== ''): ?>
        <div class="err"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <label for="keterangan">KETERANGAN</label>
        <input id="keterangan" type="text" name="keterangan" value="<?= e($data['keterangan']) ?>" required>

        <label for="nominal">NOMINAL (Rp)</label>
        <input id="nominal" type="number" name="nominal" value="<?= (int)$data['nominal'] ?>" min="1" step="1" required>

        <button type="submit" name="update" class="btn-save">💾 SIMPAN PERUBAHAN</button>
        <a href="input-belanja.php" class="back-link">← Batal &amp; Kembali</a>
    </form>
</div>

</body>
</html>
