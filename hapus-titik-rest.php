<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'message' => 'Method tidak diizinkan',
    ]);
    exit;
}

if (!isLeader($conn)) {
    http_response_code(403);
    echo json_encode([
        'status' => 'error',
        'message' => 'Hanya Leader yang dapat menghapus titik rest',
    ]);
    exit;
}

$idRest = isset($_POST['id_rest']) && is_numeric($_POST['id_rest']) ? (int)$_POST['id_rest'] : 0;
if ($idRest <= 0) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'ID titik rest tidak valid',
    ]);
    exit;
}

try {
    $stmt = $conn->prepare("DELETE FROM titik_rest WHERE id_rest = ?");
    $stmt->execute([$idRest]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode([
            'status' => 'error',
            'message' => 'Titik rest tidak ditemukan',
        ]);
        exit;
    }

    echo json_encode([
        'status' => 'success',
        'message' => 'Titik rest dihapus',
    ]);
} catch (PDOException $ex) {
    error_log('hapus-titik-rest.php error: ' . $ex->getMessage());
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Gagal menghapus titik rest',
    ]);
}
