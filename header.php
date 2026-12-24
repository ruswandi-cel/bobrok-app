<?php
require_once __DIR__ . '/auth.php';
$namaUser = htmlspecialchars(currentUserName(), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BOBROK HUB - Safety &amp; Brotherhood</title>
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="stylesheet" href="style.css">
</head>
<body class="has-bottom-nav">
    <header class="app-topbar">
        <div class="app-topbar-inner">
            <a href="index.php" class="brand-link">
                <img src="logo.png" alt="Logo Bobrok Team" class="brand-logo-sm">
                <span>BOBROK <span style="color:#00aaff;">HUB</span></span>
            </a>
            <?php require __DIR__ . '/topbar-nav.php'; ?>
            <div class="topbar-actions" style="font-size: 13px; color: #adb5bd;">
                Halo, <strong style="color:#f8f9fa;"><?= $namaUser ?></strong>
            </div>
        </div>
    </header>
