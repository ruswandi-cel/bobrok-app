<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isApiEndpoint(): bool
{
    $script = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $accept = (string)($_SERVER['HTTP_ACCEPT'] ?? '');
    if (str_contains($accept, 'application/json')) {
        return true;
    }
    foreach (['get-', 'update-', 'kirim-pesan', 'clear-chat', 'tambah-titik-rest', 'hapus-titik-rest'] as $prefix) {
        if (str_starts_with($script, $prefix)) {
            return true;
        }
    }
    return false;
}

function safeNextPath(string $next): string
{
    $next = trim($next);
    if ($next === '') {
        return 'index.php';
    }
    // Hanya izinkan nama file PHP lokal sederhana tanpa skema/path traversal
    if (preg_match('/^[a-zA-Z0-9_-]+\.php$/', $next) && $next !== 'login.php' && $next !== 'logout.php') {
        return $next;
    }
    return 'index.php';
}

function cekLogin(): void
{
    if (!empty($_SESSION['user_id'])) {
        return;
    }

    if (isApiEndpoint()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status' => 'error',
            'message' => 'Silakan login terlebih dahulu',
        ]);
        exit;
    }

    $current = basename((string)($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
    $next = safeNextPath($current);
    header('Location: login.php?next=' . rawurlencode($next));
    exit;
}

function currentUserId(): int
{
    cekLogin();
    return (int)($_SESSION['user_id'] ?? 0);
}

function currentUserName(): string
{
    cekLogin();
    return (string)($_SESSION['nama'] ?? 'Anggota');
}

function isLeader(PDO $conn, ?int $userId = null): bool
{
    $uid = $userId ?? currentUserId();
    if ($uid <= 0) {
        return false;
    }

    try {
        $stmt = $conn->prepare("SELECT role, no_urut FROM anggota WHERE id = ? LIMIT 1");
        $stmt->execute([$uid]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return false;
        }
        if (($row['role'] ?? '') === 'leader') {
            return true;
        }
        // Fallback jika belum ada anggota dengan role='leader'
        $hasLeader = (int)$conn->query("SELECT COUNT(*) FROM anggota WHERE role = 'leader'")->fetchColumn();
        if ($hasLeader === 0) {
            $minUrut = (int)$conn->query("SELECT MIN(no_urut) FROM anggota")->fetchColumn();
            return (int)$row['no_urut'] === $minUrut;
        }
        return false;
    } catch (PDOException $ex) {
        // Fallback untuk schema lama sebelum migrate-tracking.sql dijalankan
        if ($ex->getCode() === '42S22') {
            try {
                $stmt = $conn->prepare("SELECT no_urut FROM anggota WHERE id = ? LIMIT 1");
                $stmt->execute([$uid]);
                $noUrut = $stmt->fetchColumn();
                if ($noUrut === false) {
                    return false;
                }
                $minUrut = (int)$conn->query("SELECT MIN(no_urut) FROM anggota")->fetchColumn();
                return (int)$noUrut === $minUrut;
            } catch (PDOException $inner) {
                error_log('isLeader fallback error: ' . $inner->getMessage());
                return false;
            }
        }
        error_log('isLeader error: ' . $ex->getMessage());
        return false;
    }
}

function getActiveTrip(PDO $conn): ?array
{
    try {
        $stmt = $conn->query("SELECT * FROM trip WHERE status = 'aktif' ORDER BY id_trip DESC LIMIT 1");
        $trip = $stmt->fetch(PDO::FETCH_ASSOC);
        return $trip ?: null;
    } catch (PDOException $ex) {
        error_log('getActiveTrip error: ' . $ex->getMessage());
        return null;
    }
}
