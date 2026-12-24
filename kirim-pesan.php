<?php
require_once __DIR__ . '/db.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method tidak diizinkan']);
    exit;
}

$id = isset($_POST['id_anggota']) ? (int)$_POST['id_anggota'] : 0;
$pesan = isset($_POST['pesan']) ? trim((string)$_POST['pesan']) : '';

if ($id <= 0 || $pesan === '') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'ID anggota dan pesan wajib diisi']);
    exit;
}

if (mb_strlen($pesan) > 500) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Pesan maksimal 500 karakter']);
    exit;
}

try {
    $sql = "INSERT INTO chat (id_anggota, pesan) VALUES (?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$id, $pesan]);

    echo json_encode(['status' => 'success', 'message' => 'Pesan terkirim']);
} catch (PDOException $ex) {
    error_log('kirim-pesan.php error: ' . $ex->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Gagal mengirim pesan']);
}
