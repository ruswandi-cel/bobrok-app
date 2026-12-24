<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function cekLogin(): void
{
    // MODE DEV (sementara bypass login sampai halaman login dibuat)
    $DEV_MODE = true;

    if ($DEV_MODE) {
        if (!isset($_SESSION['user_id'])) {
            $_SESSION['user_id'] = 1;
            $_SESSION['nama'] = 'Elliot';
        }
        return;
    }

    // MODE REAL (aktifkan jika login.php sudah tersedia)
    if (!isset($_SESSION['user_id'])) {
        header('Location: index.php');
        exit;
    }
}

function currentUserId(): int
{
    cekLogin();
    return (int)($_SESSION['user_id'] ?? 1);
}

function currentUserName(): string
{
    cekLogin();
    return (string)($_SESSION['nama'] ?? 'Anggota');
}
