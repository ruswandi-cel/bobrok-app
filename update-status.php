<?php
require_once __DIR__ . '/db.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method tidak diizinkan']);
    exit;
}

$id = isset($_POST['id_barang']) && is_numeric($_POST['id_barang']) ? (int)$_POST['id_barang'] : 0;
$status = isset($_POST['status']) ? trim((string)$_POST['status']) : '';

if ($id <= 0 || $status === '') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Parameter tidak valid']);
    exit;
}

try {
    $sql = "UPDATE inventaris SET status = ? WHERE id_barang = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$status, $id]);

    echo json_encode(['status' => 'success', 'message' => 'Status diperbarui']);
} catch (PDOException $ex) {
    error_log('update-status.php error: ' . $ex->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Gagal memperbarui status']);
}
