<?php
$host = getenv('DB_HOST') ?: 'localhost';
$db_name = getenv('DB_NAME') ?: 'bobrok_app';
$username = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASS') ?: '';

try {
    $dsn = "mysql:host=$host;dbname=$db_name;charset=utf8mb4";
    $conn = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    $isApi = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
        || str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'get-')
        || str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'kirim-pesan')
        || str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'clear-chat')
        || str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'update-')
        || str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'tambah-titik-rest')
        || str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'hapus-titik-rest');
    if ($isApi) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'error', 'error' => 'Koneksi database gagal']);
    } else {
        echo 'Koneksi database gagal. Pastikan MySQL berjalan dan database bobrok_app sudah dibuat.';
    }
    exit;
}

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('getFotoProfilUrl')) {
    function getFotoProfilUrl(?string $filename): string
    {
        $clean = trim((string)($filename ?? ''));
        if ($clean === '' || !preg_match('/^[a-zA-Z0-9._-]+$/', $clean)) {
            return 'logo.png';
        }
        $fullPath = __DIR__ . '/uploads/profil/' . $clean;
        if (!is_file($fullPath)) {
            return 'logo.png';
        }
        return 'uploads/profil/' . $clean;
    }
}

if (!function_exists('getMemberFotoProfil')) {
    function getMemberFotoProfil(PDO $conn, int $userId): ?string
    {
        if ($userId <= 0) {
            return null;
        }
        try {
            $stmt = $conn->prepare("SELECT foto_profil FROM anggota WHERE id = ? LIMIT 1");
            $stmt->execute([$userId]);
            $val = $stmt->fetchColumn();
            return ($val !== false && $val !== null && $val !== '') ? (string)$val : null;
        } catch (PDOException $ex) {
            if ($ex->getCode() === '42S22') {
                return null;
            }
            error_log('getMemberFotoProfil error: ' . $ex->getMessage());
            return null;
        }
    }
}
