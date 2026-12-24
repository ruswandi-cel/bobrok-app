<?php
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$topNavItems = [
    ['href' => 'index.php', 'label' => '🏠 Home'],
    ['href' => 'tracking.php', 'label' => '📍 Radar Live'],
    ['href' => 'kas.php', 'label' => '💰 Kas Besar'],
    ['href' => 'galeri.php', 'label' => '🎞️ Galeri'],
    ['href' => 'event.php', 'label' => '📅 Info Trip'],
    ['href' => 'checklist.php', 'label' => '🎒 Logistik'],
    ['href' => 'list.php', 'label' => '👥 Anggota'],
];
?>
<nav class="topbar-nav" aria-label="Navigasi desktop">
    <?php foreach ($topNavItems as $item): ?>
        <a href="<?= $item['href'] ?>" class="<?= $currentPage === $item['href'] ? 'active' : '' ?>">
            <?= $item['label'] ?>
        </a>
    <?php endforeach; ?>
</nav>
