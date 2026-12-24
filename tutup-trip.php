<?php
require_once __DIR__ . '/auth.php';
cekLogin();
require_once __DIR__ . '/db.php';

$trip = null;
try {
    $st = $conn->query("SELECT * FROM trip WHERE status = 'aktif' LIMIT 1");
    $trip = $st->fetch(PDO::FETCH_ASSOC) ?: null;
} catch (PDOException $ex) {
    error_log('tutup-trip.php load error: ' . $ex->getMessage());
}

$total_belanja = 0;
$sisa = 0;

if ($trip) {
    $id_t = (int)$trip['id_trip'];
    $qB = $conn->prepare("SELECT SUM(nominal) AS total FROM belanja WHERE id_trip = ?");
    $qB->execute([$id_t]);
    $total_belanja = (int)($qB->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
    $sisa = (int)$trip['budget_awal'] - $total_belanja;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['konfirmasi_tutup'])) {
    if (!$trip) {
        $error = 'Tidak ada trip aktif yang bisa ditutup.';
    } else {
        try {
            $conn->beginTransaction();

            $conn->prepare("UPDATE trip SET status = 'selesai' WHERE id_trip = ?")->execute([$id_t]);

            if ($sisa > 0) {
                $msg = 'Sisa dana dari trip: ' . $trip['nama_trip'];
                $insKas = $conn->prepare("INSERT INTO kas_besar (jumlah, keterangan) VALUES (?, ?)");
                $insKas->execute([$sisa, $msg]);
                $info = 'Trip ditutup! Sisa Rp ' . number_format($sisa, 0, ',', '.') . ' telah dipindah ke Kas Besar.';
            } else {
                $info = 'Trip ditutup! Tidak ada sisa dana yang dipindahkan ke Kas Besar.';
            }

            $conn->commit();
            $jsInfo = json_encode($info, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
            echo "<script>alert($jsInfo); window.location='index.php';</script>";
            exit;
        } catch (Throwable $ex) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            error_log('tutup-trip.php close error: ' . $ex->getMessage());
            $error = 'Gagal menutup trip!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tutup Trip - BOBROK HUB</title>
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="stylesheet" href="style.css">
    <style>
        body { display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px; }
        .card-close { width: 100%; max-width: 440px; border-top: 5px solid var(--danger); }
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #2c3136;
            font-size: 14px;
        }
        .summary-row:last-of-type { border-bottom: none; font-weight: bold; }
        .err {
            background: rgba(255, 71, 87, 0.12);
            color: #ff6b81;
            border: 1px solid rgba(255, 71, 87, 0.4);
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 12px;
        }
        .back-link { display: block; text-align: center; margin-top: 14px; color: #adb5bd; text-decoration: none; font-size: 13px; }
    </style>
</head>
<body>
    <div class="card card-close">
        <h2 style="margin-top:0; text-align:center;">🔒 Tutup Trip Aktif</h2>

        <?php if ($error !== ''): ?>
            <div class="err"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($trip): ?>
            <p style="font-size:13px; color:#adb5bd; text-align:center; margin-bottom:18px;">
                Trip <strong><?= e($trip['nama_trip']) ?></strong> akan ditandai selesai.
                <?php if ($sisa > 0): ?>
                    Sisa dana akan dipindahkan ke Kas Besar.
                <?php endif; ?>
            </p>

            <div class="summary-row">
                <span>Budget Awal</span>
                <span>Rp <?= number_format((int)$trip['budget_awal'], 0, ',', '.') ?></span>
            </div>
            <div class="summary-row">
                <span>Total Belanja</span>
                <span style="color:#ff6b81;">- Rp <?= number_format($total_belanja, 0, ',', '.') ?></span>
            </div>
            <div class="summary-row">
                <span>Sisa Dana</span>
                <span style="color:<?= $sisa >= 0 ? '#2ecc71' : '#ff4757' ?>;">
                    Rp <?= number_format($sisa, 0, ',', '.') ?>
                </span>
            </div>

            <form method="POST" style="margin-top:20px;" onsubmit="return confirm('Yakin menutup trip ini?');">
                <button type="submit" name="konfirmasi_tutup" class="btn btn-danger" style="width:100%;">
                    🔒 Konfirmasi Tutup Trip
                </button>
            </form>
        <?php else: ?>
            <p style="text-align:center; color:#6c757d;">Tidak ada trip aktif yang bisa ditutup.</p>
        <?php endif; ?>

        <a href="index.php" class="back-link">← Kembali ke Dashboard</a>
    </div>
</body>
</html>
