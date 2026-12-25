<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';
$currentUserId = currentUserId();
$currentUserName = currentUserName();
$userIsLeader = isLeader($conn, $currentUserId);
$currentUserAvatar = getFotoProfilUrl(getMemberFotoProfil($conn, $currentUserId));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BOBROK HUB - Dashboard</title>
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="stylesheet" href="style.css">
    <style>
        .dashboard-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 20px;
            align-items: start;
        }
        @media (min-width: 1024px) {
            .dashboard-grid {
                grid-template-columns: minmax(0, 1.65fr) minmax(320px, 1fr);
                gap: 24px;
            }
            .radio-column {
                position: sticky;
                top: 82px;
            }
        }
        .hero-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 16px;
            padding: 28px 22px;
            background:
                radial-gradient(circle at 12% 20%, rgba(0, 149, 255, 0.30) 0%, transparent 52%),
                radial-gradient(circle at 92% 85%, rgba(255, 94, 0, 0.22) 0%, transparent 50%),
                linear-gradient(135deg, rgba(16, 20, 26, 0.96), rgba(9, 11, 15, 0.96));
            border-left: 4px solid var(--nitro);
            border-right: 1px solid rgba(0, 229, 255, 0.28);
            border-top: 1px solid rgba(0, 229, 255, 0.35);
            border-bottom: 1px solid rgba(255, 94, 0, 0.28);
            overflow: hidden;
        }
        .hero-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: repeating-linear-gradient(-45deg, var(--primary-bright) 0 10px, transparent 10px 18px, var(--nitro) 18px 26px, transparent 26px 34px);
        }
        @media (min-width: 700px) {
            .hero-card {
                flex-direction: row;
                text-align: left;
                justify-content: space-between;
                padding: 24px 28px;
            }
            .hero-left {
                display: flex;
                align-items: center;
                gap: 20px;
            }
        }
        .hero-left {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 12px;
        }
        @media (min-width: 700px) {
            .hero-left {
                flex-direction: row;
                align-items: center;
                gap: 20px;
            }
        }
        .logo-ring {
            width: 96px;
            height: 96px;
            padding: 4px;
            border-radius: 50%;
            background: conic-gradient(from 210deg, #00e5ff, #007bff, #ff5e00, #00e5ff);
            box-shadow: 0 0 34px rgba(0, 170, 255, 0.55), 0 0 18px rgba(255, 94, 0, 0.3), 0 12px 24px rgba(0, 0, 0, 0.78);
            flex-shrink: 0;
        }
        .hero-logo {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            display: block;
            background: #060709;
        }
        .hero-title {
            margin: 0 0 6px 0;
            font-size: clamp(26px, 3.2vw, 38px);
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            line-height: 1.08;
            text-shadow: 0 2px 18px rgba(0, 170, 255, 0.35);
        }
        .hero-kicker {
            font-family: var(--font-display);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: var(--nitro);
            margin-bottom: 4px;
        }
        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
        }
        @media (min-width: 700px) {
            .hero-actions { justify-content: flex-end; }
        }
        .stat-card {
            border-left: 4px solid var(--primary-bright);
            border-top: 1px solid rgba(0, 229, 255, 0.32);
        }
        .stat-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }
        .stat-amount {
            font-size: clamp(28px, 3vw, 38px);
            font-weight: 800;
            margin: 6px 0 2px;
            letter-spacing: -0.5px;
        }
        .stat-meta {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            margin-top: 14px;
        }
        .meta-pill {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 10px 12px;
            font-size: 11px;
        }
        .meta-pill .label { color: var(--text-muted); display: block; }
        .meta-pill .val { font-weight: 700; font-size: 14px; color: var(--text-main); }
        #list-belanja-container {
            margin-top: 14px;
            border-top: 1px solid var(--border);
            padding-top: 12px;
        }
        .item-belanja {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            font-size: 13px;
            margin-bottom: 6px;
            color: #d1d5db;
        }
        .item-belanja:last-child { margin-bottom: 0; }
        .menu-label { font-size: 14px; font-weight: 700; color: var(--text-main); margin-top: 2px; }
        .menu-sub { font-size: 11px; color: var(--text-muted); }
        .admin-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }
        @media (min-width: 700px) {
            .admin-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 12px;
            }
        }
        .admin-link {
            font-family: var(--font-display);
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-left: 3px solid rgba(0, 229, 255, 0.55);
            clip-path: var(--cut-sm);
            padding: 13px 14px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            display: flex;
            align-items: center;
            gap: 9px;
            transition: all 0.16s ease;
        }
        .admin-link:hover {
            border-color: var(--primary-bright);
            border-left-color: var(--nitro);
            background: var(--card-hover);
            transform: translateY(-2px);
        }
        .admin-link.danger {
            border-color: rgba(255, 46, 76, 0.4);
            border-left-color: var(--danger);
            color: #ff5c72;
        }
        .radio-card {
            padding: 16px;
            display: flex;
            flex-direction: column;
            min-height: 280px;
        }
        @media (min-width: 1024px) {
            .radio-card {
                height: calc(100dvh - 140px);
                min-height: 460px;
            }
        }
        .quick-chat-box {
            flex: 1;
            overflow-y: auto;
            font-size: 13px;
            padding-right: 4px;
            max-height: 300px;
        }
        @media (min-width: 1024px) {
            .quick-chat-box { max-height: none; }
        }
        .pesan-item {
            margin-bottom: 8px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 9px 12px;
            word-break: break-word;
        }
        .pesan-item:last-child { margin-bottom: 0; }
        .radio-form {
            display: flex;
            gap: 8px;
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid var(--border);
            flex-shrink: 0;
        }
        .radio-form input {
            flex: 1;
            min-width: 0;
            background: #0b0e11;
            border: 1px solid #2c3136;
            color: #fff;
            border-radius: 10px;
            padding: 11px 12px;
            font-size: 13px;
            outline: none;
        }
        .radio-form input:focus { border-color: var(--primary); }
        .muted-note { color: var(--text-dim); font-size: 12px; text-align: center; margin: 12px 0; }
        .app-footer {
            text-align: center;
            color: var(--text-dim);
            font-size: 11px;
            margin-top: 16px;
        }
    </style>
