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
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="stylesheet" href="style.css">
    <style>
        .header-flex { display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; flex-wrap: wrap; gap: 10px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(270px, 1fr)); gap: 14px; }
        .item-card { background: var(--card-bg); padding: 20px; border-radius: 14px; border: 1px solid var(--border); display: flex; flex-direction: column; }
        .item-card h3 { margin: 0 0 12px 0; border-bottom: 1px solid var(--border); padding-bottom: 10px; }
        label { font-size: 12px; color: #adb5bd; }
        select {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            margin-bottom: 12px;
            background: #0b0e11;
            color: #fff;
            border: 1px solid #2c3136;
            border-radius: 8px;
        }
        .kondisi-good { color: #2ecc71; font-weight: bold; }
        .kondisi-bad { color: #ff4757; font-weight: bold; }
        .card-footer {
            margin-top: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid var(--border);
            padding-top: 14px;
        }
        .action-link { text-decoration: none; font-size: 13px; font-weight: bold; background: none; border: none; padding: 0; cursor: pointer; }
        .edit-link { color: #ffc107; }
        .delete-link { color: #ff4757; }
        .empty { grid-column: 1 / -1; text-align: center; color: var(--text-muted); padding: 56px 20px; }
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
<body class="has-bottom-nav">

<header class="app-topbar">
    <div class="app-topbar-inner">
        <a href="index.php" class="brand-link">
            <img src="logo.png" alt="Logo Bobrok Team" class="brand-logo-sm">
            <span>🎒 CHECKLIST <span style="color:#00aaff;">LOGISTIK</span></span>
        </a>
        <?php require __DIR__ . '/topbar-nav.php'; ?>
        <div class="topbar-actions">
            <a href="tambah.php" class="btn btn-primary" style="padding:8px 14px; font-size:12px;">+ Barang</a>
        </div>
    </div>
</header>

<main class="fluid-page">
    <div class="header-flex">
        <div>
            <h2 style="margin:0;">Checklist Logistik Group</h2>
            <p style="color:#adb5bd; margin:4px 0 0 0; font-size:13px;">Kelola perlengkapan camping BOBROK TEAM (<?= count($items) ?> item)</p>
        </div>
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
                    Status: <strong style="color:#00aaff;"><?= e($item['status']) ?></strong><br>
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
            <div class="card empty">
                <div style="font-size:46px; margin-bottom:8px;">🎒</div>
                <p style="margin:0 0 16px 0;">Belum ada data inventaris.</p>
                <a href="tambah.php" class="btn btn-primary" style="display:inline-flex;">+ Tambah Barang Pertama</a>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php require __DIR__ . '/bottom-nav.php'; ?>

</body>
</html>
