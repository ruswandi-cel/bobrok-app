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
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav style="background: #15191d; padding: 15px; border-bottom: 1px solid #2c3136;">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <a href="index.php" style="display: flex; align-items: center; text-decoration: none;">
                <span style="display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; border-radius: 50%; background: #007bff; color: #fff; font-weight: bold; margin-right: 10px;">B</span>
                <span style="font-weight: bold; color: #007bff;">BOBROK HUB</span>
            </a>
            <div style="font-size: 14px; color: #adb5bd;">
                Halo, <strong><?= $namaUser ?></strong>
            </div>
        </div>
    </nav>
