<?php
require_once __DIR__ . '/db.php';

$trip = null;
try {
    $query = $conn->query("SELECT * FROM trip WHERE status = 'aktif' LIMIT 1");
    $trip = $query->fetch(PDO::FETCH_ASSOC) ?: null;
} catch (PDOException $ex) {
    error_log('event.php error: ' . $ex->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Info Trip - BOBROK HUB</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .event-header {
            background: rgba(21, 25, 29, 0.85);
            padding: 20px;
            border-bottom: 2px solid var(--primary);
            backdrop-filter: blur(10px);
        }
        .detail-box {
            max-width: 680px;
            margin: 0 auto;
            padding: 20px;
            padding-bottom: 60px;
        }
        .info-card {
            background: var(--card-bg);
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 15px;
            border: 1px solid var(--border);
            border-left: 4px solid var(--success);
        }
        .info-label {
            color: var(--text-muted);
            font-size: 11px;
            font-weight: bold;
            display: block;
            margin-bottom: 5px;
            letter-spacing: 1px;
        }
        .info-value {
            font-size: 15px;
            font-weight: bold;
            color: #fff;
            display: block;
        }
        .btn-map {
            display: block;
            background: var(--primary);
            color: white;
            text-align: center;
            padding: 15px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: bold;
            margin-top: 20px;
            box-shadow: 0 4px 15px var(--primary-glow);
        }
        .member-tag {
            display: inline-block;
            background: rgba(255, 255, 255, 0.1);
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            margin: 4px 2px;
            border: 1px solid var(--border);
        }
    </style>
</head>
<body>

    <div class="event-header">
        <a href="index.php" style="color:var(--text-muted); text-decoration:none; font-size: 14px;">← Dashboard</a>
        <h2 style="margin: 10px 0 0 0; letter-spacing: 1px;">📅 DETAIL TRIP</h2>
    </div>

    <div class="detail-box">
        <?php if ($trip): ?>
            <?php
            $tanggalTs = !empty($trip['tanggal_trip']) ? strtotime($trip['tanggal_trip']) : false;
            $jamTs = !empty($trip['jam_kumpul']) ? strtotime($trip['jam_kumpul']) : strtotime('20:00:00');
            $pesertaRaw = explode(',', (string)($trip['peserta_trip'] ?? 'Semua Anggota'));
            $peserta = array_filter(array_map('trim', $pesertaRaw), fn($p) => $p !== '');
            if (empty($peserta)) {
                $peserta = ['Semua Anggota'];
            }
            $mapQuery = rawurlencode((string)($trip['nama_trip'] ?? 'camping ground'));
            ?>
            <div class="info-card" style="border-left-color: var(--primary);">
                <span class="info-label">BUDGET OPERASIONAL</span>
                <span class="info-value">Rp <?= number_format((int)($trip['budget_awal'] ?? 0), 0, ',', '.') ?></span>
            </div>

            <div class="info-card" style="border-left-color: var(--success);">
                <span class="info-label">TUJUAN &amp; WAKTU</span>
                <span class="info-value"><?= e(strtoupper((string)($trip['nama_trip'] ?? '-'))) ?></span>
                <span style="font-size: 13px; color: var(--text-muted);">
                    🗓️ <?= $tanggalTs ? date('l, d F Y', $tanggalTs) : 'Tanggal belum ditentukan' ?>
                </span>
            </div>

            <div class="info-card" style="border-left-color: #ffc107;">
                <span class="info-label">TITIK KUMPUL (TIKUM)</span>
                <span class="info-value"><?= e($trip['titik_kumpul'] ?: 'Basecamp Bobrok') ?></span>
                <span style="font-size: 13px; color: var(--text-muted);">
                    ⏰ Pukul <?= $jamTs ? date('H:i', $jamTs) : '20:00' ?> WIB
                </span>
            </div>

            <div class="info-card" style="border-left-color: #e83e8c;">
                <span class="info-label">ANGGOTA BERANGKAT</span>
                <div style="margin-top: 10px;">
                    <?php foreach ($peserta as $p): ?>
                        <span class="member-tag">🏍️ <?= e($p) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="info-card" style="border-left-color: var(--danger);">
                <span class="info-label">UCAPAN KESELAMATAN</span>
                <p style="font-size: 13px; line-height: 1.6; color: #e9ecef; margin: 8px 0 0 0; font-style: italic;">
                    "<?= e($trip['pesan_safety'] ?: 'Tetap utamakan keselamatan, cek kondisi motor sebelum gas!') ?>"
                </p>
            </div>

            <a href="https://www.google.com/maps/search/?api=1&amp;query=<?= $mapQuery ?>" target="_blank" rel="noopener noreferrer" class="btn-map">
                🗺️ LIHAT RUTE DI GOOGLE MAPS
            </a>

        <?php else: ?>
            <div style="text-align: center; padding: 50px 20px;">
                <div style="font-size: 50px;">☕</div>
                <h3 style="color: #6c757d;">Belum ada trip aktif.</h3>
                <p style="color: #6c757d; margin-bottom: 20px;">Waktunya ngopi dulu atau rencanakan trip baru!</p>
                <a href="set-budget.php" class="btn btn-primary" style="display:inline-flex;">🚀 Buat Trip Baru</a>
            </div>
        <?php endif; ?>
    </div>

</body>
</html>
