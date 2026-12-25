<?php
require_once __DIR__ . '/auth.php';
cekLogin();
require_once __DIR__ . '/db.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: list.php');
    exit;
}

$id = (int)$_GET['id'];
$viewerIsLeader = isLeader($conn);

$stmt = $conn->prepare("SELECT * FROM anggota WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    http_response_code(404);
    die('Anggota tidak ditemukan!');
}

$error = '';
if (isset($_POST['update'])) {
    $nama = trim((string)($_POST['nama'] ?? ''));
    $status = (string)($_POST['status'] ?? '');
    $role = (string)($_POST['role'] ?? 'member');
    $noUrut = isset($_POST['no_urut']) && is_numeric($_POST['no_urut']) ? max(1, (int)$_POST['no_urut']) : 1;

    if ($nama === '') {
        $error = 'Nama tidak boleh kosong!';
    } elseif (!in_array($status, ['online', 'offline'], true)) {
        $error = 'Status tidak valid!';
    } elseif (!in_array($role, ['leader', 'member'], true)) {
        $error = 'Role tidak valid!';
    } else {
        try {
            $update = $conn->prepare("UPDATE anggota SET nama = ?, status = ?, role = ?, no_urut = ? WHERE id = ?");
            $update->execute([$nama, $status, $role, $noUrut, $id]);
            if ($viewerIsLeader && !empty($_POST['reset_pin'])) {
                $conn->prepare("UPDATE anggota SET password_hash = NULL WHERE id = ?")->execute([$id]);
            }
            echo "<script>alert('Data berhasil diupdate!'); window.location='list.php';</script>";
            exit;
        } catch (PDOException $ex) {
            if ($ex->getCode() === '42S22') {
                try {
                    $update = $conn->prepare("UPDATE anggota SET nama = ?, status = ?, no_urut = ? WHERE id = ?");
                    $update->execute([$nama, $status, $noUrut, $id]);
                    echo "<script>alert('Data diupdate (jalankan migrate-tracking.sql untuk menyimpan role Leader).'); window.location='list.php';</script>";
                    exit;
                } catch (PDOException $inner) {
                    error_log('edit.php fallback error: ' . $inner->getMessage());
                }
            }
            error_log('edit.php error: ' . $ex->getMessage());
            $error = 'Gagal update data!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Anggota - BOBROK HUB</title>
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="stylesheet" href="style.css">
    <style>
        body { display: flex; justify-content: center; align-items: center; padding: 20px; min-height: 100vh; }
        .form-card { width: 100%; max-width: 380px; }
        label { font-size: 12px; color: var(--text-muted); display: block; margin-top: 12px; }
        input, select {
            width: 100%;
            padding: 12px;
            margin-top: 6px;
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
            margin-bottom: 12px;
        }
        .back-link { display: block; text-align: center; margin-top: 15px; color: #adb5bd; text-decoration: none; font-size: 14px; }
    </style>
</head>
<body>
    <div class="card form-card">
        <h3 style="margin-top:0;">Edit @<?= e($user['username']) ?></h3>

        <?php if ($error !== ''): ?>
            <div class="err"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <label for="nama">Nama Lengkap</label>
            <input id="nama" type="text" name="nama" value="<?= e($user['nama']) ?>" required>

            <label for="no_urut">Nomor Urut Konvoi</label>
            <input id="no_urut" type="number" name="no_urut" min="1" step="1" value="<?= (int)($user['no_urut'] ?? 1) ?>" required>

            <label for="role">Role Perjalanan</label>
            <select id="role" name="role">
                <option value="member" <?= ($user['role'] ?? 'member') !== 'leader' ? 'selected' : '' ?>>Anggota</option>
                <option value="leader" <?= ($user['role'] ?? '') === 'leader' ? 'selected' : '' ?>>👑 Leader (Dapat membuat titik rest)</option>
            </select>

            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="online" <?= ($user['status'] ?? '') === 'online' ? 'selected' : '' ?>>Online</option>
                <option value="offline" <?= ($user['status'] ?? '') === 'offline' ? 'selected' : '' ?>>Offline</option>
            </select>

            <?php if ($viewerIsLeader): ?>
                <label style="display:flex; align-items:center; gap:8px; margin-top:16px; color:#ffc59e; cursor:pointer;">
                    <input type="checkbox" name="reset_pin" value="1" style="width:auto; margin:0;">
                    <span>Reset PIN anggota (bisa buat PIN baru saat login berikutnya)</span>
                </label>
            <?php endif; ?>

            <button type="submit" name="update" class="btn btn-primary" style="width:100%; margin-top:20px;">Simpan Perubahan</button>
            <a href="list.php" class="back-link">Batal</a>
        </form>
    </div>
</body>
</html>