</head>
<body class="has-bottom-nav">

    <header class="app-topbar">
        <div class="app-topbar-inner">
            <a href="index.php" class="brand-link">
                <img src="logo.png" alt="Logo Bobrok Team" class="brand-logo-sm">
                <span>BOBROK <span style="color:#00aaff;">HUB</span></span>
            </a>
            <?php require __DIR__ . '/topbar-nav.php'; ?>
            <div class="topbar-actions" style="display:flex; align-items:center; gap:10px;">
                <a href="profil.php" title="Ganti foto profil radar" style="display:inline-flex; align-items:center; gap:6px; text-decoration:none; font-size:12px; color:#adb5bd;">
                    <img src="<?= e($currentUserAvatar) ?>" alt="<?= e($currentUserName) ?>" onerror="this.onerror=null;this.src='logo.png';" style="width:26px; height:26px; border-radius:50%; object-fit:cover; border:1.5px solid #00e5ff; background:#060709;">
                    <span>Halo, <strong style="color:#fff;"><?= e($currentUserName) ?></strong></span>
                </a>
                <a href="logout.php" style="color:#ff8fa3; text-decoration:none; font-size:11px; font-weight:700; padding:4px 9px; border:1px solid rgba(255,46,76,0.4); border-radius:6px; background:rgba(255,46,76,0.08);">Keluar</a>
            </div>
        </div>
    </header>

    <main class="fluid-page">
        <div class="dashboard-grid">
            <div class="main-column">
                <section class="card hero-card">
                    <div class="hero-left">
                        <div class="logo-ring">
                            <img src="logo.png" alt="Logo Bobrok Team" class="hero-logo">
                        </div>
                        <div>
                            <div class="hero-kicker">🏍️ Brotherhood Command Hub</div>
                            <h1 class="hero-title">BOBROK <span style="background:linear-gradient(90deg,#00e5ff,#0095ff);-webkit-background-clip:text;-webkit-text-fill-color:transparent;">TEAM</span></h1>
                            <div class="status-pill">EST. 2017 · Safety &amp; Brotherhood</div>
                        </div>
                    </div>
                    <div class="hero-actions">
                        <a href="set-budget.php" class="btn btn-nitro">🔥 Gas Trip Baru</a>
                        <a href="tracking.php" class="btn btn-primary">📍 Radar Live</a>
                    </div>
                </section>

                <section class="card stat-card" id="budget-info">
                    <div class="stat-head">
                        <small style="color:#adb5bd; letter-spacing: 0.7px; font-weight: 700;">SISA BUDGET TRIP</small>
                        <span class="status-badge" id="trip-badge" style="background:rgba(255,255,255,0.06); color:#9ca3af; border:1px solid var(--border);">MEMUAT</span>
                    </div>
                    <div class="stat-amount" id="display-sisa">Rp 0</div>
                    <div class="progress-container">
                        <div class="progress-bar" id="bar-sisa" style="width: 0%"></div>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 12px; color: #adb5bd;">
                        <span id="display-nama-trip">Memuat...</span>
                        <span id="display-persen">0%</span>
                    </div>

                    <div class="stat-meta" id="stat-meta" style="display:none;">
                        <div class="meta-pill">
                            <span class="label">Budget Awal</span>
                            <span class="val" id="display-budget-awal">Rp 0</span>
                        </div>
                        <div class="meta-pill">
                            <span class="label">Total Terpakai</span>
                            <span class="val" id="display-terpakai" style="color:#ff6b81;">Rp 0</span>
                        </div>
                    </div>

                    <div id="list-belanja-container"></div>
                </section>

                <div class="section-title"><span class="section-label">Menu Utama</span></div>
                <div class="menu-grid">
                    <a href="tracking.php" class="menu-item btn">
                        <div class="icon-chip blue">📍</div>
                        <div class="menu-label">Radar Live</div>
                        <div class="menu-sub">Posisi rombongan</div>
                    </a>
                    <a href="kas.php" class="menu-item btn">
                        <div class="icon-chip green">💰</div>
                        <div class="menu-label">Kas Besar</div>
                        <div class="menu-sub">Saldo &amp; riwayat</div>
                    </a>
                    <a href="galeri.php" class="menu-item btn">
                        <div class="icon-chip purple">🎞️</div>
                        <div class="menu-label">Galeri</div>
                        <div class="menu-sub">Momen perjalanan</div>
                    </a>
                    <a href="event.php" class="menu-item btn">
                        <div class="icon-chip amber">📅</div>
                        <div class="menu-label">Info Trip</div>
                        <div class="menu-sub">Tikum &amp; rute</div>
                    </a>
                </div>

                <div class="section-title"><span class="section-label">Kelola Tim &amp; Trip</span></div>
                <div class="admin-grid">
                    <a href="set-budget.php" class="admin-link">🚀 Mulai Trip Baru</a>
                    <a href="input-belanja.php" class="admin-link">🛒 Input Belanja</a>
                    <a href="checklist.php" class="admin-link">🎒 Checklist Logistik</a>
                    <a href="list.php" class="admin-link">👥 Daftar Anggota</a>
                    <a href="profil.php" class="admin-link">🪪 Foto Profil Radar</a>
                    <a href="upload-foto.php" class="admin-link">📸 Upload Foto</a>
                    <a href="tutup-trip.php" class="admin-link danger">🔒 Tutup Trip Aktif</a>
                </div>

                <div class="app-footer">&copy; 2026 Developed by Ruswandi | Bobrok Team</div>
            </div>

            <aside class="radio-column">
                <div class="section-title" style="margin-top:0;">
                    <span class="section-label"><span class="live-dot"></span> Sinyal Radio Live</span>
                    <div style="display:flex; align-items:center; gap:8px;">
                        <?php if ($userIsLeader): ?>
                            <button type="button" onclick="clearRadio()" style="border:1px solid rgba(255,46,76,0.45); background:rgba(255,46,76,0.12); color:#ff8fa3; border-radius:6px; padding:3px 8px; font-size:10.5px; font-weight:700; cursor:pointer; font-family:var(--font-display);">🗑️ Clear</button>
                        <?php endif; ?>
                        <a href="tracking.php" style="text-transform:uppercase; letter-spacing:0.6px; color:#00e5ff; text-decoration:none; font-size:11px;">Fullscreen →</a>
                    </div>
                </div>
                <div class="card radio-card" style="margin-bottom:0;">
                    <div class="quick-chat-box" id="chat-feed">
                        <p class="muted-note">Menghubungkan ke sinyal radio...</p>
                    </div>
                    <form class="radio-form" onsubmit="kirimRadio(event)">
                        <input type="text" id="radio-input" placeholder="Kirim pesan ke radio tim..." maxlength="500">
                        <button type="submit" class="btn btn-primary" style="padding:10px 16px;">Kirim</button>
                    </form>
                </div>
            </aside>
        </div>
    </main>

    <?php require __DIR__ . '/bottom-nav.php'; ?>

    <script>
        const CURRENT_USER_ID = <?= (int)$currentUserId ?>;

        function escapeHtml(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function formatRupiah(nominal) {
            return 'Rp ' + (Number(nominal) || 0).toLocaleString('id-ID');
        }

        function loadBudget() {
            fetch('get-budget.php')
                .then(res => {
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    return res.json();
                })
                .then(data => {
                    const sisaEl = document.getElementById('display-sisa');
                    const tripEl = document.getElementById('display-nama-trip');
                    const badgeEl = document.getElementById('trip-badge');
                    const persenEl = document.getElementById('display-persen');
                    const barEl = document.getElementById('bar-sisa');
                    const listEl = document.getElementById('list-belanja-container');
                    const metaEl = document.getElementById('stat-meta');

                    if (data.error) {
                        sisaEl.innerText = 'Rp 0';
                        sisaEl.style.color = '#f8f9fa';
                        tripEl.innerText = data.error;
                        badgeEl.className = 'status-badge';
                        badgeEl.innerText = 'STANDBY';
                        persenEl.innerText = '-';
                        barEl.style.width = '0%';
                        barEl.classList.remove('over-budget');
                        metaEl.style.display = 'none';
                        listEl.innerHTML = '<div style="display:flex; justify-content:space-between; align-items:center; gap:10px;"><small style="color:#6c757d;">Belum ada trip aktif.</small><a href="set-budget.php" style="font-size:12px; color:#00c6ff; text-decoration:none; font-weight:600;">+ Buat Trip</a></div>';
                        return;
                    }

                    const sisa = Number(data.sisa) || 0;
                    const budgetAwal = Number(data.budget_awal) || 0;
                    const terpakai = Number(data.terpakai) || 0;
                    const persenTerpakai = Number(data.persen_terpakai) || 0;
                    const persenSisaRaw = 100 - persenTerpakai;
                    const barWidth = Math.max(0, Math.min(100, persenSisaRaw));

                    badgeEl.className = 'status-badge status-online';
                    badgeEl.innerHTML = '<span class="live-dot"></span> AKTIF';
                    sisaEl.innerText = formatRupiah(sisa);
                    sisaEl.style.color = sisa < 0 ? '#ff4757' : '#f8f9fa';
                    tripEl.innerText = data.nama_trip || 'Trip Aktif';
                    metaEl.style.display = 'grid';
                    document.getElementById('display-budget-awal').innerText = formatRupiah(budgetAwal);
                    document.getElementById('display-terpakai').innerText = formatRupiah(terpakai);

                    if (sisa < 0) {
                        barEl.style.width = '100%';
                        barEl.classList.add('over-budget');
                        persenEl.innerText = 'Over budget';
                        persenEl.style.color = '#ff4757';
                    } else {
                        barEl.style.width = barWidth + '%';
                        barEl.classList.remove('over-budget');
                        persenEl.innerText = persenSisaRaw.toFixed(0) + '% Sisa';
                        persenEl.style.color = '#adb5bd';
                    }

                    if (Array.isArray(data.riwayat) && data.riwayat.length > 0) {
                        listEl.innerHTML = data.riwayat.map(item => `
                            <div class="item-belanja">
                                <span>🛒 ${escapeHtml(item.keterangan)}</span>
                                <span style="color: #ff6b81; font-weight: 700; white-space: nowrap;">- ${formatRupiah(item.nominal)}</span>
                            </div>
                        `).join('');
                    } else {
                        listEl.innerHTML = '<small style="color: #6c757d; font-size: 12px;">Belum ada pengeluaran tercatat.</small>';
                    }
                })
                .catch(() => {
                    document.getElementById('display-nama-trip').innerText = 'Gagal memuat data budget';
                });
        }

        function loadChat() {
            fetch('get-chat.php')
                .then(res => {
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    return res.json();
                })
                .then(data => {
                    const feed = document.getElementById('chat-feed');
                    if (!Array.isArray(data) || data.length === 0) {
                        feed.innerHTML = '<p class="muted-note">Belum ada pesan di radio.</p>';
                        return;
                    }
                    const atBottom = feed.scrollHeight - feed.scrollTop <= feed.clientHeight + 24;
                    feed.innerHTML = data.map(c =>
                        `<div class="pesan-item"><strong style="color:#00c6ff;">${escapeHtml(c.nama)}:</strong> ${escapeHtml(c.pesan)}</div>`
                    ).join('');
                    if (atBottom) feed.scrollTop = feed.scrollHeight;
                })
                .catch(() => {
                    document.getElementById('chat-feed').innerHTML = '<p class="muted-note">Gagal terhubung ke sinyal radio.</p>';
                });
        }

        function kirimRadio(event) {
            event.preventDefault();
            const input = document.getElementById('radio-input');
            const pesan = input.value.trim();
            if (!pesan) return;

            const fd = new FormData();
            fd.append('id_anggota', CURRENT_USER_ID);
            fd.append('pesan', pesan);

            fetch('kirim-pesan.php', { method: 'POST', body: fd })
                .then(res => res.json())
                .then(res => {
                    if (res.status === 'success') {
                        input.value = '';
                        loadChat();
                    } else {
                        alert(res.message || 'Gagal mengirim pesan.');
                    }
                })
                .catch(() => alert('Gagal mengirim pesan.'));
        }

        function clearRadio() {
            if (!confirm('Hapus semua pesan radio tim untuk seluruh anggota?')) return;
            fetch('clear-chat.php', { method: 'POST' })
                .then(res => res.json())
                .then(res => {
                    if (res.status === 'success') {
                        loadChat();
                    } else {
                        alert(res.message || 'Gagal membersihkan chat.');
                    }
                })
                .catch(() => alert('Gagal terhubung ke server.'));
        }

        loadBudget();
        loadChat();
        setInterval(loadChat, 5000);
    </script>
</body>
</html>
