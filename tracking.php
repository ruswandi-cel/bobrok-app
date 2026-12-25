<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

$currentUserId = currentUserId();
$currentUserName = currentUserName();
$userIsLeader = isLeader($conn, $currentUserId);
$currentUserAvatar = getFotoProfilUrl(getMemberFotoProfil($conn, $currentUserId));
$trip = getActiveTrip($conn);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Tracking Live - BOBROK HUB</title>
<link rel="icon" type="image/png" href="logo.png">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Chakra+Petch:wght@600;700&family=Rajdhani:wght@500;600;700&display=swap">

<style>
:root {
    --bg: #060709;
    --panel: #0e1116;
    --panel-2: #151921;
    --border: rgba(255, 255, 255, 0.09);
    --border-strong: rgba(0, 229, 255, 0.4);
    --accent: #0095ff;
    --cyan: #00e5ff;
    --nitro: #ff5e00;
    --warning: #ffb300;
    --success: #00e676;
    --danger: #ff2e4c;
    --text: #f3f6fa;
    --muted: #98a2b3;
    --dim: #667085;
    --font-display: 'Chakra Petch', sans-serif;
    --font-body: 'Rajdhani', system-ui, sans-serif;
}

* { box-sizing: border-box; }
html, body {
    margin: 0;
    padding: 0;
    height: 100%;
    height: 100dvh;
    width: 100%;
    background: var(--bg);
    color: var(--text);
    font-family: var(--font-body);
    overflow: hidden;
}

button, input, select, textarea { font-family: inherit; }

.app-shell {
    display: flex;
    height: 100vh;
    height: 100dvh;
    width: 100%;
    overflow: hidden;
}

/* LEFT SIDEBAR (Anggota + Titik Rest) */
.left-panel {
    width: 315px;
    background: var(--panel);
    border-right: 1px solid var(--border);
    display: flex;
    flex-direction: column;
    flex-shrink: 0;
    min-height: 0;
}

.panel-topbar {
    padding: 10px 12px;
    border-bottom: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    background: rgba(8, 10, 13, 0.96);
    flex-shrink: 0;
}

.brand-mini {
    display: flex;
    align-items: center;
    gap: 8px;
    font-family: var(--font-display);
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 0.6px;
}

.brand-mini img {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    object-fit: cover;
    border: 1px solid var(--cyan);
}

.back-btn {
    color: var(--muted);
    text-decoration: none;
    font-size: 12px;
    font-weight: 600;
    padding: 4px 10px;
    border: 1px solid var(--border);
    border-radius: 6px;
    background: var(--panel-2);
    transition: 0.15s;
}
.back-btn:hover { color: #fff; border-color: var(--cyan); }

/* TABS */
.panel-tabs {
    display: flex;
    border-bottom: 1px solid var(--border);
    background: #0a0d11;
    flex-shrink: 0;
}
.tab-btn {
    flex: 1;
    border: none;
    background: transparent;
    color: var(--muted);
    padding: 10px 8px;
    font-family: var(--font-display);
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.4px;
    cursor: pointer;
    border-bottom: 2px solid transparent;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    transition: 0.15s;
}
.tab-btn.active {
    color: var(--cyan);
    border-bottom-color: var(--cyan);
    background: rgba(0, 229, 255, 0.06);
}
.tab-btn.chat-tab-mobile { display: none; }

.tab-count {
    font-size: 10px;
    padding: 1px 6px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.1);
    color: #fff;
}

.tab-pane {
    flex: 1;
    overflow-y: auto;
    min-height: 0;
    display: none;
    flex-direction: column;
}
.tab-pane.active { display: flex; }

/* STATS STRIP */
.stats-strip {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 6px;
    padding: 10px 12px;
    border-bottom: 1px solid var(--border);
    background: rgba(21, 25, 33, 0.55);
    flex-shrink: 0;
}
.stat-chip {
    background: var(--panel-2);
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 6px 8px;
    text-align: center;
}
.stat-chip .num {
    font-family: var(--font-display);
    font-size: 15px;
    font-weight: 700;
    line-height: 1.1;
}
.stat-chip .lbl {
    font-size: 10px;
    color: var(--muted);
    letter-spacing: 0.4px;
    text-transform: uppercase;
}
.stat-chip.live .num { color: var(--success); }
.stat-chip.stale .num { color: var(--warning); }
.stat-chip.off .num { color: var(--dim); }

.schema-alert, .lag-alert {
    margin: 8px 12px 0;
    padding: 8px 10px;
    border-radius: 8px;
    font-size: 12px;
    line-height: 1.35;
}
.schema-alert {
    background: rgba(255, 179, 0, 0.12);
    border: 1px solid rgba(255, 179, 0, 0.4);
    color: #ffd54f;
}
.lag-alert {
    background: rgba(255, 46, 76, 0.12);
    border: 1px solid rgba(255, 46, 76, 0.45);
    color: #ff8fa3;
}

