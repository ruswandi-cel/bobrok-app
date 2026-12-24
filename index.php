<?php
require_once __DIR__ . '/db.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BOBROK HUB - Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .hero-section {
            padding: 32px 20px 24px;
            text-align: center;
            background: linear-gradient(180deg, #15191d 0%, #080a0c 100%);
        }
        .brand-emblem {
            width: 72px;
            height: 72px;
            margin: 0 auto;
            border-radius: 50%;
            background: linear-gradient(135deg, #007bff, #00c6ff);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            font-weight: 800;
            color: #fff;
            box-shadow: 0 8px 24px rgba(0, 123, 255, 0.35);
        }
        .page-wrap {
            max-width: 680px;
            margin: 0 auto;
            padding: 0 20px 36px;
        }
        .stat-card { border-left: 4px solid var(--primary); }
        .quick-chat-box {
            background: #15191d;
            border: 1px solid #2c3136;
            border-radius: 12px;
            padding: 15px;
            margin-top: 12px;
            max-height: 180px;
            overflow-y: auto;
            font-size: 13px;
        }
        .pesan-item {
            margin-bottom: 8px;
            border-bottom: 1px solid #2c3136;
            padding-bottom: 6px;
            word-break: break-word;
        }
        .pesan-item:last-child { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }
        #list-belanja-container {
            margin-top: 12px;
            border-top: 1px solid #2c3136;
            padding-top: 10px;
        }
        .item-belanja {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            font-size: 12px;
            margin-bottom: 5px;
            color: #adb5bd;
        }
        .menu-icon { font-size: 24px; line-height: 1; }
        .menu-label { font-size: 13px; margin-top: 6px; color: var(--text-main); }
        .muted-note { color: #6c757d; font-size: 12px; text-align: center; }
        .admin-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }
        .admin-link {
            background: #15191d;
            border: 1px solid #2c3136;
            border-radius: 10px;
            padding: 12px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: border-color 0.2s ease;
        }
        .admin-link:hover { border-color: var(--primary); }
        .admin-link.danger { border-color: rgba(255, 71, 87, 0.35); color: #ff6b81; }
        .app-footer {
            text-align: center;
            color: #6c757d;
            font-size: 11px;
            margin-top: 28px;
        }
    </style>
</head>
<body>

    <div class="hero-section">
        <div class="brand-emblem" aria-label="Bobrok Logo">B</div>
        <h2 style="margin: 12px 0 4px 0;">BOBROK <span style="color:#007bff;">TEAM</span></h2>
        <p style="color:#6c757d; font-size: 12px; margin: 0;">EST. 2017 - Safety &amp; Brotherhood</p>
    </div>

    <div class="page-wrap">
        <div class="card stat-card" id="budget-info">
            <small style="color:#adb5bd; letter-spacing: 0.6px;">SISA BUDGET TRIP</small>
            <div style="font-size: 28px; font-weight: bold; margin: 6px 0;" id="display-sisa">Rp 0</div>
            <div class="progress-container">
                <div class="progress-bar" id="bar-sisa" style="width: 0%"></div>
            </div>
            <div style="display: flex; justify-content: space-between; margin-top: 8px; font-size: 12px; color: #adb5bd;">
                <span id="display-nama-trip">Memuat...</span>
                <span id="display-persen">0%</span>
            </div>

            <div id="list-belanja-container"></div>
        </div>

        <div class="section-title">Menu Utama</div>
        <div class="menu-grid">
            <a href="tracking.php" class="menu-item btn">
                <div class="menu-icon">📍</div>
                <div class="menu-label">Radar Live</div>
            </a>
            <a href="kas.php" class="menu-item btn">
                <div class="menu-icon">💰</div>
                <div class="menu-label">Kas Besar</div>
            </a>
            <a href="galeri.php" class="menu-item btn">
                <div class="menu-icon">🎞️</div>
                <div class="menu-label">Galeri</div>
            </a>
            <a href="event.php" class="menu-item btn">
                <div class="menu-icon">📅</div>
                <div class="menu-label">Info Trip</div>
            </a>
        </div>

        <div class="section-title">Kelola Tim &amp; Trip</div>
        <div class="admin-grid">
            <a href="set-budget.php" class="admin-link">🚀 Mulai Trip Baru</a>
            <a href="input-belanja.php" class="admin-link">🛒 Input Belanja</a>
            <a href="checklist.php" class="admin-link">🎒 Checklist Logistik</a>
            <a href="list.php" class="admin-link">👥 Daftar Anggota</a>
            <a href="upload-foto.php" class="admin-link">📸 Upload Foto</a>
            <a href="tutup-trip.php" class="admin-link danger">🔒 Tutup Trip Aktif</a>
        </div>

        <div class="section-title">Sinyal Radio (Chat Terbaru)</div>
        <div class="quick-chat-box" id="chat-feed">
            <p class="muted-note">Menghubungkan ke sinyal radio...</p>
        </div>

        <div class="app-footer">&copy; 2026 Developed by Ruswandi | Bobrok Team</div>
    </div>

    <script>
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
                    const persenEl = document.getElementById('display-persen');
                    const barEl = document.getElementById('bar-sisa');
                    const listEl = document.getElementById('list-belanja-container');

                    if (data.error) {
                        sisaEl.innerText = 'Rp 0';
                        tripEl.innerText = data.error;
                        persenEl.innerText = '-';
                        barEl.style.width = '0%';
                        barEl.classList.remove('over-budget');
                        listEl.innerHTML = '<small style="color:#6c757d; font-size:11px;">Belum ada trip aktif.</small>';
                        return;
                    }

                    const sisa = Number(data.sisa) || 0;
                    const persenTerpakai = Number(data.persen_terpakai) || 0;
                    const persenSisaRaw = 100 - persenTerpakai;
                    const barWidth = Math.max(0, Math.min(100, persenSisaRaw));

                    sisaEl.innerText = formatRupiah(sisa);
                    sisaEl.style.color = sisa < 0 ? '#ff4757' : '#f8f9fa';
                    tripEl.innerText = data.nama_trip || 'Trip Aktif';
                    barEl.style.width = barWidth + '%';

                    if (sisa < 0) {
                        barEl.style.width = '100%';
                        barEl.classList.add('over-budget');
                        persenEl.innerText = 'Over budget';
                        persenEl.style.color = '#ff4757';
                    } else {
                        barEl.classList.remove('over-budget');
                        persenEl.innerText = persenSisaRaw.toFixed(0) + '% Sisa';
                        persenEl.style.color = '#adb5bd';
                    }

                    if (Array.isArray(data.riwayat) && data.riwayat.length > 0) {
                        listEl.innerHTML = data.riwayat.map(item => `
                            <div class="item-belanja">
                                <span>🛒 ${escapeHtml(item.keterangan)}</span>
                                <span style="color: #ff4757; font-weight: bold; white-space: nowrap;">- ${formatRupiah(item.nominal)}</span>
                            </div>
                        `).join('');
                    } else {
                        listEl.innerHTML = '<small style="color: #6c757d; font-size: 11px;">Belum ada pengeluaran</small>';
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
                    feed.innerHTML = data.map(c =>
                        `<div class="pesan-item"><strong>${escapeHtml(c.nama)}:</strong> ${escapeHtml(c.pesan)}</div>`
                    ).join('');
                })
                .catch(() => {
                    document.getElementById('chat-feed').innerHTML = '<p class="muted-note">Gagal terhubung ke sinyal radio.</p>';
                });
        }

        loadBudget();
        loadChat();
        setInterval(loadChat, 5000);
    </script>
</body>
</html>
