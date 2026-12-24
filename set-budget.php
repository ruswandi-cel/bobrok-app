<?php
require_once __DIR__ . '/auth.php';
cekLogin();
require_once __DIR__ . '/db.php';

$daftar_anggota = [];
try {
    $query_anggota = $conn->query("SELECT nama FROM anggota ORDER BY nama ASC");
    $daftar_anggota = $query_anggota->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $ex) {
    error_log('set-budget.php anggota error: ' . $ex->getMessage());
}

$error = '';
if (isset($_POST['submit'])) {
    $nama = trim((string)($_POST['nama_trip'] ?? ''));
    $budget = isset($_POST['budget']) && is_numeric($_POST['budget']) ? (int)$_POST['budget'] : 0;
    $tanggal = trim((string)($_POST['tanggal_trip'] ?? ''));
    $tikum = trim((string)($_POST['titik_kumpul'] ?? ''));
    $jam = trim((string)($_POST['jam_kumpul'] ?? ''));
    $safety = trim((string)($_POST['pesan_safety'] ?? ''));

    $pesertaArr = isset($_POST['peserta']) && is_array($_POST['peserta'])
        ? array_filter(array_map('trim', $_POST['peserta']), fn($p) => $p !== '')
        : [];
    $peserta = !empty($pesertaArr) ? implode(', ', $pesertaArr) : 'Semua Anggota';

    if ($nama === '' || $budget <= 0 || $tanggal === '' || $tikum === '' || $jam === '') {
        $error = 'Mohon lengkapi semua data trip dan pastikan budget lebih dari 0!';
    } else {
        try {
            $conn->beginTransaction();
            $conn->query("UPDATE trip SET status = 'selesai' WHERE status = 'aktif'");

            $sql = "INSERT INTO trip (nama_trip, budget_awal, tanggal_trip, titik_kumpul, jam_kumpul, pesan_safety, peserta_trip, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'aktif')";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$nama, $budget, $tanggal, $tikum, $jam, $safety, $peserta]);
            $conn->commit();

            echo "<script>alert('Trip Baru Dimulai! Hati-hati di jalan!'); window.location='index.php';</script>";
            exit;
        } catch (PDOException $ex) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            error_log('set-budget.php insert error: ' . $ex->getMessage());
            $error = 'Gagal membuat trip baru!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mulai Trip Baru - BOBROK HUB</title>
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="stylesheet" href="style.css">
    <style>
        body { padding: 20px; }
        .card-trip { max-width: 460px; margin: auto; border-top: 5px solid #007bff; }
        h2 { margin-top: 0; text-align: center; color: #007bff; font-size: 20px; }
        label { font-size: 12px; color: #adb5bd; display: block; margin-top: 15px; font-weight: bold; text-transform: uppercase; }
        input, textarea {
            width: 100%;
            padding: 12px;
            margin-top: 5px;
            background: #0b0e11;
            border: 1px solid #2c3136;
            color: white;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
        }
        .checkbox-group {
            background: #0b0e11;
            padding: 10px;
            border-radius: 8px;
            border: 1px solid #2c3136;
            margin-top: 5px;
            max-height: 150px;
            overflow-y: auto;
        }
        .checkbox-item { display: flex; align-items: center; gap: 10px; margin-bottom: 8px; font-size: 14px; }
        .checkbox-item:last-child { margin-bottom: 0; }
        .checkbox-item input { width: auto; margin: 0; cursor: pointer; }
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
    <div class="card card-trip">
        <h2>🚀 RENCANA TRIP BARU</h2>

        <?php if ($error !== ''): ?>
            <div class="err"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <label for="budget">1. Total Anggaran Trip (Rp)</label>
            <input id="budget" type="number" name="budget" placeholder="Input budget operasional" min="1" step="1" required>

            <label for="nama_trip">2. Lokasi Tujuan</label>
            <input id="nama_trip" type="text" name="nama_trip" placeholder="Contoh: Bukit Cita-Cita" required>

            <label for="tanggal_trip">3. Tanggal Keberangkatan</label>
            <input id="tanggal_trip" type="date" name="tanggal_trip" required>

            <label>4. Anggota yang Berangkat</label>
            <div class="checkbox-group">
                <?php if (!empty($daftar_anggota)): ?>
                    <?php foreach ($daftar_anggota as $agt): ?>
                    <label class="checkbox-item" style="margin-top:0; font-weight:normal; text-transform:none; color:#f8f9fa;">
                        <input type="checkbox" name="peserta[]" value="<?= e($agt['nama']) ?>">
                        <span><?= e($agt['nama']) ?></span>
                    </label>
                    <?php endforeach; ?>
                <?php else: ?>
                    <small style="color:#6c757d;">Belum ada anggota terdaftar.</small>
                <?php endif; ?>
            </div>

            <label>5. Titik Kumpul &amp; Jam</label>
            <div style="display: flex; gap: 10px;">
                <input type="text" name="titik_kumpul" placeholder="Lokasi Kumpul" style="flex: 2;" required>
                <input type="time" name="jam_kumpul" style="flex: 1;" required>
            </div>

            <label for="pesan_safety">6. Ucapan Keselamatan</label>
            <textarea id="pesan_safety" name="pesan_safety" rows="2" placeholder="Tulis ucapan keselamatan untuk tim..."></textarea>

            <button type="submit" name="submit" class="btn btn-primary" style="width:100%; margin-top:22px; font-size:15px;">
                MULAI TRIP SEKARANG!
            </button>
            <a href="index.php" class="back-link">← Batal &amp; Kembali</a>
        </form>
    </div>
</body>
</html>