/* MEMBER ITEM */
.member-card {
    padding: 10px 12px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    display: flex;
    gap: 10px;
    align-items: flex-start;
    cursor: pointer;
    transition: 0.15s;
}
.member-card:hover { background: #161b24; }
.member-card.lagging {
    border-left: 3px solid var(--danger);
    background: rgba(255, 46, 76, 0.06);
}
.member-card.is-me {
    box-shadow: inset 3px 0 0 var(--cyan);
}
.member-card.no-gps { opacity: 0.72; cursor: default; }

.avatar-badge {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: #141922;
    border: 2px solid var(--dim);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    position: relative;
}
.avatar-badge img {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    object-fit: cover;
    display: block;
}
.avatar-badge.live { border-color: var(--success); box-shadow: 0 0 8px rgba(0, 230, 118, 0.25); }
.avatar-badge.stale { border-color: var(--warning); }
.avatar-badge.leader {
    border-color: var(--success);
    box-shadow: 0 0 12px rgba(0, 230, 118, 0.55);
}
.avatar-num-badge {
    position: absolute;
    right: -4px;
    bottom: -4px;
    min-width: 17px;
    height: 17px;
    padding: 0 3px;
    border-radius: 999px;
    background: #334155;
    color: #fff;
    border: 1.5px solid #0e1116;
    font-family: var(--font-display);
    font-size: 9px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    line-height: 1;
}
.avatar-badge.leader .avatar-num-badge { background: var(--success); color: #06150d; }
.avatar-badge.live .avatar-num-badge { background: var(--accent); color: #fff; }
.avatar-badge.stale .avatar-num-badge { background: var(--warning); color: #1a1200; }

.member-info { flex: 1; min-width: 0; }
.member-top {
    display: flex;
    align-items: center;
    gap: 5px;
    flex-wrap: wrap;
}
.member-name {
    font-weight: 700;
    font-size: 14px;
    color: #fff;
}
.mini-tag {
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 0.5px;
    padding: 1px 5px;
    border-radius: 4px;
    text-transform: uppercase;
}
.mini-tag.leader { background: var(--success); color: #06150d; }
.mini-tag.me { background: rgba(0, 229, 255, 0.2); color: var(--cyan); border: 1px solid rgba(0, 229, 255, 0.45); }
.mini-tag.warn { background: rgba(255, 46, 76, 0.22); color: #ff8fa3; border: 1px solid rgba(255, 46, 76, 0.5); }

.member-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 10px;
    margin-top: 3px;
    font-size: 12px;
    color: var(--muted);
}
.signal-dot {
    font-weight: 700;
    font-size: 11px;
    letter-spacing: 0.3px;
}
.signal-dot.live { color: var(--success); }
.signal-dot.stale { color: var(--warning); }
.signal-dot.offline { color: #ff6b81; }
.signal-dot.none { color: var(--dim); }

/* REST POINTS */
.leader-actions {
    padding: 10px 12px;
    border-bottom: 1px solid var(--border);
    background: rgba(255, 94, 0, 0.08);
    display: flex;
    flex-direction: column;
    gap: 8px;
    flex-shrink: 0;
}
.leader-actions-title {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.6px;
    color: #ffab73;
    text-transform: uppercase;
}
.leader-btn-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 6px;
}
.btn-rest {
    border: 1px solid rgba(255, 94, 0, 0.55);
    background: rgba(255, 94, 0, 0.16);
    color: #ffd7bd;
    border-radius: 7px;
    padding: 8px 8px;
    font-family: var(--font-display);
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
    transition: 0.15s;
}
.btn-rest:hover { background: var(--nitro); color: #fff; }
.btn-rest.active {
    background: var(--nitro);
    color: #fff;
    box-shadow: 0 0 12px rgba(255, 94, 0, 0.55);
}

.rest-readonly-note {
    padding: 8px 12px;
    font-size: 12px;
    color: var(--muted);
    background: rgba(255, 255, 255, 0.03);
    border-bottom: 1px solid var(--border);
    flex-shrink: 0;
}

.rest-card {
    padding: 10px 12px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    border-left: 3px solid var(--nitro);
    cursor: pointer;
    transition: 0.15s;
}
.rest-card:hover { background: #161b24; }
.rest-card.done {
    border-left-color: var(--success);
    opacity: 0.85;
}
.rest-head {
    display: flex;
    align-items: center;
    gap: 8px;
}
.rest-pill {
    font-family: var(--font-display);
    font-size: 11px;
    font-weight: 700;
    background: var(--nitro);
    color: #fff;
    padding: 2px 7px;
    border-radius: 5px;
    flex-shrink: 0;
}
.rest-card.done .rest-pill { background: var(--success); color: #05140c; }
.rest-name {
    font-weight: 700;
    font-size: 14px;
    color: #fff;
    flex: 1;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.rest-status-text {
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: #ffab73;
}
.rest-card.done .rest-status-text { color: var(--success); }
.rest-note {
    font-size: 12px;
    color: var(--muted);
    margin: 4px 0 0;
    line-height: 1.35;
}
.rest-dist {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 10px;
    margin-top: 5px;
    font-size: 11.5px;
    color: #c6d0dc;
}
.rest-btns {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
    margin-top: 8px;
}
.btn-xs {
    border: 1px solid var(--border);
    background: var(--panel-2);
    color: #e2e8f0;
    border-radius: 5px;
    padding: 4px 8px;
    font-size: 11px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 3px;
}
.btn-xs:hover { border-color: var(--cyan); color: #fff; }
.btn-xs.nav { border-color: rgba(0, 149, 255, 0.55); color: #7cc4ff; }
.btn-xs.ok { border-color: rgba(0, 230, 118, 0.55); color: var(--success); }
.btn-xs.del { border-color: rgba(255, 46, 76, 0.5); color: #ff8fa3; }

/* MAP */
.map-container {
    flex: 1;
    position: relative;
    min-width: 0;
    min-height: 0;
}
#map { height: 100%; width: 100%; background: #0a0d11; }
#map.pick-mode { cursor: crosshair !important; }
#map.dark-tiles .leaflet-tile-pane {
    filter: invert(100%) hue-rotate(180deg) brightness(0.95) contrast(0.95);
}

/* MAP HUD */
.map-topbar {
    position: absolute;
    top: 10px;
    left: 50%;
    transform: translateX(-50%);
    background: rgba(8, 10, 14, 0.88);
    border: 1px solid var(--border-strong);
    backdrop-filter: blur(8px);
    padding: 7px 14px;
    border-radius: 10px;
    z-index: 600;
    text-align: center;
    font-size: 12.5px;
    max-width: calc(100% - 110px);
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.55);
}
.map-topbar strong {
    font-family: var(--font-display);
    font-size: 12.5px;
    letter-spacing: 0.4px;
}
.map-topbar .sub {
    color: var(--success);
    font-size: 11px;
    font-weight: 600;
}

.pick-banner {
    display: none;
    position: absolute;
    top: 66px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 650;
    background: rgba(255, 94, 0, 0.95);
    color: #fff;
    padding: 8px 14px;
    border-radius: 999px;
    font-size: 12.5px;
    font-weight: 700;
    align-items: center;
    gap: 10px;
    box-shadow: 0 8px 24px rgba(255, 94, 0, 0.45);
    white-space: nowrap;
}
.pick-banner.show { display: flex; }
.pick-banner button {
    border: none;
    background: rgba(0, 0, 0, 0.35);
    color: #fff;
    border-radius: 999px;
    padding: 3px 10px;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
}

/* MAP CONTROLS */
.map-controls {
    position: absolute;
    top: 12px;
    right: 12px;
    z-index: 600;
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.ctrl-btn {
    border: 1px solid var(--border);
    background: rgba(12, 16, 22, 0.9);
    color: #e5e7eb;
    border-radius: 8px;
    padding: 7px 9px;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
    min-width: 66px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.45);
    transition: 0.15s;
}
.ctrl-btn:hover { border-color: var(--cyan); color: #fff; }
.ctrl-btn.active {
    background: rgba(0, 229, 255, 0.22);
    border-color: var(--cyan);
    color: var(--cyan);
}

/* RADAR STATUS & PRIMARY BUTTON */
.radar-hud {
    position: absolute;
    bottom: 16px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 600;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
    max-width: 92%;
}

.gps-telemetry {
    background: rgba(8, 10, 14, 0.88);
    border: 1px solid var(--border);
    padding: 4px 12px;
    border-radius: 999px;
    font-size: 11.5px;
    color: var(--muted);
    white-space: nowrap;
}

.radar-btn {
    padding: 11px 22px;
    border: 1px solid var(--cyan);
    border-radius: 999px;
    background: linear-gradient(135deg, #0077cc, #00b4ff);
    color: #fff;
    font-family: var(--font-display);
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 0.5px;
    cursor: pointer;
    white-space: nowrap;
    box-shadow: 0 6px 22px rgba(0, 149, 255, 0.48);
    transition: 0.15s;
}
.radar-btn.active {
    background: linear-gradient(135deg, #00b85c, #00e676);
    border-color: #a7f3d0;
    color: #05140c;
    box-shadow: 0 0 22px rgba(0, 230, 118, 0.55);
}

/* TOAST */
.toast-stack {
    position: absolute;
    bottom: 88px;
    left: 12px;
    z-index: 700;
    display: flex;
    flex-direction: column;
    gap: 6px;
    max-width: 280px;
    pointer-events: none;
}
.toast {
    background: rgba(12, 16, 22, 0.94);
    border: 1px solid var(--border-strong);
    border-left: 3px solid var(--cyan);
    color: #fff;
    padding: 8px 12px;
    border-radius: 8px;
    font-size: 12px;
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.6);
}
.toast.rest { border-left-color: var(--nitro); }
.toast.err { border-left-color: var(--danger); }

/* MARKERS */
.member-pin-wrap {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
}
.member-pin {
    border-radius: 50%;
    border: 2.5px solid #fff;
    background: #0c1118;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.72);
}
.member-pin img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.member-pin.leader {
    box-shadow: 0 0 16px rgba(0, 230, 118, 0.65), 0 4px 14px rgba(0, 0, 0, 0.75);
}
.member-pin.offline {
    opacity: 0.62;
    filter: grayscale(65%);
}
.pin-num-badge {
    position: absolute;
    right: -5px;
    bottom: -4px;
    min-width: 18px;
    height: 18px;
    padding: 0 4px;
    border-radius: 999px;
    border: 1.5px solid #080b10;
    color: #061018;
    font-family: var(--font-display);
    font-size: 9.5px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    line-height: 1;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.55);
}
.pin-num-badge.offline { color: #f8fafc; }
.heading-arrow {
    position: absolute;
    top: -9px;
    left: 50%;
    width: 0;
    height: 0;
    border-left: 5px solid transparent;
    border-right: 5px solid transparent;
    border-bottom: 9px solid #fff;
    filter: drop-shadow(0 1px 2px rgba(0, 0, 0, 0.7));
}
.popup-head {
    display: flex;
    align-items: center;
    gap: 9px;
    margin-bottom: 6px;
}
.popup-avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid var(--cyan);
    background: #060709;
    flex-shrink: 0;
}
.popup-avatar.leader { border-color: var(--success); }

.rest-pin {
    padding: 3px 7px;
    border-radius: 6px;
    background: var(--nitro);
    color: #fff;
    border: 2px solid #fff;
    font-family: var(--font-display);
    font-size: 11px;
    font-weight: 700;
    box-shadow: 0 4px 14px rgba(255, 94, 0, 0.6);
    white-space: nowrap;
}
.rest-pin.done {
    background: var(--success);
    color: #05140c;
    box-shadow: 0 4px 14px rgba(0, 230, 118, 0.55);
}

/* CHAT PANEL */
.chat-panel {
    width: 285px;
    background: var(--panel);
    border-left: 1px solid var(--border);
    display: flex;
    flex-direction: column;
    flex-shrink: 0;
    min-height: 0;
}
.chat-header {
    padding: 11px 14px;
    border-bottom: 1px solid var(--border);
    font-family: var(--font-display);
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 0.4px;
    background: rgba(8, 10, 13, 0.96);
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}
.chat-clear-bar {
    padding: 7px 10px;
    border-bottom: 1px solid var(--border);
    background: rgba(255, 46, 76, 0.06);
    display: flex;
    justify-content: flex-end;
    flex-shrink: 0;
}
.btn-clear-chat {
    border: 1px solid rgba(255, 46, 76, 0.45);
    background: rgba(255, 46, 76, 0.12);
    color: #ff8fa3;
    border-radius: 6px;
    padding: 4px 8px;
    font-family: var(--font-display);
    font-size: 10.5px;
    font-weight: 700;
    cursor: pointer;
    transition: 0.15s;
}
.btn-clear-chat:hover { background: var(--danger); color: #fff; }
.chat-messages {
    flex: 1;
    overflow-y: auto;
    padding: 10px;
    display: flex;
    flex-direction: column;
    gap: 8px;
    min-height: 0;
}
.chat-bubble {
    background: var(--panel-2);
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 7px 10px;
    font-size: 13px;
    word-break: break-word;
}
.chat-bubble .sender {
    color: var(--cyan);
    font-weight: 700;
    font-size: 12px;
    margin-bottom: 2px;
}
.chat-bubble .time {
    color: var(--dim);
    font-size: 10px;
    margin-top: 2px;
}
.chat-input {
    display: flex;
    border-top: 1px solid var(--border);
    flex-shrink: 0;
}
.chat-input input {
    flex: 1;
    background: #10141a;
    border: none;
    padding: 11px 12px;
    color: #fff;
    font-size: 13.5px;
    outline: none;
}
.chat-input button {
    background: var(--accent);
    border: none;
    padding: 0 16px;
    color: #fff;
    cursor: pointer;
    font-weight: 700;
    font-size: 15px;
}

.empty-note {
    color: var(--dim);
    font-size: 12.5px;
    padding: 18px 14px;
    text-align: center;
}

/* LEAFLET POPUP DARK */
.leaflet-popup-content-wrapper, .leaflet-popup-tip {
    background: #10141a;
    color: #f3f6fa;
    border: 1px solid rgba(0, 229, 255, 0.3);
}
.popup-body { font-family: var(--font-body); font-size: 12.5px; min-width: 170px; line-height: 1.45; }
.popup-title { font-family: var(--font-display); font-size: 13.5px; font-weight: 700; margin-bottom: 3px; }
.popup-actions { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 8px; }

/* MODAL */
.modal-backdrop {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 1200;
    background: rgba(0, 0, 0, 0.72);
    backdrop-filter: blur(4px);
    align-items: center;
    justify-content: center;
    padding: 16px;
}
.modal-backdrop.open { display: flex; }
.modal-card {
    width: 100%;
    max-width: 400px;
    background: #11151c;
    border: 1px solid var(--border-strong);
    border-top: 3px solid var(--nitro);
    border-radius: 12px;
    padding: 18px;
    box-shadow: 0 18px 50px rgba(0, 0, 0, 0.8);
}
.modal-card h3 {
    margin: 0 0 12px;
    font-family: var(--font-display);
    font-size: 16px;
    color: #fff;
}
.modal-card label {
    display: block;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.5px;
    color: var(--muted);
    text-transform: uppercase;
    margin: 10px 0 4px;
}
.modal-card input, .modal-card select, .modal-card textarea {
    width: 100%;
    background: #0a0d11;
    border: 1px solid #2b323d;
    border-radius: 7px;
    padding: 9px 10px;
    color: #fff;
    font-size: 13.5px;
}
.coord-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
}
.modal-err {
    display: none;
    margin-top: 10px;
    padding: 8px 10px;
    border-radius: 7px;
    background: rgba(255, 46, 76, 0.14);
    border: 1px solid rgba(255, 46, 76, 0.45);
    color: #ff8fa3;
    font-size: 12px;
}
.modal-footer {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 16px;
}
.btn-modal {
    border: 1px solid var(--border);
    background: var(--panel-2);
    color: #fff;
    padding: 8px 14px;
    border-radius: 7px;
    font-family: var(--font-display);
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
}
.btn-modal.save {
    background: var(--nitro);
    border-color: var(--nitro);
    color: #fff;
}

/* MOBILE RESPONSIVE */
@media (max-width: 900px) {
    .app-shell {
        flex-direction: column;
        height: 100dvh;
    }
    .map-container {
        order: 1;
        height: 55dvh;
        flex: none;
    }
    .left-panel {
        order: 2;
        width: 100%;
        height: 45dvh;
        flex: 1;
        border-right: none;
        border-top: 1px solid var(--border-strong);
    }
    .chat-panel { display: none; }
    .tab-btn.chat-tab-mobile { display: flex; }
    .panel-topbar { padding: 7px 12px; }
    .map-topbar { top: 8px; padding: 5px 10px; font-size: 11.5px; }
    .ctrl-btn { min-width: 54px; padding: 6px 7px; font-size: 10.5px; }
    .radar-btn { padding: 9px 18px; font-size: 12px; }
    .radar-hud { bottom: 10px; }
    .toast-stack { bottom: 72px; max-width: 230px; }
}
</style>
</head>
<body>

<div class="app-shell">

    <!-- LEFT / BOTTOM TABBED PANEL -->
    <aside class="left-panel">
        <div class="panel-topbar">
            <div class="brand-mini">
                <img src="logo.png" alt="Logo Bobrok">
                <span>RADAR <span style="color:var(--cyan);">LIVE</span></span>
            </div>
            <div style="display:flex; align-items:center; gap:6px;">
                <?php if ($userIsLeader): ?>
                    <span class="mini-tag leader">LEADER</span>
                <?php endif; ?>
                <a href="profil.php" class="back-btn" title="Upload foto profil radar">📷 Foto</a>
                <a href="index.php" class="back-btn">← Home</a>
                <a href="logout.php" class="back-btn" style="color:#ff8fa3; border-color:rgba(255,46,76,0.35);" title="Keluar / ganti akun">Keluar</a>
            </div>
        </div>

        <div class="panel-tabs">
            <button type="button" class="tab-btn active" data-tab="members">
                🏍️ Anggota <span class="tab-count" id="count-members">0</span>
            </button>
            <button type="button" class="tab-btn" data-tab="rest">
                ⛺ Titik Rest <span class="tab-count" id="count-rest">0</span>
            </button>
            <button type="button" class="tab-btn chat-tab-mobile" data-tab="chat">
                💬 Chat
            </button>
        </div>

        <!-- TAB: ANGGOTA -->
        <div class="tab-pane active" id="pane-members">
            <div class="stats-strip">
                <div class="stat-chip live"><div class="num" id="stat-live">0</div><div class="lbl">Live</div></div>
                <div class="stat-chip stale"><div class="num" id="stat-stale">0</div><div class="lbl">Lambat</div></div>
                <div class="stat-chip off"><div class="num" id="stat-off">0</div><div class="lbl">Offline</div></div>
            </div>
            <div id="member-alerts"></div>
            <div id="member-list"><div class="empty-note">Memuat posisi anggota...</div></div>
        </div>

        <!-- TAB: TITIK REST -->
        <div class="tab-pane" id="pane-rest">
            <?php if ($userIsLeader): ?>
                <div class="leader-actions">
                    <div class="leader-actions-title">⚡ Kontrol Leader — Titik Istirahat</div>
                    <div class="leader-btn-row">
                        <button type="button" class="btn-rest" id="btn-rest-here" onclick="openRestAtMyLocation()">
                            📍 Posisi Saya
                        </button>
                        <button type="button" class="btn-rest" id="btn-rest-pick" onclick="togglePickMode()">
                            🗺️ Pilih di Peta
                        </button>
                    </div>
                </div>
            <?php else: ?>
                <div class="rest-readonly-note">
                    ℹ️ Titik rest ditentukan oleh Leader saat perjalanan berlangsung.
                </div>
            <?php endif; ?>
            <div id="rest-list"><div class="empty-note">Belum ada titik rest.</div></div>
        </div>

        <!-- TAB: CHAT (Mobile container, synced by JS) -->
        <div class="tab-pane" id="pane-chat">
            <?php if ($userIsLeader): ?>
                <div class="chat-clear-bar">
                    <button type="button" class="btn-clear-chat" onclick="clearChat()">🗑️ Bersihkan Chat</button>
                </div>
            <?php endif; ?>
            <div class="chat-messages" id="chat-messages-mobile"><div class="empty-note">Memuat pesan...</div></div>
            <div class="chat-input">
                <input type="text" id="chat-input-mobile" placeholder="Ketik pesan trip..." onkeydown="if(event.key==='Enter') kirimPesan('chat-input-mobile')">
                <button type="button" onclick="kirimPesan('chat-input-mobile')">➤</button>
            </div>
        </div>
    </aside>

    <!-- MAP -->
    <main class="map-container">
        <div class="map-topbar">
            <?php if ($trip): ?>
                <strong><?= e($trip['titik_kumpul'] ?: 'Basecamp') ?> → <?= e($trip['nama_trip']) ?></strong><br>
                <span class="sub" id="topbar-sub">● Trip Aktif</span>
            <?php else: ?>
                <strong>Belum ada trip aktif</strong><br>
                <span class="sub" style="color:var(--muted);" id="topbar-sub">Mode Radar Standby</span>
            <?php endif; ?>
        </div>

        <div class="pick-banner" id="pick-banner">
            <span>📍 Ketuk peta untuk menentukan titik rest</span>
            <button type="button" onclick="togglePickMode(false)">Batal</button>
        </div>

        <div id="map" class="dark-tiles"></div>

        <div class="map-controls">
            <button type="button" class="ctrl-btn" id="btn-layer" onclick="cycleMapLayer()">🌓 Gelap</button>
            <button type="button" class="ctrl-btn" onclick="fitAllOnMap()">🎯 Semua</button>
            <button type="button" class="ctrl-btn" onclick="focusMe()">📍 Saya</button>
            <button type="button" class="ctrl-btn" onclick="focusLeader()">👑 Leader</button>
            <button type="button" class="ctrl-btn" id="btn-wake" onclick="toggleWakeLock()">💡 Layar</button>
        </div>

        <div class="toast-stack" id="toast-stack"></div>

        <div class="radar-hud">
            <div class="gps-telemetry" id="gps-telemetry">🛰️ GPS standby — tekan tombol untuk siaran live</div>
            <button type="button" id="radarBtn" class="radar-btn" onclick="toggleRadar()">
                🚀 AKTIFKAN RADAR LIVE
            </button>
        </div>
    </main>

    <!-- RIGHT CHAT PANEL (Desktop) -->
    <aside class="chat-panel">
        <div class="chat-header">
            <span>💬 CHAT TRIP</span>
            <?php if ($userIsLeader): ?>
                <button type="button" class="btn-clear-chat" onclick="clearChat()">🗑️ Clear</button>
            <?php endif; ?>
        </div>
        <div class="chat-messages" id="chat-messages-desktop"><div class="empty-note">Memuat pesan...</div></div>
        <div class="chat-input">
            <input type="text" id="chat-input-desktop" placeholder="Ketik pesan trip..." onkeydown="if(event.key==='Enter') kirimPesan('chat-input-desktop')">
            <button type="button" onclick="kirimPesan('chat-input-desktop')">➤</button>
        </div>
    </aside>

</div>

<!-- MODAL TAMBAH / EDIT TITIK REST -->
<div class="modal-backdrop" id="rest-modal" onclick="if(event.target===this) closeRestModal()">
    <div class="modal-card">
        <h3 id="rest-modal-title">⛺ Tambah Titik Rest</h3>
        <form id="rest-form" onsubmit="submitRestForm(event)">
            <input type="hidden" id="rest-id" value="">

            <label for="rest-nama">Nama Titik Rest *</label>
            <input type="text" id="rest-nama" maxlength="150" placeholder="Contoh: Rest 1 - Warung Kopi / SPBU" required>

            <div class="coord-row">
                <div>
                    <label for="rest-urutan">Urutan Ke-</label>
                    <input type="number" id="rest-urutan" min="1" step="1" required>
                </div>
                <div>
                    <label for="rest-status">Status</label>
                    <select id="rest-status">
                        <option value="belum">Belum Tercapai</option>
                        <option value="tercapai">Sudah Tercapai</option>
                    </select>
                </div>
            </div>

            <label for="rest-catatan">Catatan (Opsional)</label>
            <textarea id="rest-catatan" rows="2" maxlength="255" placeholder="Misal: Isi bensin, cek rem, istirahat 15 menit..."></textarea>

            <div class="coord-row">
                <div>
                    <label for="rest-lat">Latitude *</label>
                    <input type="number" id="rest-lat" step="any" min="-90" max="90" required>
                </div>
                <div>
                    <label for="rest-lng">Longitude *</label>
                    <input type="number" id="rest-lng" step="any" min="-180" max="180" required>
                </div>
            </div>

            <div class="modal-err" id="rest-modal-err"></div>

            <div class="modal-footer">
                <button type="button" class="btn-modal" onclick="closeRestModal()">Batal</button>
                <button type="submit" class="btn-modal save" id="rest-save-btn">💾 Simpan Titik</button>
            </div>
        </form>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const CURRENT_USER_ID = <?= (int)$currentUserId ?>;
const USER_IS_LEADER = <?= $userIsLeader ? 'true' : 'false' ?>;
const CURRENT_USER_AVATAR = <?= json_encode($currentUserAvatar, JSON_UNESCAPED_SLASHES) ?>;
const LAG_WARN_KM = 2.0;

let isLeader = USER_IS_LEADER;
let membersData = [];
let restPointsData = [];
let knownRestIds = new Set();
let hasLoadedRestOnce = false;

let memberMarkers = {};
let memberAccuracyCircles = {};
let restMarkers = {};
let restRouteLine = null;
let pickPreviewMarker = null;
let hasInitialFit = false;
let pickMode = false;

const GPS_GOOD_ACCURACY_M = 35;      // <= 35m: GPS akurat
const GPS_ACCEPT_ACCURACY_M = 80;    // <= 80m: akurasi cukup layak
const GPS_WARMUP_MS = 6000;          // tunggu maks 6 detik saat aktivasi agar GPS mengunci lebih tajam
const GPS_STALE_LOCK_MS = 20000;     // setelah 20 detik tanpa lock tajam, izinkan update fallback
const SEND_INTERVAL_MS = 3000;       // jeda minimal kirim koordinat normal

let watchId = null;
let heartbeatTimer = null;
let lastSendAt = 0;
let lastSentAccuracy = Infinity;
let myLastPos = null;
let myLastPosAt = 0;
let warmupBestPos = null;
let warmupTimer = null;
let warmupExpired = false;
let pendingCoords = null;
let trailingSendTimer = null;
let lastSendCompletedAt = 0;
let centerOnNextLock = false;
let hasRefinedCenter = false;
let hasNotifiedLowAcc = false;
let isRadarActive = false;
let wakeLock = null;

// ===== HELPERS =====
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

function formatDistance(km) {
    if (km < 1) return Math.round(km * 1000) + ' m';
    return km.toFixed(1) + ' km';
}

function formatAgo(sec) {
    if (sec === null || sec === undefined || Number.isNaN(Number(sec))) return 'Belum ada sinyal';
    const s = Math.max(0, Math.round(Number(sec)));
    if (s < 5) return 'Baru saja';
    if (s < 60) return s + ' dtk lalu';
    const m = Math.floor(s / 60);
    if (m < 60) return m + ' mnt lalu';
    const h = Math.floor(m / 60);
    return h + ' jam lalu';
}

function showToast(msg, type = 'info') {
    const stack = document.getElementById('toast-stack');
    const el = document.createElement('div');
    el.className = 'toast' + (type === 'rest' ? ' rest' : (type === 'err' ? ' err' : ''));
    el.textContent = msg;
    stack.appendChild(el);
    setTimeout(() => el.remove(), 4200);
}

// ===== TABS =====
document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const target = btn.dataset.tab;
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.toggle('active', b === btn));
        document.querySelectorAll('.tab-pane').forEach(p => p.classList.toggle('active', p.id === 'pane-' + target));
    });
});

// ===== MAP INIT & LAYERS =====
const map = L.map('map', { zoomControl: true }).setView([-6.9175, 107.6191], 11);

const baseLayers = [
    {
        name: 'Gelap',
        label: '🌓 Gelap',
        darkClass: true,
        layer: L.tileLayer('https://{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', {
            maxZoom: 20,
            subdomains: ['mt0', 'mt1', 'mt2', 'mt3']
        })
    },
    {
        name: 'Standar',
        label: '☀️ Standar',
        darkClass: false,
        layer: L.tileLayer('https://{s}.google.com/vt/lyrs=m,traffic&x={x}&y={y}&z={z}', {
            maxZoom: 20,
            subdomains: ['mt0', 'mt1', 'mt2', 'mt3']
        })
    },
    {
        name: 'Satelit',
        label: '🛰️ Satelit',
        darkClass: false,
        layer: L.tileLayer('https://{s}.google.com/vt/lyrs=y&x={x}&y={y}&z={z}', {
            maxZoom: 20,
            subdomains: ['mt0', 'mt1', 'mt2', 'mt3']
        })
    }
];
let currentLayerIdx = 0;
baseLayers[0].layer.addTo(map);

function cycleMapLayer() {
    map.removeLayer(baseLayers[currentLayerIdx].layer);
    currentLayerIdx = (currentLayerIdx + 1) % baseLayers.length;
    const cfg = baseLayers[currentLayerIdx];
    cfg.layer.addTo(map);
    document.getElementById('map').classList.toggle('dark-tiles', cfg.darkClass);
    document.getElementById('btn-layer').textContent = cfg.label;
}

map.on('click', (e) => {
    if (!pickMode || !isLeader) return;
    const { lat, lng } = e.latlng;
    if (pickPreviewMarker) {
        pickPreviewMarker.setLatLng([lat, lng]);
    } else {
        pickPreviewMarker = L.circleMarker([lat, lng], {
            radius: 9,
            color: '#fff',
            weight: 2,
            fillColor: '#ff5e00',
            fillOpacity: 0.9
        }).addTo(map);
    }
    togglePickMode(false);
    openRestModal({ lat, lng });
});

// ===== MEMBER MARKERS & RADAR =====
function getAvatarSrc(user) {
    const raw = (user && typeof user.avatar_url === 'string') ? user.avatar_url.trim() : '';
    return raw !== '' ? raw : 'logo.png';
}

function makeMemberIcon(user) {
    const leaderFlag = Boolean(user.is_leader);
    const size = leaderFlag ? 44 : 38;
    let ringColor = '#00e5ff';
    let extraClass = leaderFlag ? 'leader' : '';

    if (leaderFlag) {
        ringColor = '#00e676';
    } else if (user.signal === 'stale') {
        ringColor = '#ffb300';
    } else if (user.signal === 'offline') {
        ringColor = '#475569';
        extraClass = 'offline';
    }

    const showArrow = user.heading !== null && user.kecepatan !== null && Number(user.kecepatan) >= 3 && user.signal !== 'offline';
    const originY = (size / 2) + 9;
    const arrowHtml = showArrow
        ? `<div class="heading-arrow" style="border-bottom-color:${ringColor}; transform:translateX(-50%) rotate(${Number(user.heading)}deg); transform-origin:50% ${originY}px;"></div>`
        : '';

    const label = leaderFlag ? '★' + escapeHtml(user.no_urut ?? '1') : escapeHtml(user.no_urut ?? '?');
    const avatarSrc = escapeHtml(getAvatarSrc(user));

    return L.divIcon({
        className: 'custom-member-icon',
        html: `<div class="member-pin-wrap" style="width:${size}px;height:${size}px;">
                ${arrowHtml}
                <div class="member-pin ${extraClass}" style="width:${size}px;height:${size}px;border-color:${ringColor};">
                    <img src="${avatarSrc}" alt="${escapeHtml(user.nama ?? 'Anggota')}" onerror="this.onerror=null;this.src='logo.png';">
                </div>
                <span class="pin-num-badge ${user.signal === 'offline' ? 'offline' : ''}" style="background:${ringColor};">${label}</span>
               </div>`,
        iconSize: [size, size],
        iconAnchor: [size / 2, size / 2]
    });
}

function makeMemberPopupHtml(user, jarakText) {
    const speedText = user.kecepatan !== null ? `${Number(user.kecepatan).toFixed(0)} km/j` : '-';
    const accText = user.akurasi !== null ? `±${Math.round(Number(user.akurasi))} m` : '-';
    const navUrl = `https://www.google.com/maps/dir/?api=1&destination=${user.latitude},${user.longitude}`;
    const avatarSrc = escapeHtml(getAvatarSrc(user));
    return `<div class="popup-body">
        <div class="popup-head">
            <img class="popup-avatar ${user.is_leader ? 'leader' : ''}" src="${avatarSrc}" alt="${escapeHtml(user.nama)}" onerror="this.onerror=null;this.src='logo.png';">
            <div>
                <div class="popup-title" style="margin-bottom:1px;">${user.is_leader ? '👑 ' : ''}${escapeHtml(user.nama)}</div>
                <div style="font-size:11.5px; color:#98a2b3;">Urutan <b>#${escapeHtml(user.no_urut)}</b> • ${user.is_leader ? '<b style="color:#00e676;">LEADER</b>' : 'Anggota'}</div>
            </div>
        </div>
        <div>Status: <b>${escapeHtml(user.signal.toUpperCase())}</b> (${escapeHtml(formatAgo(user.detik_lalu))})</div>
        <div>Jarak: <b>${escapeHtml(jarakText)}</b></div>
        <div>Kecepatan: <b>${escapeHtml(speedText)}</b> • Akurasi: <b>${escapeHtml(accText)}</b></div>
        <div class="popup-actions">
            <a class="btn-xs nav" href="${navUrl}" target="_blank" rel="noopener noreferrer">🧭 Arahkan</a>
        </div>
    </div>`;
}

function updateRadar() {
    fetch('get-semua-lokasi.php', { cache: 'no-store' })
        .then(res => {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.json();
        })
        .then(payload => {
            const data = Array.isArray(payload) ? payload : (payload.data || []);
            membersData = data;

            const memberListEl = document.getElementById('member-list');
            const alertEl = document.getElementById('member-alerts');

            document.getElementById('count-members').textContent = data.length;
            const liveCount = data.filter(u => u.signal === 'live').length;
            const staleCount = data.filter(u => u.signal === 'stale').length;
            const offCount = data.length - liveCount - staleCount;

            document.getElementById('stat-live').textContent = liveCount;
            document.getElementById('stat-stale').textContent = staleCount;
            document.getElementById('stat-off').textContent = offCount;

            const topSub = document.getElementById('topbar-sub');
            if (topSub) {
                topSub.textContent = `● ${liveCount} Live • ${staleCount} Lambat • ${data.length} Anggota`;
            }

            if (data.length === 0) {
                memberListEl.innerHTML = '<div class="empty-note">Belum ada anggota terdaftar.</div>';
                alertEl.innerHTML = '';
                return;
            }

            const leader = data.find(u => u.is_leader) || data.find(u => u.has_lokasi) || null;
            const leaderHasCoords = leader && leader.has_lokasi && leader.latitude !== null && leader.longitude !== null;

            const activeIds = new Set();
            let laggingMembers = [];
            let html = '';

            data.forEach(user => {
                const hasCoords = Boolean(user.has_lokasi) && user.latitude !== null && user.longitude !== null;
                let jarakKm = null;
                let jarakText = 'Belum GPS';

                if (hasCoords) {
                    if (leaderHasCoords) {
                        if (user.id === leader.id) {
                            jarakText = 'Pemimpin Rombongan';
                        } else {
                            jarakKm = haversineKm(leader.latitude, leader.longitude, user.latitude, user.longitude);
                            jarakText = formatDistance(jarakKm) + ' dari Leader';
                        }
                    } else {
                        jarakText = 'GPS tersedia';
                    }
                }

                const isLagging = !user.is_leader && jarakKm !== null && jarakKm >= LAG_WARN_KM && user.signal !== 'none';
                if (isLagging) {
                    laggingMembers.push({ nama: user.nama, km: jarakKm });
                }

                const badgeCls = user.is_leader ? 'leader' : (user.signal === 'live' ? 'live' : (user.signal === 'stale' ? 'stale' : ''));
                const isMe = user.id === CURRENT_USER_ID;
                const signalLabel = user.signal === 'live' ? 'LIVE' : (user.signal === 'stale' ? 'LAMBAT' : (user.signal === 'offline' ? 'OFFLINE' : 'BELUM GPS'));
                const speedMeta = user.kecepatan !== null ? `<span>⚡ ${Math.round(Number(user.kecepatan))} km/j</span>` : '';
                const accMeta = user.akurasi !== null ? `<span>±${Math.round(Number(user.akurasi))}m</span>` : '';

                html += `
                <div class="member-card ${isLagging ? 'lagging' : ''} ${isMe ? 'is-me' : ''} ${!hasCoords ? 'no-gps' : ''}"
                     data-member-id="${user.id}"
                     data-lat="${hasCoords ? user.latitude : ''}"
                     data-lng="${hasCoords ? user.longitude : ''}">
                    <div class="avatar-badge ${badgeCls}">
                        <img src="${escapeHtml(getAvatarSrc(user))}" alt="${escapeHtml(user.nama)}" onerror="this.onerror=null;this.src='logo.png';">
                        <span class="avatar-num-badge">${escapeHtml(user.no_urut ?? '?')}</span>
                    </div>
                    <div class="member-info">
                        <div class="member-top">
                            <span class="member-name">${escapeHtml(user.nama)}</span>
                            ${user.is_leader ? '<span class="mini-tag leader">Leader</span>' : ''}
                            ${isMe ? '<span class="mini-tag me">Saya</span>' : ''}
                            ${isLagging ? '<span class="mini-tag warn">Tertinggal</span>' : ''}
                        </div>
                        <div class="member-meta">
                            <span class="signal-dot ${escapeHtml(user.signal)}">● ${signalLabel}</span>
                            <span>${escapeHtml(formatAgo(user.detik_lalu))}</span>
                        </div>
                        <div class="member-meta">
                            <span>📏 ${escapeHtml(jarakText)}</span>
                            ${speedMeta}
                            ${accMeta}
                        </div>
                    </div>
                </div>`;

                if (hasCoords) {
                    activeIds.add(String(user.id));
                    const useLocalFresh = (user.id === CURRENT_USER_ID && isRadarActive && myLastPos && lastSendCompletedAt < myLastPosAt);
                    const pos = useLocalFresh ? [myLastPos.latitude, myLastPos.longitude] : [user.latitude, user.longitude];
                    const accVal = useLocalFresh
                        ? (Number.isFinite(getAccuracyValue(myLastPos)) ? getAccuracyValue(myLastPos) : null)
                        : (user.akurasi !== null ? Number(user.akurasi) : null);
                    const icon = makeMemberIcon(user);
                    const popupHtml = makeMemberPopupHtml(user, jarakText);

                    if (memberMarkers[user.id]) {
                        memberMarkers[user.id].setLatLng(pos).setIcon(icon).setPopupContent(popupHtml);
                    } else {
                        memberMarkers[user.id] = L.marker(pos, { icon, zIndexOffset: user.is_leader ? 500 : 200 })
                            .addTo(map)
                            .bindPopup(popupHtml);
                    }

                    if (accVal !== null && accVal > 0 && user.signal !== 'offline') {
                        const rad = Math.min(accVal, 2000);
                        const isCoarse = accVal > 50;
                        const circleColor = isCoarse ? '#ffb300' : (user.is_leader ? '#00e676' : '#00e5ff');
                        const circleStyle = {
                            color: circleColor,
                            weight: isCoarse ? 1.5 : 1,
                            dashArray: isCoarse ? '5, 5' : null,
                            fillColor: circleColor,
                            fillOpacity: isCoarse ? 0.06 : 0.08
                        };
                        if (memberAccuracyCircles[user.id]) {
                            memberAccuracyCircles[user.id].setLatLng(pos).setRadius(rad).setStyle(circleStyle);
                        } else {
                            memberAccuracyCircles[user.id] = L.circle(pos, {
                                radius: rad,
                                interactive: false,
                                ...circleStyle
                            }).addTo(map);
                        }
                    } else if (memberAccuracyCircles[user.id]) {
                        map.removeLayer(memberAccuracyCircles[user.id]);
                        delete memberAccuracyCircles[user.id];
                    }
                }
            });

            // Clean removed markers
            const keepLocalId = (isRadarActive && myLastPos && lastSendCompletedAt < myLastPosAt)
                ? String(CURRENT_USER_ID)
                : null;
            Object.keys(memberMarkers).forEach(id => {
                if (!activeIds.has(id) && id !== keepLocalId) {
                    map.removeLayer(memberMarkers[id]);
                    delete memberMarkers[id];
                }
            });
            Object.keys(memberAccuracyCircles).forEach(id => {
                if (!activeIds.has(id) && id !== keepLocalId) {
                    map.removeLayer(memberAccuracyCircles[id]);
                    delete memberAccuracyCircles[id];
                }
            });

            let alertsHtml = '';
            if (payload.schema_outdated) {
                alertsHtml += `<div class="schema-alert">⚠️ Database belum dimigrasi penuh. Jalankan <b>migrate-tracking.sql</b> agar fitur role Leader, foto profil, akurasi, kecepatan &amp; arah GPS aktif penuh.</div>`;
            }
            if (laggingMembers.length > 0) {
                const names = laggingMembers.map(m => `${escapeHtml(m.nama)} (${formatDistance(m.km)})`).join(', ');
                alertsHtml += `<div class="lag-alert">🚨 <b>Jarak renggang (&ge; ${LAG_WARN_KM} km):</b> ${names}</div>`;
            }
            alertEl.innerHTML = alertsHtml;
            memberListEl.innerHTML = html;

            memberListEl.querySelectorAll('.member-card').forEach(el => {
                el.addEventListener('click', () => {
                    const lat = parseFloat(el.dataset.lat);
                    const lng = parseFloat(el.dataset.lng);
                    const id = el.dataset.memberId;
                    if (!Number.isNaN(lat) && !Number.isNaN(lng)) {
                        map.setView([lat, lng], 16, { animate: true });
                        if (memberMarkers[id]) memberMarkers[id].openPopup();
                    }
                });
            });

            if (!hasInitialFit && (activeIds.size > 0 || restPointsData.length > 0)) {
                fitAllOnMap();
                hasInitialFit = true;
            }

            // Refresh rest distances against updated member/leader positions
            if (restPointsData.length > 0) {
                renderRestList();
            }
        })
        .catch(() => {
            document.getElementById('gps-telemetry').textContent = '⚠️ Gagal mengambil data lokasi server';
        });
}

// ===== LIVE GPS WATCH & ACCURACY FILTER =====
function getAccuracyValue(coords) {
    return (coords && Number.isFinite(coords.accuracy) && coords.accuracy > 0)
        ? coords.accuracy
        : Infinity;
}

function isValidCoords(coords) {
    if (!coords) return false;
    const lat = Number(coords.latitude);
    const lng = Number(coords.longitude);
    if (!Number.isFinite(lat) || !Number.isFinite(lng)) return false;
    if (lat < -90 || lat > 90 || lng < -180 || lng > 180) return false;
    if (Math.abs(lat) < 0.000001 && Math.abs(lng) < 0.000001) return false;
    return true;
}

function cloneCoords(coords) {
    return {
        latitude: coords.latitude,
        longitude: coords.longitude,
        accuracy: coords.accuracy,
        speed: coords.speed,
        heading: coords.heading
    };
}

function updateMyLocalMarker(coords) {
    if (!isValidCoords(coords)) return;
    const pos = [coords.latitude, coords.longitude];
    const acc = getAccuracyValue(coords);
    const isCoarse = Number.isFinite(acc) && acc > 50;
    const speedKmh = (coords.speed !== null && coords.speed !== undefined && Number.isFinite(coords.speed) && coords.speed >= 0)
        ? (coords.speed * 3.6)
        : null;
    const heading = (coords.heading !== null && coords.heading !== undefined && Number.isFinite(coords.heading) && coords.heading >= 0 && coords.heading <= 360)
        ? coords.heading
        : null;

    const meExisting = membersData.find(u => u.id === CURRENT_USER_ID);
    const localUser = {
        id: CURRENT_USER_ID,
        nama: meExisting ? meExisting.nama : 'Saya',
        no_urut: meExisting ? meExisting.no_urut : '?',
        avatar_url: meExisting ? getAvatarSrc(meExisting) : (CURRENT_USER_AVATAR || 'logo.png'),
        is_leader: meExisting ? Boolean(meExisting.is_leader) : isLeader,
        signal: 'live',
        latitude: coords.latitude,
        longitude: coords.longitude,
        akurasi: Number.isFinite(acc) ? acc : null,
        kecepatan: speedKmh,
        heading: heading,
        detik_lalu: 0
    };

    const icon = makeMemberIcon(localUser);
    const popupHtml = makeMemberPopupHtml(localUser, localUser.is_leader ? 'Pemimpin Rombongan' : 'Posisi Anda (Live)');
    if (memberMarkers[CURRENT_USER_ID]) {
        memberMarkers[CURRENT_USER_ID].setLatLng(pos).setIcon(icon).setPopupContent(popupHtml);
    } else {
        memberMarkers[CURRENT_USER_ID] = L.marker(pos, { icon, zIndexOffset: localUser.is_leader ? 500 : 250 })
            .addTo(map)
            .bindPopup(popupHtml);
    }

    if (Number.isFinite(acc) && acc > 0) {
        const rad = Math.min(acc, 2000);
        const circleColor = isCoarse ? '#ffb300' : (localUser.is_leader ? '#00e676' : '#00e5ff');
        const circleStyle = {
            color: circleColor,
            weight: isCoarse ? 1.5 : 1,
            dashArray: isCoarse ? '5, 5' : null,
            fillColor: circleColor,
            fillOpacity: isCoarse ? 0.06 : 0.08
        };
        if (memberAccuracyCircles[CURRENT_USER_ID]) {
            memberAccuracyCircles[CURRENT_USER_ID].setLatLng(pos).setRadius(rad).setStyle(circleStyle);
        } else {
            memberAccuracyCircles[CURRENT_USER_ID] = L.circle(pos, {
                radius: rad,
                interactive: false,
                ...circleStyle
            }).addTo(map);
        }
    }
}

function updateTelemetry(coords, notePrefix = '') {
    const acc = getAccuracyValue(coords);
    const accTxt = Number.isFinite(acc) ? `±${Math.round(acc)}m` : '-';
    const speedKmh = (coords.speed !== null && coords.speed !== undefined && Number.isFinite(coords.speed) && coords.speed >= 0)
        ? (coords.speed * 3.6)
        : 0;
    const spdTxt = `${Math.round(speedKmh)} km/j`;

    let badge = '🛰️ LIVE';
    if (Number.isFinite(acc)) {
        if (acc <= GPS_GOOD_ACCURACY_M) badge = '🎯 LIVE';
        else if (acc > GPS_ACCEPT_ACCURACY_M) badge = '⚠️ LIVE (Kurang akurat)';
    }
    const suffix = notePrefix ? ` • ${notePrefix}` : '';
    document.getElementById('gps-telemetry').textContent = `${badge} • Akurasi ${accTxt} • ${spdTxt}${suffix}`;
}

function centerMapOnCoords(coords) {
    const acc = getAccuracyValue(coords);
    const targetZoom = acc <= GPS_GOOD_ACCURACY_M ? 17 : (acc <= GPS_ACCEPT_ACCURACY_M ? 16 : 15);
    map.setView([coords.latitude, coords.longitude], targetZoom, { animate: true });
}

function acceptGpsFix(coords, options = {}) {
    const { isWarmupFallback = false, improvedFromCoarse = false } = options;
    const btn = document.getElementById('radarBtn');
    const acc = getAccuracyValue(coords);

    myLastPos = cloneCoords(coords);
    myLastPosAt = Date.now();

    btn.innerHTML = acc <= GPS_ACCEPT_ACCURACY_M ? '🛰️ RADAR LIVE AKTIF' : '⚠️ GPS AKURASI RENDAH';
    btn.classList.add('active');

    updateMyLocalMarker(myLastPos);

    if (centerOnNextLock) {
        centerMapOnCoords(myLastPos);
        centerOnNextLock = false;
        if (acc <= GPS_GOOD_ACCURACY_M) {
            hasRefinedCenter = true;
            showToast(`🎯 GPS akurat terkunci (±${Math.round(acc)}m)!`);
        } else if (isWarmupFallback && !hasNotifiedLowAcc && acc > GPS_ACCEPT_ACCURACY_M) {
            hasNotifiedLowAcc = true;
            showToast(`Akurasi lokasi rendah (±${Math.round(acc)}m). Aktifkan Akurasi Tinggi / pindah ke area terbuka.`, 'err');
        }
    } else if (improvedFromCoarse && !hasRefinedCenter) {
        hasRefinedCenter = true;
        centerMapOnCoords(myLastPos);
        showToast(`🎯 GPS berhasil dipertajam (±${Math.round(acc)}m)!`);
    }

    const significantlyBetter = acc < lastSentAccuracy * 0.75
        || (lastSentAccuracy > GPS_GOOD_ACCURACY_M && acc <= GPS_GOOD_ACCURACY_M);
    sendLocation(myLastPos, isWarmupFallback || significantlyBetter);
}

function handleIncomingGpsFix(pos) {
    if (!isRadarActive || !pos || !isValidCoords(pos.coords)) return;

    const coords = cloneCoords(pos.coords);
    const acc = getAccuracyValue(coords);
    const now = Date.now();

    // Fase warm-up saat radar baru diaktifkan: hindari langsung mengunci titik kasar Wi-Fi/Cell
    if (myLastPos === null) {
        if (acc <= GPS_GOOD_ACCURACY_M || warmupExpired) {
            if (warmupTimer !== null) {
                clearTimeout(warmupTimer);
                warmupTimer = null;
            }
            warmupBestPos = null;
            acceptGpsFix(coords, { isWarmupFallback: warmupExpired && acc > GPS_GOOD_ACCURACY_M });
            return;
        }

        if (!warmupBestPos || acc <= getAccuracyValue(warmupBestPos)) {
            warmupBestPos = coords;
        }
        const bestAcc = getAccuracyValue(warmupBestPos);
        const accTxt = Number.isFinite(bestAcc) ? `±${Math.round(bestAcc)}m` : '...';
        document.getElementById('gps-telemetry').textContent = `🛰️ Mempertajam sinyal GPS (${accTxt})... tunggu sebentar`;
        document.getElementById('radarBtn').innerHTML = '🛰️ MENGUNCI GPS...';
        return;
    }

    // Setelah sudah punya lock sebelumnya: tolak lonjakan sinyal kasar agar pin tidak melompat
    const prevAcc = getAccuracyValue(myLastPos);
    const lockAgeMs = now - myLastPosAt;
    const isSharpPrev = prevAcc <= GPS_GOOD_ACCURACY_M;
    const isCoarseBounce = acc > GPS_ACCEPT_ACCURACY_M && isSharpPrev && lockAgeMs < GPS_STALE_LOCK_MS;
    const isMuchWorse = Number.isFinite(prevAcc) && acc > prevAcc * 2.0 && acc > 50 && lockAgeMs < GPS_STALE_LOCK_MS;

    if (isCoarseBounce || isMuchWorse) {
        updateTelemetry(myLastPos, `sinyal lemah ±${Math.round(acc)}m diabaikan`);
        return;
    }

    const improvedFromCoarse = prevAcc > GPS_GOOD_ACCURACY_M && acc <= GPS_GOOD_ACCURACY_M;
    acceptGpsFix(coords, { improvedFromCoarse });
}

function sendLocation(coords, force = false) {
    if (!isValidCoords(coords)) return;

    const now = Date.now();
    const elapsed = now - lastSendAt;
    if (!force && elapsed < SEND_INTERVAL_MS) {
        // Simpan koordinat terbaik/terbaru agar tidak hilang karena throttle
        if (!pendingCoords || getAccuracyValue(coords) <= getAccuracyValue(pendingCoords) * 1.2) {
            pendingCoords = cloneCoords(coords);
        }
        if (trailingSendTimer === null) {
            trailingSendTimer = setTimeout(() => {
                trailingSendTimer = null;
                if (isRadarActive && pendingCoords) {
                    const next = pendingCoords;
                    pendingCoords = null;
                    sendLocation(next, true);
                }
            }, SEND_INTERVAL_MS - elapsed);
        }
        return;
    }

    if (trailingSendTimer !== null) {
        clearTimeout(trailingSendTimer);
        trailingSendTimer = null;
    }
    pendingCoords = null;
    lastSendAt = now;

    const acc = getAccuracyValue(coords);
    lastSentAccuracy = acc;

    const speedKmh = (coords.speed !== null && coords.speed !== undefined && Number.isFinite(coords.speed) && coords.speed >= 0)
        ? (coords.speed * 3.6)
        : '';
    const heading = (coords.heading !== null && coords.heading !== undefined && Number.isFinite(coords.heading) && coords.heading >= 0 && coords.heading <= 360)
        ? coords.heading
        : '';
    const accuracy = Number.isFinite(acc) ? acc : '';

    const fd = new FormData();
    fd.append('id_anggota', CURRENT_USER_ID);
    fd.append('lat', coords.latitude);
    fd.append('lng', coords.longitude);
    if (accuracy !== '') fd.append('akurasi', accuracy.toFixed(1));
    if (speedKmh !== '') fd.append('kecepatan', speedKmh.toFixed(1));
    if (heading !== '') fd.append('heading', heading.toFixed(1));

    updateTelemetry(coords);

    fetch('update-lokasi.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(() => {
            lastSendCompletedAt = Date.now();
            updateRadar();
        })
        .catch(() => {
            document.getElementById('gps-telemetry').textContent = '⚠️ Sinyal lemah, gagal kirim koordinat';
        });
}

function toggleRadar() {
    const btn = document.getElementById('radarBtn');

    if (watchId === null) {
        if (!navigator.geolocation) {
            alert('Browser ini tidak mendukung GPS.');
            return;
        }

        isRadarActive = true;
        myLastPos = null;
        myLastPosAt = 0;
        lastSentAccuracy = Infinity;
        lastSendCompletedAt = 0;
        warmupBestPos = null;
        warmupExpired = false;
        pendingCoords = null;
        centerOnNextLock = true;
        hasRefinedCenter = false;
        hasNotifiedLowAcc = false;

        btn.innerHTML = '🛰️ MENGUNCI GPS...';
        document.getElementById('gps-telemetry').textContent = '🛰️ Mengunci sinyal GPS akurat...';

        // Batas tunggu warm-up: jika sinyal belum tajam (mis. di dalam ruangan / PC), pakai titik terbaik sementara
        warmupTimer = setTimeout(() => {
            warmupTimer = null;
            warmupExpired = true;
            if (isRadarActive && myLastPos === null && warmupBestPos) {
                const best = warmupBestPos;
                warmupBestPos = null;
                acceptGpsFix(best, { isWarmupFallback: true });
            }
        }, GPS_WARMUP_MS);

        watchId = navigator.geolocation.watchPosition(
            handleIncomingGpsFix,
            err => {
                let msg = 'Gagal membaca GPS';
                if (err.code === 1) {
                    msg = 'Izin lokasi ditolak! Aktifkan GPS browser.';
                    stopRadar();
                    alert(msg);
                } else if (err.code === 2) {
                    msg = 'Sinyal GPS belum tersedia';
                } else if (err.code === 3) {
                    msg = 'Timeout mengunci GPS, mencoba lagi...';
                }
                document.getElementById('gps-telemetry').textContent = '⚠️ ' + msg;
            },
            {
                enableHighAccuracy: true,
                maximumAge: 0,
                timeout: 20000
            }
        );

        // Heartbeat tiap 10 detik walau sedang diam di titik rest/lampu merah
        heartbeatTimer = setInterval(() => {
            if (isRadarActive && myLastPos && (Date.now() - lastSendAt) >= 9500) {
                sendLocation(myLastPos, true);
            }
        }, 10000);

        showToast('Radar live diaktifkan! Mengunci posisi GPS akurat...');
    } else {
        stopRadar();
        showToast('Radar live dimatikan.');
    }
}

function stopRadar() {
    const btn = document.getElementById('radarBtn');
    isRadarActive = false;
    centerOnNextLock = false;
    hasRefinedCenter = false;
    warmupBestPos = null;
    warmupExpired = false;
    pendingCoords = null;
    if (warmupTimer !== null) {
        clearTimeout(warmupTimer);
        warmupTimer = null;
    }
    if (trailingSendTimer !== null) {
        clearTimeout(trailingSendTimer);
        trailingSendTimer = null;
    }
    if (watchId !== null) {
        navigator.geolocation.clearWatch(watchId);
        watchId = null;
    }
    if (heartbeatTimer !== null) {
        clearInterval(heartbeatTimer);
        heartbeatTimer = null;
    }
    btn.innerHTML = '🚀 AKTIFKAN RADAR LIVE';
    btn.classList.remove('active');
    document.getElementById('gps-telemetry').textContent = '🛰️ GPS standby — tekan tombol untuk siaran live';
}

// ===== WAKE LOCK =====
async function toggleWakeLock() {
    const btn = document.getElementById('btn-wake');
    if (!('wakeLock' in navigator)) {
        showToast('Browser tidak mendukung Wake Lock.', 'err');
        return;
    }
    try {
        if (!wakeLock) {
            wakeLock = await navigator.wakeLock.request('screen');
            btn.classList.add('active');
            btn.textContent = '💡 Nyala';
            showToast('Layar dijaga tetap menyala.');
            wakeLock.addEventListener('release', () => {
                wakeLock = null;
                btn.classList.remove('active');
                btn.textContent = '💡 Layar';
            });
        } else {
            await wakeLock.release();
            wakeLock = null;
            btn.classList.remove('active');
            btn.textContent = '💡 Layar';
        }
    } catch {
        showToast('Gagal mengaktifkan kunci layar.', 'err');
    }
}

// ===== MAP FOCUS =====
function fitAllOnMap() {
    const bounds = [];
    membersData.forEach(u => {
        if (u.has_lokasi && u.latitude !== null && u.longitude !== null) {
            bounds.push([u.latitude, u.longitude]);
        }
    });
    restPointsData.forEach(r => {
        bounds.push([r.latitude, r.longitude]);
    });
    if (bounds.length === 1) {
        map.setView(bounds[0], 15, { animate: true });
    } else if (bounds.length > 1) {
        map.fitBounds(bounds, { padding: [56, 56], maxZoom: 16 });
    }
}

function focusMe() {
    if (myLastPos) {
        centerMapOnCoords(myLastPos);
        if (memberMarkers[CURRENT_USER_ID]) memberMarkers[CURRENT_USER_ID].openPopup();
        return;
    }
    const me = membersData.find(u => u.id === CURRENT_USER_ID && u.has_lokasi);
    if (me) {
        map.setView([me.latitude, me.longitude], 16, { animate: true });
        if (memberMarkers[me.id]) memberMarkers[me.id].openPopup();
    } else {
        showToast('Posisi Anda belum aktif. Aktifkan Radar dulu.', 'err');
    }
}

function focusLeader() {
    const leader = membersData.find(u => u.is_leader && u.has_lokasi);
    if (leader) {
        map.setView([leader.latitude, leader.longitude], 16, { animate: true });
        if (memberMarkers[leader.id]) memberMarkers[leader.id].openPopup();
    } else {
        showToast('Lokasi Leader belum tersedia.', 'err');
    }
}

// ===== REST POINTS (TITIK REST) =====
function makeRestIcon(r) {
    const isDone = r.status === 'tercapai';
    const label = `${isDone ? '✓ ' : '⛺ '}R${r.urutan}`;
    return L.divIcon({
        className: 'custom-rest-icon',
        html: `<div class="rest-pin ${isDone ? 'done' : ''}">${escapeHtml(label)}</div>`,
        iconSize: [52, 26],
        iconAnchor: [26, 13]
    });
}

function makeRestPopupHtml(r) {
    const isDone = r.status === 'tercapai';
    const navUrl = `https://www.google.com/maps/dir/?api=1&destination=${r.latitude},${r.longitude}`;
    let leaderBtns = '';
    if (isLeader) {
        leaderBtns = `
            <button type="button" class="btn-xs ok" data-action="toggle-rest" data-id="${r.id_rest}" data-next="${isDone ? 'belum' : 'tercapai'}">
                ${isDone ? '↺ Belum' : '✓ Tercapai'}
            </button>
            <button type="button" class="btn-xs" data-action="edit-rest" data-id="${r.id_rest}">✏️ Edit</button>
            <button type="button" class="btn-xs del" data-action="del-rest" data-id="${r.id_rest}">🗑️</button>
        `;
    }
    return `<div class="popup-body">
        <div class="popup-title">⛺ R${escapeHtml(r.urutan)} — ${escapeHtml(r.nama_rest)}</div>
        <div>Status: <b style="color:${isDone ? '#00e676' : '#ffab73'};">${isDone ? 'TERCAPAI' : 'BELUM TERCAPAI'}</b></div>
        ${r.catatan ? `<div style="margin-top:4px; color:#cbd5e1;">${escapeHtml(r.catatan)}</div>` : ''}
        <div class="popup-actions">
            <a class="btn-xs nav" href="${navUrl}" target="_blank" rel="noopener noreferrer">🧭 Navigasi</a>
            ${leaderBtns}
        </div>
    </div>`;
}

function loadTitikRest() {
    fetch('get-titik-rest.php')
        .then(res => {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.json();
        })
        .then(payload => {
            if (payload.status !== 'success') return;
            if (typeof payload.is_leader === 'boolean') {
                isLeader = payload.is_leader;
            }
            const list = Array.isArray(payload.data) ? payload.data : [];

            if (hasLoadedRestOnce) {
                list.forEach(r => {
                    if (!knownRestIds.has(r.id_rest)) {
                        showToast(`⛺ Titik rest baru: R${r.urutan} — ${r.nama_rest}`, 'rest');
                    }
                });
            }
            knownRestIds = new Set(list.map(r => r.id_rest));
            hasLoadedRestOnce = true;

            restPointsData = list;
            document.getElementById('count-rest').textContent = list.length;

            syncRestMarkers();
            renderRestList();
        })
        .catch(() => {});
}

function syncRestMarkers() {
    const activeIds = new Set();
    const routeCoords = [];

    restPointsData.forEach(r => {
        activeIds.add(String(r.id_rest));
        const pos = [r.latitude, r.longitude];
        routeCoords.push(pos);
        const icon = makeRestIcon(r);
        const popup = makeRestPopupHtml(r);

        if (restMarkers[r.id_rest]) {
            restMarkers[r.id_rest].setLatLng(pos).setIcon(icon).setPopupContent(popup);
        } else {
            restMarkers[r.id_rest] = L.marker(pos, { icon, zIndexOffset: 400 })
                .addTo(map)
                .bindPopup(popup);
        }
    });

    Object.keys(restMarkers).forEach(id => {
        if (!activeIds.has(id)) {
            map.removeLayer(restMarkers[id]);
            delete restMarkers[id];
        }
    });

    if (routeCoords.length > 1) {
        if (restRouteLine) {
            restRouteLine.setLatLngs(routeCoords);
        } else {
            restRouteLine = L.polyline(routeCoords, {
                color: '#ff5e00',
                weight: 3,
                dashArray: '8, 8',
                opacity: 0.85
            }).addTo(map);
        }
    } else if (restRouteLine) {
        map.removeLayer(restRouteLine);
        restRouteLine = null;
    }
}

function renderRestList() {
    const el = document.getElementById('rest-list');
    if (restPointsData.length === 0) {
        el.innerHTML = '<div class="empty-note">Belum ada titik rest yang dibuat Leader.</div>';
        return;
    }

    const me = membersData.find(u => u.id === CURRENT_USER_ID && u.has_lokasi);
    const myLat = myLastPos ? myLastPos.latitude : (me ? me.latitude : null);
    const myLng = myLastPos ? myLastPos.longitude : (me ? me.longitude : null);
    const leader = membersData.find(u => u.is_leader && u.has_lokasi);

    el.innerHTML = restPointsData.map(r => {
        const isDone = r.status === 'tercapai';
        const distMe = (myLat !== null && myLng !== null)
            ? `<span>📍 Dari saya: ${escapeHtml(formatDistance(haversineKm(myLat, myLng, r.latitude, r.longitude)))}</span>`
            : '';
        const distLeader = (leader && leader.latitude !== null && leader.longitude !== null)
            ? `<span>👑 Dari leader: ${escapeHtml(formatDistance(haversineKm(leader.latitude, leader.longitude, r.latitude, r.longitude)))}</span>`
            : '';
        const navUrl = `https://www.google.com/maps/dir/?api=1&destination=${r.latitude},${r.longitude}`;

        return `
        <div class="rest-card ${isDone ? 'done' : ''}" data-lat="${r.latitude}" data-lng="${r.longitude}" data-rest-id="${r.id_rest}">
            <div class="rest-head">
                <span class="rest-pill">${isDone ? '✓ ' : ''}R${escapeHtml(r.urutan)}</span>
                <span class="rest-name">${escapeHtml(r.nama_rest)}</span>
                <span class="rest-status-text">${isDone ? 'Tercapai' : 'Aktif'}</span>
            </div>
            ${r.catatan ? `<p class="rest-note">${escapeHtml(r.catatan)}</p>` : ''}
            ${(distMe || distLeader) ? `<div class="rest-dist">${distMe}${distLeader}</div>` : ''}
            <div class="rest-btns">
                <a class="btn-xs nav" href="${navUrl}" target="_blank" rel="noopener noreferrer" onclick="event.stopPropagation()">🧭 Navigasi</a>
                ${isLeader ? `
                    <button type="button" class="btn-xs ok" data-action="toggle-rest" data-id="${r.id_rest}" data-next="${isDone ? 'belum' : 'tercapai'}">
                        ${isDone ? '↺ Buka' : '✓ Tercapai'}
                    </button>
                    <button type="button" class="btn-xs" data-action="edit-rest" data-id="${r.id_rest}">✏️ Edit</button>
                    <button type="button" class="btn-xs del" data-action="del-rest" data-id="${r.id_rest}">🗑️</button>
                ` : ''}
            </div>
        </div>`;
    }).join('');

    el.querySelectorAll('.rest-card').forEach(card => {
        card.addEventListener('click', (e) => {
            if (e.target.closest('button, a')) return;
            const lat = parseFloat(card.dataset.lat);
            const lng = parseFloat(card.dataset.lng);
            const id = card.dataset.restId;
            if (!Number.isNaN(lat) && !Number.isNaN(lng)) {
                map.setView([lat, lng], 16, { animate: true });
                if (restMarkers[id]) restMarkers[id].openPopup();
            }
        });
    });
}

// Delegate action buttons inside both rest list and Leaflet popups
document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-action]');
    if (!btn) return;
    const action = btn.dataset.action;
    const id = parseInt(btn.dataset.id, 10);
    if (!id) return;

    if (action === 'toggle-rest') {
        e.stopPropagation();
        toggleRestStatus(id, btn.dataset.next);
    } else if (action === 'edit-rest') {
        e.stopPropagation();
        const item = restPointsData.find(r => r.id_rest === id);
        if (item) openRestModal(item);
    } else if (action === 'del-rest') {
        e.stopPropagation();
        deleteRestPoint(id);
    }
});

function togglePickMode(forceState) {
    pickMode = typeof forceState === 'boolean' ? forceState : !pickMode;
    document.getElementById('map').classList.toggle('pick-mode', pickMode);
    document.getElementById('pick-banner').classList.toggle('show', pickMode);
    const pickBtn = document.getElementById('btn-rest-pick');
    if (pickBtn) pickBtn.classList.toggle('active', pickMode);
    if (!pickMode && pickPreviewMarker) {
        map.removeLayer(pickPreviewMarker);
        pickPreviewMarker = null;
    }
}

function openRestAtMyLocation() {
    if (myLastPos && getAccuracyValue(myLastPos) <= GPS_ACCEPT_ACCURACY_M && (Date.now() - myLastPosAt) < 15000) {
        openRestModal({ lat: myLastPos.latitude, lng: myLastPos.longitude });
        return;
    }
    if (!navigator.geolocation) {
        showToast('Browser tidak mendukung GPS.', 'err');
        return;
    }
    showToast('Mengambil lokasi GPS terbaru Anda...');
    navigator.geolocation.getCurrentPosition(
        pos => {
            if (!isValidCoords(pos.coords)) {
                showToast('Koordinat GPS tidak valid. Gunakan "Pilih di Peta".', 'err');
                return;
            }
            const acc = getAccuracyValue(pos.coords);
            if (acc > GPS_ACCEPT_ACCURACY_M) {
                showToast(`Akurasi GPS rendah (±${Math.round(acc)}m). Cek kembali posisi titik di peta.`, 'err');
            }
            if (!myLastPos || acc <= getAccuracyValue(myLastPos)) {
                myLastPos = cloneCoords(pos.coords);
                myLastPosAt = Date.now();
            }
            openRestModal({ lat: pos.coords.latitude, lng: pos.coords.longitude });
        },
        () => {
            showToast('GPS gagal dibaca. Gunakan "Pilih di Peta".', 'err');
        },
        { enableHighAccuracy: true, maximumAge: 0, timeout: 15000 }
    );
}

function openRestModal(data = {}) {
    const isEdit = Boolean(data.id_rest);
    document.getElementById('rest-modal-title').textContent = isEdit
        ? `✏️ Edit Titik Rest (R${data.urutan})`
        : '⛺ Tambah Titik Rest';
    document.getElementById('rest-id').value = isEdit ? data.id_rest : '';
    document.getElementById('rest-nama').value = isEdit ? (data.nama_rest || '') : '';
    document.getElementById('rest-catatan').value = isEdit ? (data.catatan || '') : '';
    document.getElementById('rest-status').value = isEdit ? (data.status || 'belum') : 'belum';

    const nextUrutan = restPointsData.reduce((m, r) => Math.max(m, Number(r.urutan) || 0), 0) + 1;
    document.getElementById('rest-urutan').value = isEdit ? data.urutan : nextUrutan;

    const latVal = data.latitude ?? data.lat ?? '';
    const lngVal = data.longitude ?? data.lng ?? '';
    document.getElementById('rest-lat').value = latVal !== '' ? Number(latVal).toFixed(6) : '';
    document.getElementById('rest-lng').value = lngVal !== '' ? Number(lngVal).toFixed(6) : '';

    const errBox = document.getElementById('rest-modal-err');
    errBox.style.display = 'none';
    errBox.textContent = '';

    document.getElementById('rest-modal').classList.add('open');
    setTimeout(() => document.getElementById('rest-nama').focus(), 80);
}

function closeRestModal() {
    document.getElementById('rest-modal').classList.remove('open');
    if (pickPreviewMarker) {
        map.removeLayer(pickPreviewMarker);
        pickPreviewMarker = null;
    }
}

function submitRestForm(event) {
    event.preventDefault();
    const errBox = document.getElementById('rest-modal-err');
    const saveBtn = document.getElementById('rest-save-btn');
    errBox.style.display = 'none';

    const idRest = document.getElementById('rest-id').value;
    const fd = new FormData();
    if (idRest) fd.append('id_rest', idRest);
    fd.append('nama_rest', document.getElementById('rest-nama').value.trim());
    fd.append('urutan', document.getElementById('rest-urutan').value);
    fd.append('status', document.getElementById('rest-status').value);
    fd.append('catatan', document.getElementById('rest-catatan').value.trim());
    fd.append('lat', document.getElementById('rest-lat').value);
    fd.append('lng', document.getElementById('rest-lng').value);

    saveBtn.disabled = true;
    fetch(idRest ? 'update-titik-rest.php' : 'tambah-titik-rest.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
            if (res.status !== 'success') {
                errBox.textContent = res.message || 'Gagal menyimpan titik rest';
                errBox.style.display = 'block';
                return;
            }
            closeRestModal();
            showToast(idRest ? 'Titik rest diperbarui.' : '⛺ Titik rest ditambahkan!', 'rest');
            loadTitikRest();
            if (res.data && res.data.latitude && res.data.longitude) {
                map.setView([res.data.latitude, res.data.longitude], 15, { animate: true });
            }
        })
        .catch(() => {
            errBox.textContent = 'Terjadi gangguan jaringan.';
            errBox.style.display = 'block';
        })
        .finally(() => {
            saveBtn.disabled = false;
        });
}

function toggleRestStatus(idRest, nextStatus) {
    const fd = new FormData();
    fd.append('id_rest', idRest);
    fd.append('status', nextStatus);
    fetch('update-titik-rest.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
            if (res.status === 'success') {
                showToast(nextStatus === 'tercapai' ? '✓ Titik rest ditandai tercapai!' : 'Titik rest dibuka kembali.', 'rest');
                loadTitikRest();
            } else {
                showToast(res.message || 'Gagal update status', 'err');
            }
        })
        .catch(() => showToast('Gagal terhubung ke server', 'err'));
}

