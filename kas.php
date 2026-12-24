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
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="stylesheet" href="style.css">
    <style>
        .kas-layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 20px;
        }
        @media (min-width: 960px) {
            .kas-layout { grid-template-columns: minmax(320px, 1fr) minmax(0, 1.6fr); align-items: start; }
        }
        .kas-hero {
            text-align: center;
            padding: 32px 20px;
            border-top: 3px solid var(--success);
            background:
                radial-gradient(circle at 50% 0%, rgba(46, 204, 113, 0.16) 0%, transparent 65%),
                var(--card-bg);
        }
        .saldo-amount { font-size: clamp(30px, 3.5vw, 42px); font-weight: 800; color: var(--success); margin: 8px 0 4px; letter-spacing: -0.5px; }
        .actions { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 18px; }
        .history-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 10px;
        }
        @media (min-width: 640px) {
            .history-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        .trip-item {
            background: var(--card-bg);
            padding: 16px 18px;
            border-radius: 12px;
            border: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }
        .trip-name { font-weight: 700; display: block; font-size: 14px; }
        .trip-date { font-size: 12px; color: var(--text-muted); }
        .trip-budget { color: var(--primary-bright); font-weight: 700; font-size: 14px; white-space: nowrap; }
    </style>
</head>
<body class="has-bottom-nav">

    <header class="app-topbar">
        <div class="app-topbar-inner">
            <a href="index.php" class="brand-link">
                <img src="logo.png" alt="Logo Bobrok Team" class="brand-logo-sm">
                <span>💰 KAS <span style="color:#2ecc71;">BESAR</span></span>
            </a>
            <?php require __DIR__ . '/topbar-nav.php'; ?>
            <div class="topbar-actions">
                <a href="input-belanja.php" class="status-pill" style="text-decoration:none;">+ Belanja</a>
            </div>
        </div>
    </header>

    <main class="fluid-page">
        <div class="kas-layout">
            <section class="card kas-hero" style="margin-bottom:0;">
                <div style="font-size: 11px; font-weight: 700; letter-spacing: 1px; color: #adb5bd;">TOTAL SALDO KAS BESAR</div>
                <div class="saldo-amount">Rp <?= number_format($kasBesar, 0, ',', '.') ?></div>
                <small style="color: var(--text-muted);">Dana abadi untuk keperluan darurat &amp; alat komunitas.</small>

                <div class="actions">
                    <a href="input-belanja.php" class="btn btn-primary">🛒 Catat Belanja</a>
                    <a href="tutup-trip.php" class="btn btn-danger">🔒 Tutup Trip</a>
                </div>
            </section>

            <section>
                <div class="section-title" style="margin-top:0;"><span class="section-label">📜 Riwayat Perjalanan</span></div>

                <?php if (!empty($historyTrip)): ?>
                    <div class="history-grid">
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
                    </div>
                <?php else: ?>
                    <div class="card" style="text-align:center; padding:44px 20px; color:var(--text-muted); font-size:13px;">
                        Belum ada riwayat perjalanan yang selesai.
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <?php require __DIR__ . '/bottom-nav.php'; ?>

</body>
</html>
