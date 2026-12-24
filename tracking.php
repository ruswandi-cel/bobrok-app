<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

$currentUserId = currentUserId();
$trip = null;
try {
    $query = $conn->query("SELECT * FROM trip WHERE status = 'aktif' LIMIT 1");
    $trip = $query->fetch(PDO::FETCH_ASSOC) ?: null;
} catch (PDOException $ex) {
    error_log('tracking.php error: ' . $ex->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tracking Live - BOBROK HUB</title>
<link rel="icon" type="image/png" href="logo.png">

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>

<style>
:root {
    --bg:#0b0e11;
    --panel:#15191d;
    --accent:#00aaff;
    --success:#00ff88;
    --danger:#ff4757;
}

* { box-sizing: border-box; }
body { margin:0; font-family:sans-serif; background:var(--bg); color:white; }

.container { display:flex; height:100vh; height:100dvh; width:100%; overflow:hidden; }

/* SIDEBAR */
.sidebar {
    width:260px;
    background:var(--panel);
    border-right:1px solid #222;
    overflow-y:auto;
    flex-shrink:0;
}

.panel-header {
    padding:12px 15px;
    border-bottom:1px solid #222;
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:8px;
}

.panel-header h3 {
    margin:0;
    font-size:14px;
}

.back-btn {
    color:#adb5bd;
    text-decoration:none;
    font-size:12px;
    padding:4px 8px;
    border:1px solid #2c3136;
    border-radius:6px;
}

.member {
    padding:10px 15px;
    border-bottom:1px solid #1f1f1f;
    display:flex;
    gap:10px;
    align-items:center;
    cursor:pointer;
}

.member:hover { background:#1b2026; }

.badge {
    width:28px;
    height:28px;
    border-radius:50%;
    background:var(--accent);
    text-align:center;
    line-height:28px;
    font-size:12px;
    font-weight:bold;
    flex-shrink:0;
}

.badge.leader { background:var(--success); color:#08120c; }

.online { color:var(--success); font-size:11px; }
.offline { color:#777; font-size:11px; }

/* MAP */
.map-container { flex:1; position:relative; min-height:300px; }
#map { height:100%; width:100%; }

/* TOP */
.topbar {
    position:absolute;
    top:10px;
    left:50%;
    transform:translateX(-50%);
    background:rgba(0,0,0,0.78);
    padding:8px 16px;
    border-radius:10px;
    z-index:999;
    text-align:center;
    font-size:13px;
    max-width:90%;
}

/* INFO */
.info-box{
    position:absolute;
    bottom:80px;
    left:15px;
    background:rgba(0,0,0,0.78);
    padding:10px 12px;
    border-radius:10px;
    font-size:11px;
    z-index:999;
}

/* RADAR */
.radar-btn {
    position:absolute;
    bottom:20px;
    left:50%;
    transform:translateX(-50%);
    padding:12px 20px;
    border:none;
    border-radius:10px;
    background:var(--accent);
    color:white;
    font-weight:bold;
    cursor:pointer;
    z-index:999;
    white-space:nowrap;
}

.radar-btn.active { background:var(--success) !important; color:#08120c; }

.marker {
    border-radius:50%;
    border:2px solid white;
    display:flex;
    align-items:center;
    justify-content:center;
    font-weight:bold;
    color:#08120c;
}

/* CHAT */
.chat-panel {
    width:280px;
    background:var(--panel);
    border-left:1px solid #222;
    display:flex;
    flex-direction:column;
    flex-shrink:0;
}

.chat-messages {
    flex:1;
    overflow-y:auto;
    padding:10px;
    display:flex;
    flex-direction:column;
    gap:8px;
}

.chat-bubble {
    background:#1f2428;
    border-radius:8px;
    padding:8px 10px;
    font-size:12px;
    word-break:break-word;
}

.chat-bubble .sender {
    color:var(--accent);
    font-weight:bold;
    margin-bottom:3px;
}

.chat-bubble .time {
    color:#6c757d;
    font-size:10px;
    margin-top:3px;
}

.chat-input {
    display:flex;
    border-top:1px solid #222;
    flex-shrink:0;
}

.chat-input input {
    flex:1;
    background:#1f2428;
    border:none;
    padding:10px;
    color:white;
    font-size:13px;
    outline:none;
}

.chat-input button {
    background:var(--accent);
    border:none;
    padding:10px 14px;
    color:white;
    cursor:pointer;
    font-weight:bold;
}

.empty-note { color:#6c757d; font-size:12px; padding:12px; text-align:center; }

/* MOBILE RESPONSIVE */
@media (max-width: 768px) {
    .container { flex-direction:column; height:auto; min-height:100vh; overflow:visible; }
    .map-container { height:55vh; order:1; }
    .sidebar { width:100%; max-height:220px; border-right:none; border-top:1px solid #222; order:2; }
    .chat-panel { width:100%; height:280px; border-left:none; border-top:1px solid #222; order:3; }
    .info-box { display:none; }
}
</style>
</head>

<body>

<div class="container">

<!-- SIDEBAR -->
<div class="sidebar">
    <div class="panel-header">
        <h3>ANGGOTA (LIVE)</h3>
        <a href="index.php" class="back-btn">← Home</a>
    </div>
    <div id="member-list"><div class="empty-note">Memuat lokasi anggota...</div></div>
</div>

<!-- MAP -->
<div class="map-container">

    <div class="topbar">
        <?php if ($trip): ?>
            <?= e($trip['titik_kumpul'] ?: 'Basecamp') ?> → <?= e($trip['nama_trip']) ?><br>
            <small style="color:#00ff88;">Trip Aktif</small>
        <?php else: ?>
            Tidak ada trip aktif
        <?php endif; ?>
    </div>

    <div id="map"></div>

    <div class="info-box" id="radar-status">
        🛰️ Menunggu data posisi anggota
    </div>

    <button id="radarBtn" class="radar-btn" onclick="toggleRadar()">
        🚀 AKTIFKAN RADAR
    </button>

</div>

<!-- CHAT PANEL -->
<div class="chat-panel">
    <div class="panel-header">
        <h3>💬 CHAT TRIP</h3>
    </div>
    <div class="chat-messages" id="chat-messages"><div class="empty-note">Memuat pesan...</div></div>
    <div class="chat-input">
        <input type="text" id="chat-input" placeholder="Ketik pesan..." onkeydown="if(event.key==='Enter') kirimPesan()">
        <button onclick="kirimPesan()">➤</button>
    </div>
</div>

</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
const CURRENT_USER_ID = <?= (int)$currentUserId ?>;
let markers = {};
let routeLine = null;
let hasCentered = false;

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function haversineKm(lat1, lon1, lat2, lon2) {
    const toRad = d => d * Math.PI / 180;
    const R = 6371;
    const dLat = toRad(lat2 - lat1);
    const dLon = toRad(lon2 - lon1);
    const a = Math.sin(dLat / 2) ** 2 +
        Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) ** 2;
    return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
}

function makeMarkerIcon(user) {
    const isLeader = Boolean(user.is_leader);
    const size = isLeader ? 36 : 28;
    const bg = isLeader ? '#00ff88' : '#00aaff';
    return L.divIcon({
        className: 'custom-member-icon',
        html: `<div style="width:${size}px;height:${size}px;background:${bg};font-size:${isLeader ? 13 : 11}px;" class="marker">${escapeHtml(user.no_urut ?? '?')}</div>`,
        iconSize: [size, size],
        iconAnchor: [size / 2, size / 2]
    });
}

// INIT MAP
const map = L.map('map').setView([-6.2, 106.8], 11);

L.tileLayer('https://{s}.google.com/vt/lyrs=m,traffic&x={x}&y={y}&z={z}', {
    maxZoom: 20,
    subdomains: ['mt0', 'mt1', 'mt2', 'mt3']
}).addTo(map);

// DARK MODE MAP
const tilePane = document.querySelector('.leaflet-tile-pane');
if (tilePane) {
    tilePane.style.filter = 'invert(100%) hue-rotate(180deg)';
}

function updateRadar() {
    fetch('get-semua-lokasi.php')
        .then(res => {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.json();
        })
        .then(payload => {
            const data = Array.isArray(payload) ? payload : (payload.data || []);
            data.sort((a, b) => (Number(a.no_urut) || 0) - (Number(b.no_urut) || 0));

            const memberListEl = document.getElementById('member-list');
            const statusEl = document.getElementById('radar-status');

            if (data.length === 0) {
                memberListEl.innerHTML = '<div class="empty-note">Belum ada anggota yang membagikan lokasi.</div>';
                statusEl.innerText = '🛰️ Belum ada sinyal anggota';
                return;
            }

            const leader = data.find(u => u.is_leader) || data[0];
            let html = '';
            let coords = [];

            data.forEach(user => {
                const isOnline = Boolean(user.online);
                const onlineClass = isOnline ? 'online' : 'offline';
                const lat = parseFloat(user.latitude);
                const lng = parseFloat(user.longitude);
                const hasCoords = !Number.isNaN(lat) && !Number.isNaN(lng);

                let jarakText = '-';
                if (hasCoords && leader && !Number.isNaN(parseFloat(leader.latitude)) && !Number.isNaN(parseFloat(leader.longitude))) {
                    const d = haversineKm(parseFloat(leader.latitude), parseFloat(leader.longitude), lat, lng);
                    jarakText = user.id == leader.id ? 'Leader' : `${d.toFixed(1)} km dari leader`;
                }

                html += `
                <div class="member" data-lat="${hasCoords ? lat : ''}" data-lng="${hasCoords ? lng : ''}">
                    <div class="badge ${user.is_leader ? 'leader' : ''}">${escapeHtml(user.no_urut ?? '?')}</div>
                    <div>
                        <b>${escapeHtml(user.nama)}</b><br>
                        <span style="font-size:11px; color:#adb5bd;">${escapeHtml(jarakText)}</span><br>
                        <span class="${onlineClass}">● ${onlineClass}</span>
                    </div>
                </div>`;

                if (hasCoords) {
                    const pos = [lat, lng];
                    coords.push(pos);
                    const icon = makeMarkerIcon(user);

                    if (markers[user.id]) {
                        markers[user.id].setLatLng(pos).setIcon(icon);
                    } else {
                        markers[user.id] = L.marker(pos, { icon })
                            .addTo(map)
                            .bindPopup(`<b>${escapeHtml(user.nama)}</b>`);
                    }
                }
            });

            if (coords.length > 1) {
                if (routeLine) {
                    routeLine.setLatLngs(coords);
                } else {
                    routeLine = L.polyline(coords, { color: '#00ff88', weight: 4 }).addTo(map);
                }
            }

            if (!hasCentered && coords.length > 0) {
                map.setView(coords[0], 13);
                hasCentered = true;
            }

            const onlineCount = data.filter(u => u.online).length;
            statusEl.innerText = `🛰️ ${onlineCount}/${data.length} anggota online`;
            memberListEl.innerHTML = html;

            memberListEl.querySelectorAll('.member').forEach(el => {
                el.addEventListener('click', () => {
                    const lat = parseFloat(el.dataset.lat);
                    const lng = parseFloat(el.dataset.lng);
                    if (!Number.isNaN(lat) && !Number.isNaN(lng)) {
                        map.setView([lat, lng], 15);
                    }
                });
            });
        })
        .catch(() => {
            document.getElementById('radar-status').innerText = '⚠️ Gagal mengambil data lokasi';
        });
}

// RADAR SYSTEM
let radarInterval = null;

function kirimLokasi() {
    navigator.geolocation.getCurrentPosition(
        pos => {
            const fd = new FormData();
            fd.append('id_anggota', CURRENT_USER_ID);
            fd.append('lat', pos.coords.latitude);
            fd.append('lng', pos.coords.longitude);

            fetch('update-lokasi.php', { method: 'POST', body: fd })
                .then(() => updateRadar())
                .catch(err => console.error('Gagal kirim lokasi:', err));
        },
        () => {
            document.getElementById('radar-status').innerText = '⚠️ Gagal membaca GPS';
        },
        { enableHighAccuracy: true, timeout: 10000 }
    );
}

function toggleRadar() {
    const btn = document.getElementById('radarBtn');

    if (!radarInterval) {
        if (!navigator.geolocation) {
            alert('Browser ini tidak mendukung GPS.');
            return;
        }

        navigator.geolocation.getCurrentPosition(
            () => {
                btn.innerHTML = '🛰️ RADAR AKTIF';
                btn.classList.add('active');
                kirimLokasi();
                radarInterval = setInterval(kirimLokasi, 5000);
            },
            () => {
                alert('GPS tidak diizinkan! Aktifkan izin lokasi di browser.');
            },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    } else {
        clearInterval(radarInterval);
        radarInterval = null;
        btn.innerHTML = '🚀 AKTIFKAN RADAR';
        btn.classList.remove('active');
    }
}

// CHAT
function loadChat() {
    fetch('get-chat.php')
        .then(res => {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.json();
        })
        .then(data => {
            const box = document.getElementById('chat-messages');
            if (!Array.isArray(data) || data.length === 0) {
                box.innerHTML = '<div class="empty-note">Belum ada pesan.</div>';
                return;
            }
            const atBottom = box.scrollHeight - box.scrollTop <= box.clientHeight + 20;
            box.innerHTML = data.map(c => {
                const dateObj = c.created_at ? new Date(String(c.created_at).replace(' ', 'T')) : null;
                const t = (dateObj && !Number.isNaN(dateObj.getTime()))
                    ? dateObj.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
                    : '';
                return `<div class="chat-bubble">
                    <div class="sender">${escapeHtml(c.nama)}</div>
                    <div>${escapeHtml(c.pesan)}</div>
                    ${t ? `<div class="time">${escapeHtml(t)}</div>` : ''}
                </div>`;
            }).join('');
            if (atBottom) box.scrollTop = box.scrollHeight;
        })
        .catch(() => {});
}

function kirimPesan() {
    const input = document.getElementById('chat-input');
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

loadChat();
updateRadar();
setInterval(loadChat, 5000);
setInterval(updateRadar, 5000);
</script>

</body>
</html>
