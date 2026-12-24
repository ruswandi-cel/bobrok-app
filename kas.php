<?php
require_once __DIR__ . '/db.php';

$kasBesar = 0;
$historyTrip = [];
try {
    $qKas = $conn->query("SELECT SUM(jumlah) AS total FROM kas_besar");
    $kasBesar = (int)($qKas->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);

    $qTrip = $conn->query("SELECT * FROM trip WHERE status = 'selesai' ORDER BY tanggal_trip DESC");
    $historyTrip = $qTrip->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $ex) {
    error_log('kas.php error: ' . $ex->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kas Besar - BOBROK HUB</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .kas-header {
            position: relative;
            background: linear-gradient(45deg, #1d2b3a, #15191d);
            padding: 48px 20px 36px;
            text-align: center;
            border-bottom: 3px solid #28a745;
        }
        .back-link {
            color: #adb5bd;
            text-decoration: none;
            font-size: 14px;
            position: absolute;
            left: 20px;
            top: 18px;
        }
        .saldo-amount { font-size: 32px; font-weight: bold; color: #28a745; margin-top: 10px; }
        .history-section { max-width: 680px; margin: 0 auto; padding: 20px; }
        .actions { display: flex; gap: 10px; margin-bottom: 20px; }
        .actions a { flex: 1; }
        .trip-item {
            background: #15191d;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 12px;
            border: 1px solid #2c3136;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }
        .trip-name { font-weight: bold; display: block; }
        .trip-date { font-size: 12px; color: #6c757d; }
        .trip-budget { color: #007bff; font-weight: bold; font-size: 14px; white-space: nowrap; }
    </style>
</head>
<body>

    <div class="kas-header">
        <a href="index.php" class="back-link">← Kembali</a>
        <div style="font-size: 14px; color: #adb5bd;">TOTAL SALDO KAS BESAR</div>
        <div class="saldo-amount">Rp <?= number_format($kasBesar, 0, ',', '.') ?></div>
        <small style="color: #9ca3af;">Dana abadi untuk keperluan darurat &amp; alat.</small>
    </div>

    <div class="history-section">
        <div class="actions">
            <a href="input-belanja.php" class="btn btn-primary">🛒 Catat Belanja</a>
            <a href="tutup-trip.php" class="btn btn-danger">🔒 Tutup Trip</a>
        </div>

        <h3 style="margin-bottom: 16px; font-size: 16px;">📜 Riwayat Perjalanan</h3>

        <?php if (!empty($historyTrip)): ?>
            <?php foreach ($historyTrip as $t): ?>
                <?php $tglTs = !empty($t['tanggal_trip']) ? strtotime($t['tanggal_trip']) : false; ?>
                <div class="trip-item">
                    <div>
                        <span class="trip-name"><?= e($t['nama_trip']) ?></span>
                        <span class="trip-date"><?= $tglTs ? date('d M Y', $tglTs) : '-' ?></span>
                    </div>
                    <div class="trip-budget">
                        Rp <?= number_format((int)($t['budget_awal'] ?? 0), 0, ',', '.') ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="text-align: center; color: #6c757d; margin-top: 30px;">Belum ada riwayat perjalanan yang tercatat.</p>
        <?php endif; ?>
    </div>

</body>
</html>
