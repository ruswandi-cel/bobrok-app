<?php
require_once __DIR__ . '/auth.php';
cekLogin();
require_once __DIR__ . '/db.php';

$error = '';
if (isset($_POST['tambah'])) {
    $nama = trim((string)($_POST['nama_barang'] ?? ''));
    $kondisi = (string)($_POST['kondisi'] ?? 'Bagus');

    if ($nama === '') {
        $error = 'Nama barang tidak boleh kosong!';
    } elseif (!in_array($kondisi, ['Bagus', 'Rusak'], true)) {
        $error = 'Kondisi barang tidak valid!';
    } else {
        try {
            $stmt = $conn->prepare("INSERT INTO inventaris (nama_barang, kondisi, status) VALUES (:nama, :kondisi, 'Gudang')");
            $stmt->execute([
                ':nama' => $nama,
                ':kondisi' => $kondisi,
            ]);
            echo "<script>alert('Barang berhasil ditambahkan!'); window.location='checklist.php';</script>";
            exit;
        } catch (PDOException $ex) {
            error_log('tambah.php error: ' . $ex->getMessage());
            $error = 'Gagal menambah barang!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Alat - BOBROK HUB</title>
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="stylesheet" href="style.css">
    <style>
        body { display: flex; justify-content: center; align-items: center; padding: 20px; min-height: 100vh; }
        .form-card { width: 100%; max-width: 380px; }
        .form-card h3 { margin-top: 0; margin-bottom: 8px; }
        .form-card p { font-size: 12px; color: var(--text-muted); margin-bottom: 18px; }
        label { font-size: 12px; color: var(--text-muted); display: block; margin-bottom: 6px; }
        input, select {
            width: 100%;
            padding: 12px;
            margin-bottom: 15px;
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
    <h3>➕ Tambah Inventaris</h3>
    <p>Tambahkan perlengkapan baru untuk trip BOBROK TEAM.</p>

    <?php if ($error !== ''): ?>
        <div class="err"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <label for="nama_barang">Nama Barang</label>
        <input id="nama_barang" type="text" name="nama_barang" placeholder="Contoh: Kompor Portable" required>

        <label for="kondisi">Kondisi Awal</label>
        <select id="kondisi" name="kondisi">
            <option value="Bagus">✅ Bagus / Siap Pakai</option>
            <option value="Rusak">❌ Perlu Perbaikan</option>
        </select>

        <button type="submit" name="tambah" class="btn btn-primary" style="width:100%;">
            💾 Simpan Barang
        </button>

        <a href="checklist.php" class="btn-cancel">← Batal</a>
    </form>
</div>

</body>
</html>
