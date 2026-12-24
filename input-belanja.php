<?php
require_once __DIR__ . '/auth.php';
cekLogin();
require_once __DIR__ . '/db.php';

$trip = null;
try {
    $st = $conn->query("SELECT id_trip, nama_trip FROM trip WHERE status = 'aktif' LIMIT 1");
    $trip = $st->fetch(PDO::FETCH_ASSOC) ?: null;
} catch (PDOException $ex) {
    error_log('input-belanja.php trip error: ' . $ex->getMessage());
}

$error = '';

// HAPUS DATA (via POST agar aman)
if (isset($_POST['hapus_id']) && is_numeric($_POST['hapus_id'])) {
    $id_h = (int)$_POST['hapus_id'];
    try {
        $del = $conn->prepare("DELETE FROM belanja WHERE id_belanja = ?");
        $del->execute([$id_h]);
        echo "<script>alert('Data berhasil dihapus!'); window.location='input-belanja.php';</script>";
        exit;
    } catch (PDOException $ex) {
        error_log('input-belanja.php delete error: ' . $ex->getMessage());
        $error = 'Gagal menghapus data!';
    }
}

// TAMBAH DATA
if (isset($_POST['simpan'])) {
    if (!$trip) {
        echo "<script>alert('Tidak ada trip aktif!'); window.location='set-budget.php';</script>";
        exit;
    }

    $ket = trim((string)($_POST['keterangan'] ?? ''));
    $nom = isset($_POST['nominal']) && is_numeric($_POST['nominal']) ? (int)$_POST['nominal'] : 0;

    if ($ket === '' || $nom <= 0) {
        $error = 'Keterangan wajib diisi dan nominal harus lebih dari 0!';
    } else {
        try {
            $ins = $conn->prepare("INSERT INTO belanja (id_trip, keterangan, nominal, waktu) VALUES (?, ?, ?, NOW())");
            $ins->execute([(int)$trip['id_trip'], $ket, $nom]);
            echo "<script>alert('Belanja berhasil dicatat!'); window.location='input-belanja.php';</script>";
            exit;
        } catch (PDOException $ex) {
            error_log('input-belanja.php insert error: ' . $ex->getMessage());
            $error = 'Gagal menyimpan pengeluaran!';
        }
    }
}

// AMBIL DATA BELANJA
$list_belanja = [];
$total_belanja = 0;

if ($trip) {
    try {
        $qb = $conn->prepare("SELECT * FROM belanja WHERE id_trip = ? ORDER BY waktu DESC");
        $qb->execute([(int)$trip['id_trip']]);
        $list_belanja = $qb->fetchAll(PDO::FETCH_ASSOC);
        foreach ($list_belanja as $b) {
            $total_belanja += (int)$b['nominal'];
        }
    } catch (PDOException $ex) {
        error_log('input-belanja.php list error: ' . $ex->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Input Belanja - BOBROK HUB</title>
<link rel="stylesheet" href="style.css">
<style>
.container { max-width: 560px; margin: auto; padding: 20px; }
.trip-info {
    background: rgba(46, 204, 113, 0.1);
    color: var(--success);
    padding: 10px 12px;
    border-radius: 8px;
    font-size: 13px;
    margin-bottom: 15px;
    display: flex;
    justify-content: space-between;
    gap: 8px;
    flex-wrap: wrap;
}
input {
    width: 100%;
    padding: 12px;
    margin-bottom: 12px;
    background: #0b0e11;
    border: 1px solid #2c3136;
    color: white;
    border-radius: 8px;
}
.table-box {
    background: var(--card-bg);
    border-radius: 12px;
    overflow-x: auto;
    border: 1px solid var(--border);
}
table { width: 100%; border-collapse: collapse; font-size: 13px; min-width: 360px; }
th, td { padding: 12px; border-bottom: 1px solid #2c3136; text-align: left; }
th { background: #15191d; color: var(--text-muted); }
.btn-edit { color: #f1c40f; text-decoration: none; font-weight: 600; }
.btn-del {
    color: #ff4757;
    background: none;
    border: none;
    padding: 0;
    cursor: pointer;
    font-weight: 600;
    font-size: 13px;
}
.aksi-cell { white-space: nowrap; }
.err {
    background: rgba(255, 71, 87, 0.12);
    color: #ff6b81;
    border: 1px solid rgba(255, 71, 87, 0.4);
    padding: 10px 12px;
    border-radius: 8px;
    font-size: 13px;
    margin-bottom: 12px;
}
</style>
</head>
<body>

<div class="container">
    <div class="card">
        <h3 style="margin-top:0;">🛒 Input Belanja</h3>

        <div class="trip-info">
            <span>Trip: <b><?= e($trip['nama_trip'] ?? 'Tidak Ada') ?></b></span>
            <span>Total: <b>Rp <?= number_format($total_belanja, 0, ',', '.') ?></b></span>
        </div>

        <?php if ($error !== ''): ?>
            <div class="err"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="text" name="keterangan" placeholder="Contoh: Beli Beras" required>
            <input type="number" name="nominal" placeholder="Contoh: 50000" min="1" step="1" required>
            <button type="submit" name="simpan" class="btn btn-success" style="width:100%;">Simpan</button>
        </form>

        <a href="index.php" style="display:block; text-align:center; margin-top:12px; color:#adb5bd; text-decoration:none; font-size:13px;">← Dashboard</a>
    </div>

    <div class="table-box">
        <table>
            <thead>
                <tr>
                    <th>Barang</th>
                    <th>Nominal</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($list_belanja)): ?>
                    <?php foreach ($list_belanja as $b): ?>
                    <tr>
                        <td><?= e($b['keterangan']) ?></td>
                        <td style="white-space:nowrap;">Rp <?= number_format((int)$b['nominal'], 0, ',', '.') ?></td>
                        <td class="aksi-cell">
                            <a href="edit-belanja.php?id=<?= (int)$b['id_belanja'] ?>" class="btn-edit">Edit</a>
                            |
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Hapus data ini?');">
                                <input type="hidden" name="hapus_id" value="<?= (int)$b['id_belanja'] ?>">
                                <button type="submit" class="btn-del">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="3" style="text-align:center; color:#6c757d; padding:20px;">
                            Belum ada pengeluaran
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>
