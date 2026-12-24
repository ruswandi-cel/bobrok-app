<?php
require_once __DIR__ . '/auth.php';
cekLogin();
require_once __DIR__ . '/db.php';

$error = '';
if (isset($_POST['update_item'])) {
    $id = isset($_POST['id_barang']) ? (int)$_POST['id_barang'] : 0;
    $status = trim((string)($_POST['status'] ?? ''));
    $kondisi = trim((string)($_POST['kondisi'] ?? ''));

    if ($id <= 0 || $status === '' || !in_array($kondisi, ['Bagus', 'Rusak'], true)) {
        $error = 'Data tidak valid!';
    } else {
        try {
            $stmt = $conn->prepare("UPDATE inventaris SET status = ?, kondisi = ? WHERE id_barang = ?");
            $stmt->execute([$status, $kondisi, $id]);
            echo "<script>alert('Logistik diperbarui!'); window.location='checklist.php';</script>";
            exit;
        } catch (PDOException $ex) {
            error_log('checklist.php update error: ' . $ex->getMessage());
            $error = 'Gagal update data!';
        }
    }
}

try {
    $query = $conn->query("SELECT * FROM inventaris ORDER BY nama_barang ASC");
    $items = $query->fetchAll(PDO::FETCH_ASSOC);

    $queryAnggota = $conn->query("SELECT nama FROM anggota ORDER BY nama ASC");
    $listAnggota = $queryAnggota->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $ex) {
    error_log('checklist.php load error: ' . $ex->getMessage());
    die('Gagal mengambil data!');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checklist Logistik - BOBROK HUB</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { padding: 20px; }
        .container { max-width: 1000px; margin: auto; }
        .header-flex { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px; }
        .btn-back { color: #adb5bd; text-decoration: none; font-size: 14px; display: inline-block; margin-bottom: 10px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 15px; }
        .item-card { background: #15191d; padding: 20px; border-radius: 12px; border: 1px solid #2c3136; display: flex; flex-direction: column; }
        .item-card h3 { margin: 0 0 12px 0; border-bottom: 1px solid #2c3136; padding-bottom: 10px; }
        label { font-size: 12px; color: #adb5bd; }
        select {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            margin-bottom: 12px;
            background: #0b0e11;
            color: #fff;
            border: 1px solid #2c3136;
            border-radius: 6px;
        }
        .kondisi-good { color: #2ecc71; font-weight: bold; }
        .kondisi-bad { color: #ff4757; font-weight: bold; }
        .card-footer {
            margin-top: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid #2c3136;
            padding-top: 14px;
        }
        .action-link { text-decoration: none; font-size: 13px; font-weight: bold; background: none; border: none; padding: 0; cursor: pointer; }
        .edit-link { color: #ffc107; }
        .delete-link { color: #ff4757; }
        .empty { grid-column: 1 / -1; text-align: center; color: #6c757d; padding: 40px; }
        .err {
            background: rgba(255, 71, 87, 0.12);
            color: #ff6b81;
            border: 1px solid rgba(255, 71, 87, 0.4);
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>

<div class="container">
    <a href="index.php" class="btn-back">← Kembali ke Dashboard</a>

    <div class="header-flex">
        <div>
            <h2 style="margin:0;">Checklist Logistik Group</h2>
            <p style="color:#adb5bd; margin:4px 0 0 0; font-size:13px;">Kelola perlengkapan camping BOBROK TEAM</p>
        </div>
        <a href="tambah.php" class="btn btn-primary">+ Tambah Barang</a>
    </div>

    <?php if ($error !== ''): ?>
        <div class="err"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="grid">
        <?php if (!empty($items)): ?>
            <?php foreach ($items as $item): ?>
            <div class="item-card">
                <h3><?= e($item['nama_barang']) ?></h3>

                <p style="margin-top:0; font-size:13px;">
                    Status: <strong style="color:#007bff;"><?= e($item['status']) ?></strong><br>
                    Kondisi:
                    <span class="<?= ($item['kondisi'] ?? '') === 'Bagus' ? 'kondisi-good' : 'kondisi-bad' ?>">
                        <?= e(strtoupper((string)($item['kondisi'] ?? 'Rusak'))) ?>
                    </span>
                </p>

                <form method="POST">
                    <input type="hidden" name="id_barang" value="<?= (int)$item['id_barang'] ?>">

                    <label>Update Lokasi / Pembawa:</label>
                    <select name="status">
                        <option value="Gudang" <?= ($item['status'] ?? '') === 'Gudang' ? 'selected' : '' ?>>
                            🏠 Di Gudang
                        </option>
                        <optgroup label="Dibawa Oleh:">
                            <?php foreach ($listAnggota as $ag): ?>
                                <?php $labelStatus = 'Dibawa ' . $ag['nama']; ?>
                                <option value="<?= e($labelStatus) ?>" <?= ($item['status'] ?? '') === $labelStatus ? 'selected' : '' ?>>
                                    👤 <?= e($ag['nama']) ?>
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                    </select>

                    <label>Update Kondisi:</label>
                    <select name="kondisi">
                        <option value="Bagus" <?= ($item['kondisi'] ?? '') === 'Bagus' ? 'selected' : '' ?>>✅ Bagus</option>
                        <option value="Rusak" <?= ($item['kondisi'] ?? '') === 'Rusak' ? 'selected' : '' ?>>❌ Rusak</option>
                    </select>

                    <button type="submit" name="update_item" class="btn btn-success" style="width:100%;">
                        Simpan Perubahan
                    </button>
                </form>

                <div class="card-footer">
                    <a href="edit-barang.php?id=<?= (int)$item['id_barang'] ?>" class="action-link edit-link">
                        ✏️ Edit Nama
                    </a>

                    <form method="POST" action="hapus.php" style="margin:0;" data-nama="<?= e($item['nama_barang']) ?>" onsubmit="return confirm('Yakin hapus ' + this.dataset.nama + '?');">
                        <input type="hidden" name="id" value="<?= (int)$item['id_barang'] ?>">
                        <button type="submit" class="action-link delete-link">🗑️ Hapus</button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty">Belum ada data inventaris.</div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
