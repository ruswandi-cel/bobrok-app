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
        'message' => 'Hanya Leader yang dapat membersihkan chat',
    ]);
    exit;
}

try {
    $stmt = $conn->prepare("DELETE FROM chat");
    $stmt->execute();
    $deleted = $stmt->rowCount();

    echo json_encode([
        'status' => 'success',
        'deleted' => $deleted,
        'message' => "Chat dibersihkan ($deleted pesan dihapus)",
    ]);
} catch (PDOException $ex) {
    error_log('clear-chat.php error: ' . $ex->getMessage());
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Gagal membersihkan chat',
    ]);
}
