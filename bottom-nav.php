<?php
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$navItems = [
    ['href' => 'index.php', 'icon' => '🏠', 'label' => 'Home'],
    ['href' => 'tracking.php', 'icon' => '📍', 'label' => 'Radar'],
    ['href' => 'kas.php', 'icon' => '💰', 'label' => 'Kas'],
    ['href' => 'galeri.php', 'icon' => '🎞️', 'label' => 'Galeri'],
    ['href' => 'event.php', 'icon' => '📅', 'label' => 'Trip'],
];
?>
<nav class="bottom-nav" aria-label="Navigasi mobile">
    <div class="bottom-nav-inner">
        <?php foreach ($navItems as $item): ?>
            <a href="<?= $item['href'] ?>" class="<?= $currentPage === $item['href'] ? 'active' : '' ?>">
                <span class="nav-ico"><?= $item['icon'] ?></span>
                <span><?= $item['label'] ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</nav>