function deleteRestPoint(idRest) {
    if (!confirm('Hapus titik rest ini dari peta?')) return;
    const fd = new FormData();
    fd.append('id_rest', idRest);
    fetch('hapus-titik-rest.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
            if (res.status === 'success') {
                showToast('Titik rest dihapus.');
                loadTitikRest();
            } else {
                showToast(res.message || 'Gagal menghapus', 'err');
            }
        })
        .catch(() => showToast('Gagal terhubung ke server', 'err'));
}

// ===== CHAT =====
function renderChatInto(elId, data) {
    const box = document.getElementById(elId);
    if (!box) return;
    if (!Array.isArray(data) || data.length === 0) {
        box.innerHTML = '<div class="empty-note">Belum ada pesan.</div>';
        return;
    }
    const atBottom = box.scrollHeight - box.scrollTop <= box.clientHeight + 24;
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
}

function loadChat() {
    fetch('get-chat.php')
        .then(res => {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.json();
        })
        .then(data => {
            renderChatInto('chat-messages-desktop', data);
            renderChatInto('chat-messages-mobile', data);
        })
        .catch(() => {});
}

function kirimPesan(inputId) {
    const input = document.getElementById(inputId);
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
                showToast(res.message || 'Gagal mengirim pesan.', 'err');
            }
        })
        .catch(() => showToast('Gagal mengirim pesan.', 'err'));
}

function clearChat() {
    if (!confirm('Hapus semua pesan chat untuk seluruh anggota?')) return;
    fetch('clear-chat.php', { method: 'POST' })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                showToast(res.message || 'Chat dibersihkan.');
                loadChat();
            } else {
                showToast(res.message || 'Gagal membersihkan chat.', 'err');
            }
        })
        .catch(() => showToast('Gagal terhubung ke server.', 'err'));
}

// ===== BOOT =====
loadChat();
updateRadar();
loadTitikRest();
setInterval(loadChat, 5000);
setInterval(updateRadar, 4000);
setInterval(loadTitikRest, 6000);
</script>

</body>
</html>
