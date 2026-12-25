<?php
require_once __DIR__ . '/db.php';

$trip = null;
$titikRest = [];
try {
    $query = $conn->query("SELECT * FROM trip WHERE status = 'aktif' ORDER BY id_trip DESC LIMIT 1");
    $trip = $query->fetch(PDO::FETCH_ASSOC) ?: null;

    if ($trip) {
        $restStmt = $conn->prepare("
            SELECT id_rest, urutan, nama_rest, latitude, longitude, catatan, status
            FROM titik_rest
            WHERE id_trip = ? OR id_trip IS NULL
            ORDER BY urutan ASC, id_rest ASC
        ");
        $restStmt->execute([(int)$trip['id_trip']]);
        $titikRest = $restStmt->fetchAll(PDO::FETCH_ASSOC);
    }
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
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="stylesheet" href="style.css">
    <style>
        .trip-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 14px;
        }
        @media (min-width: 768px) {
            .trip-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (min-width: 1100px) {
            .trip-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        .info-card {
            background: var(--card-bg);
            padding: 18px 20px;
            clip-path: var(--cut);
            border: 1px solid var(--border);
            border-left: 4px solid var(--success);
            backdrop-filter: blur(12px);
        }
        .info-label {
            color: var(--text-muted);
            font-size: 11px;
            font-weight: 700;
            display: block;
            margin-bottom: 6px;
            letter-spacing: 0.9px;
        }
        .info-value { font-size: 17px; font-weight: 700; color: #fff; display: block; }
        .member-tag {
            display: inline-block;
            background: rgba(0, 123, 255, 0.14);
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 12px;
            margin: 4px 3px 0 0;
            border: 1px solid rgba(0, 198, 255, 0.28);
        }
    </style>
</head>
<body class="has-bottom-nav">

    <header class="app-topbar">
        <div class="app-topbar-inner">
            <a href="index.php" class="brand-link">
                <img src="logo.png" alt="Logo Bobrok Team" class="brand-logo-sm">
                <span>📅 DETAIL <span style="color:#00aaff;">TRIP</span></span>
            </a>
            <?php require __DIR__ . '/topbar-nav.php'; ?>
            <div class="topbar-actions">
                <a href="set-budget.php" class="status-pill" style="text-decoration:none;">+ Trip Baru</a>
            </div>
        </div>
    </header>

    <main class="fluid-page">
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
            <div class="trip-grid">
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

                <div class="info-card" style="border-left-color: var(--warning);">
                    <span class="info-label">TITIK KUMPUL (TIKUM)</span>
                    <span class="info-value"><?= e($trip['titik_kumpul'] ?: 'Basecamp Bobrok') ?></span>
                    <span style="font-size: 13px; color: var(--text-muted);">
                        ⏰ Pukul <?= $jamTs ? date('H:i', $jamTs) : '20:00' ?> WIB
                    </span>
                </div>

                <div class="info-card" style="border-left-color: #e83e8c;">
                    <span class="info-label">ANGGOTA BERANGKAT</span>
                    <div style="margin-top: 8px;">
                        <?php foreach ($peserta as $p): ?>
                            <span class="member-tag">🏍️ <?= e($p) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="info-card" style="border-left-color: var(--danger); grid-column: 1 / -1;">
                    <span class="info-label">UCAPAN KESELAMATAN</span>
                    <p style="font-size: 14px; line-height: 1.6; color: #e9ecef; margin: 8px 0 0 0; font-style: italic;">
                        "<?= e($trip['pesan_safety'] ?: 'Tetap utamakan keselamatan, cek kondisi motor sebelum gas!') ?>"
                    </p>
                </div>

                <div class="info-card" style="border-left-color: var(--nitro); grid-column: 1 / -1;">
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
                        <span class="info-label" style="margin:0;">⛺ TITIK REST RUTE (<?= count($titikRest) ?>)</span>
                        <a href="tracking.php" style="font-size:12px; color:#00e5ff; text-decoration:none; font-weight:700;">Buka Radar &amp; Kelola →</a>
                    </div>
                    <?php if (!empty($titikRest)): ?>
                        <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(240px, 1fr)); gap:10px;">
                            <?php foreach ($titikRest as $rest): ?>
                                <?php $isDone = ($rest['status'] ?? '') === 'tercapai'; ?>
                                <div style="background:rgba(255,255,255,0.04); border:1px solid var(--border); border-left:3px solid <?= $isDone ? 'var(--success)' : 'var(--nitro)' ?>; border-radius:8px; padding:10px 12px;">
                                    <div style="display:flex; align-items:center; gap:6px; justify-content:space-between;">
                                        <strong style="font-size:14px; color:#fff;">R<?= (int)$rest['urutan'] ?> — <?= e($rest['nama_rest']) ?></strong>
                                        <span style="font-size:10px; font-weight:700; color:<?= $isDone ? 'var(--success)' : '#ffab73' ?>;"><?= $isDone ? 'TERCAPAI' : 'AKTIF' ?></span>
                                    </div>
                                    <?php if (!empty($rest['catatan'])): ?>
                                        <div style="font-size:12px; color:var(--text-muted); margin-top:4px;"><?= e($rest['catatan']) ?></div>
                                    <?php endif; ?>
                                    <a href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= rawurlencode($rest['latitude'] . ',' . $rest['longitude']) ?>"
                                       target="_blank" rel="noopener noreferrer"
                                       style="display:inline-block; margin-top:7px; font-size:11.5px; color:#7cc4ff; text-decoration:none; font-weight:700;">
                                        🧭 Navigasi Google Maps
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p style="font-size:13px; color:var(--text-muted); margin:0;">
                            Belum ada titik rest. Leader dapat menambahkannya langsung di halaman <a href="tracking.php" style="color:#00e5ff;">Radar Live</a> saat perjalanan.
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <div style="display:flex; flex-wrap:wrap; gap:10px; margin-top:20px;">
                <a href="tracking.php" class="btn btn-nitro" style="flex:1; min-width:220px; max-width:340px; padding:14px;">
                    📍 BUKA RADAR LIVE
                </a>
                <a href="https://www.google.com/maps/search/?api=1&amp;query=<?= $mapQuery ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary" style="flex:1; min-width:220px; max-width:340px; padding:14px;">
                    🗺️ LIHAT RUTE DI GOOGLE MAPS
                </a>
            </div>

        <?php else: ?>
            <div class="card" style="text-align: center; padding: 64px 20px;">
                <div style="font-size: 52px; margin-bottom: 10px;">☕</div>
                <h3 style="margin: 0 0 8px 0;">Belum ada trip aktif</h3>
                <p style="color: var(--text-muted); font-size: 13px; margin: 0 0 22px 0;">Waktunya ngopi dulu atau rencanakan touring berikutnya!</p>
                <a href="set-budget.php" class="btn btn-primary" style="display:inline-flex;">🚀 Buat Trip Baru</a>
            </div>
        <?php endif; ?>
    </main>

    <?php require __DIR__ . '/bottom-nav.php'; ?>

</body>
</html>
