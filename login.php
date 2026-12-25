<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

$next = safeNextPath((string)($_GET['next'] ?? $_POST['next'] ?? 'index.php'));

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . $next);
    exit;
}

$hasPasswordCol = true;
$members = [];
try {
    $stmt = $conn->query("
        SELECT id, nama, username, no_urut, role,
               (password_hash IS NOT NULL AND password_hash <> '') AS has_pin
        FROM anggota
        ORDER BY no_urut ASC, nama ASC
    ");
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $ex) {
    if ($ex->getCode() === '42S22') {
        $hasPasswordCol = false;
        try {
            $stmt = $conn->query("
                SELECT id, nama, username, no_urut, 'member' AS role, 0 AS has_pin
                FROM anggota
                ORDER BY no_urut ASC, nama ASC
            ");
            $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $inner) {
            error_log('login.php fallback members error: ' . $inner->getMessage());
        }
    } else {
        error_log('login.php members error: ' . $ex->getMessage());
    }
}

$error = '';
$selectedUsername = trim((string)($_POST['username'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = strtolower(trim((string)($_POST['username'] ?? '')));
    $pin = (string)($_POST['pin'] ?? '');
    $pinConfirm = (string)($_POST['pin_confirm'] ?? '');

    if ($username === '') {
        $error = 'Pilih nama anggota atau masukkan username.';
    } else {
        try {
            if ($hasPasswordCol) {
                $stmt = $conn->prepare("SELECT id, nama, username, role, password_hash FROM anggota WHERE LOWER(username) = ? LIMIT 1");
                $stmt->execute([$username]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                $stmt = $conn->prepare("SELECT id, nama, username FROM anggota WHERE LOWER(username) = ? LIMIT 1");
                $stmt->execute([$username]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
            }

            if (!$user) {
                $error = 'Anggota dengan username tersebut tidak ditemukan.';
            } elseif ($hasPasswordCol) {
                $storedHash = (string)($user['password_hash'] ?? '');
                if ($storedHash !== '') {
                    if ($pin === '' || !password_verify($pin, $storedHash)) {
                        $error = 'PIN / password salah.';
                    }
                } else {
                    // Aktivasi pertama kali: wajib buat PIN baru
                    if (mb_strlen($pin) < 4) {
                        $error = 'Akun belum memiliki PIN. Buat PIN baru minimal 4 karakter.';
                    } elseif ($pinConfirm !== '' && $pin !== $pinConfirm) {
                        $error = 'Konfirmasi PIN tidak cocok.';
                    } else {
                        $newHash = password_hash($pin, PASSWORD_DEFAULT);
                        $savePin = $conn->prepare("UPDATE anggota SET password_hash = ? WHERE id = ?");
                        $savePin->execute([$newHash, (int)$user['id']]);
                    }
                }
            }

            if ($error === '' && $user) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['nama'] = (string)$user['nama'];
                $_SESSION['username'] = (string)$user['username'];

                try {
                    $conn->prepare("UPDATE anggota SET status = 'online' WHERE id = ?")
                        ->execute([(int)$user['id']]);
                } catch (PDOException $statusEx) {
                    error_log('login status update error: ' . $statusEx->getMessage());
                }

                header('Location: ' . $next);
                exit;
            }
        } catch (PDOException $ex) {
            error_log('login.php post error: ' . $ex->getMessage());
            $error = 'Terjadi kesalahan saat proses login.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Anggota - BOBROK HUB</title>
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            min-height: 100dvh;
            padding: 20px 14px;
        }
        .login-wrap {
            width: 100%;
            max-width: 420px;
        }
        .login-card {
            background: var(--card-bg);
            border: 1px solid var(--border-strong);
            border-top: 3px solid var(--cyan, #00e5ff);
            clip-path: var(--cut);
            padding: 26px 24px 24px;
            box-shadow: var(--glass-shadow);
            backdrop-filter: blur(14px);
        }
        .login-brand {
            text-align: center;
            margin-bottom: 18px;
        }
        .login-brand img {
            width: 68px;
            height: 68px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary-bright);
            box-shadow: 0 0 22px var(--primary-glow);
            margin-bottom: 10px;
        }
        .login-brand h1 {
            margin: 0;
            font-size: 22px;
            letter-spacing: 0.8px;
        }
        .login-brand p {
            margin: 4px 0 0;
            font-size: 12.5px;
            color: var(--text-muted);
        }
        .field-label {
            display: block;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.7px;
            text-transform: uppercase;
            color: var(--text-muted);
            margin: 14px 0 6px;
        }
        .field-input {
            width: 100%;
            background: #090c10;
            border: 1px solid #2b323d;
            color: #fff;
            border-radius: 8px;
            padding: 12px;
            font-size: 14.5px;
            font-family: inherit;
            outline: none;
            transition: 0.15s;
        }
        .field-input:focus {
            border-color: var(--primary-bright);
            box-shadow: 0 0 0 3px rgba(0, 229, 255, 0.12);
        }
        .pin-hint {
            margin-top: 8px;
            padding: 9px 11px;
            border-radius: 8px;
            font-size: 12px;
            line-height: 1.4;
            background: rgba(0, 149, 255, 0.1);
            border: 1px solid rgba(0, 229, 255, 0.28);
            color: #9ed8ff;
        }
        .pin-hint.setup {
            background: rgba(255, 94, 0, 0.12);
            border-color: rgba(255, 94, 0, 0.4);
            color: #ffc59e;
        }
        .warn-box {
            margin-bottom: 12px;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 12.5px;
            background: rgba(255, 179, 0, 0.12);
            border: 1px solid rgba(255, 179, 0, 0.42);
            color: #ffd54f;
        }
        .err-box {
            margin-bottom: 12px;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 13px;
            background: rgba(255, 46, 76, 0.14);
            border: 1px solid rgba(255, 46, 76, 0.45);
            color: #ff8fa3;
        }
        .login-btn {
            width: 100%;
            margin-top: 18px;
            padding: 13px;
            font-size: 14.5px;
            letter-spacing: 0.6px;
        }
        .login-foot {
            text-align: center;
            margin-top: 14px;
            font-size: 11.5px;
            color: var(--text-dim);
        }
        #confirm-group { display: none; }
    </style>
</head>
<body>
    <div class="login-wrap">
        <div class="login-card">
            <div class="login-brand">
                <img src="logo.png" alt="Logo Bobrok Team">
                <h1>BOBROK <span style="color:#00e5ff;">HUB</span></h1>
                <p>Masuk dengan akun anggota agar posisi GPS &amp; chat sesuai nama Anda</p>
            </div>

            <?php if (!$hasPasswordCol): ?>
                <div class="warn-box">
                    ⚠️ Database belum dimigrasi. Jalankan <b>migrate-tracking.sql</b> agar fitur PIN/password &amp; role Leader aktif penuh.
                </div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="err-box">⚠️ <?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php?next=<?= rawurlencode($next) ?>" autocomplete="on">
                <input type="hidden" name="next" value="<?= e($next) ?>">

                <?php if (!empty($members)): ?>
                    <label class="field-label" for="member-select">Pilih Nama Anggota</label>
                    <select id="member-select" class="field-input">
                        <option value="">-- Pilih dari daftar (<?= count($members) ?> anggota) --</option>
                        <?php foreach ($members as $m): ?>
                            <?php
                            $u = (string)$m['username'];
                            $isSel = strtolower($selectedUsername) === strtolower($u);
                            $leaderTag = (($m['role'] ?? '') === 'leader') ? ' [LEADER]' : '';
                            ?>
                            <option value="<?= e($u) ?>"
                                    data-has-pin="<?= !empty($m['has_pin']) ? '1' : '0' ?>"
                                    <?= $isSel ? 'selected' : '' ?>>
                                #<?= (int)$m['no_urut'] ?> — <?= e($m['nama']) ?><?= $leaderTag ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>

                <label class="field-label" for="username">Username</label>
                <input id="username" name="username" type="text" class="field-input"
                       placeholder="Contoh: ruswandi, erwan, manyir..."
                       value="<?= e($selectedUsername) ?>"
                       autocapitalize="none" autocorrect="off" required>

                <?php if ($hasPasswordCol): ?>
                    <label class="field-label" for="pin" id="pin-label">PIN / Password</label>
                    <input id="pin" name="pin" type="password" class="field-input"
                           placeholder="Masukkan PIN atau password"
                           minlength="4" autocomplete="current-password" required>

                    <div id="confirm-group">
                        <label class="field-label" for="pin_confirm">Konfirmasi PIN Baru</label>
                        <input id="pin_confirm" name="pin_confirm" type="password" class="field-input"
                               placeholder="Ulangi PIN baru" minlength="4" autocomplete="new-password">
                    </div>

                    <div id="pin-hint" class="pin-hint">
                        ℹ️ Login pertama kali? Masukkan PIN baru (min. 4 karakter) untuk mengaktifkan akun Anda.
                    </div>
                <?php endif; ?>

                <button type="submit" class="btn btn-primary login-btn">
                    🚀 MASUK &amp; BUKA <?= $next === 'tracking.php' ? 'RADAR LIVE' : 'DASHBOARD' ?>
                </button>
            </form>

            <div class="login-foot">
                Lupa PIN? Minta Leader mereset PIN di menu Anggota.
            </div>
        </div>
    </div>

    <script>
        const selectEl = document.getElementById('member-select');
        const userEl = document.getElementById('username');
        const pinLabel = document.getElementById('pin-label');
        const pinInput = document.getElementById('pin');
        const confirmGroup = document.getElementById('confirm-group');
        const confirmInput = document.getElementById('pin_confirm');
        const hintEl = document.getElementById('pin-hint');

        function updatePinHint() {
            if (!hintEl || !selectEl) return;
            const uname = userEl.value.trim().toLowerCase();
            let matched = null;
            for (const opt of selectEl.options) {
                if (opt.value && opt.value.toLowerCase() === uname) {
                    matched = opt;
                    break;
                }
            }
            if (!matched) {
                hintEl.className = 'pin-hint';
                hintEl.textContent = 'ℹ️ Login pertama kali? Masukkan PIN baru (min. 4 karakter) untuk mengaktifkan akun Anda.';
                confirmGroup.style.display = 'none';
                confirmInput.required = false;
                pinLabel.textContent = 'PIN / Password';
                pinInput.placeholder = 'Masukkan PIN atau password';
                return;
            }
            if (matched.dataset.hasPin === '1') {
                hintEl.className = 'pin-hint';
                hintEl.textContent = '🔒 Akun ini sudah aktif. Masukkan PIN / password Anda.';
                confirmGroup.style.display = 'none';
                confirmInput.required = false;
                pinLabel.textContent = 'PIN / Password';
                pinInput.placeholder = 'Masukkan PIN atau password';
                pinInput.autocomplete = 'current-password';
            } else {
                hintEl.className = 'pin-hint setup';
                hintEl.textContent = '✨ Login pertama! Buat PIN baru (minimal 4 karakter) agar akun Anda aman saat trip.';
                confirmGroup.style.display = 'block';
                confirmInput.required = true;
                pinLabel.textContent = 'Buat PIN Baru (Min. 4 karakter)';
                pinInput.placeholder = 'Contoh: 1234 atau kata sandi';
                pinInput.autocomplete = 'new-password';
            }
        }

        if (selectEl) {
            selectEl.addEventListener('change', () => {
                if (selectEl.value) {
                    userEl.value = selectEl.value;
                }
                updatePinHint();
                if (selectEl.value && pinInput) {
                    pinInput.focus();
                }
            });
        }
        if (userEl) {
            userEl.addEventListener('input', updatePinHint);
        }
        updatePinHint();
    </script>
</body>
</html>
