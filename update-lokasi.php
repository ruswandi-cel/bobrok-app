<?php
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

if (!isset($_POST['id_anggota'], $_POST['lat'], $_POST['lng'])
    || !is_numeric($_POST['id_anggota'])
    || !is_numeric($_POST['lat'])
    || !is_numeric($_POST['lng'])) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Parameter tidak valid',
    ]);
    exit;
}

$id = (int)$_POST['id_anggota'];
$lat = (float)$_POST['lat'];
$lng = (float)$_POST['lng'];

if ($id <= 0 || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Koordinat atau ID anggota di luar batas valid',
    ]);
    exit;
}

try {
    $sql = "UPDATE anggota
            SET latitude = :lat,
                longitude = :lng,
                terakhir_online = NOW()
            WHERE id = :id";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':lat' => $lat,
        ':lng' => $lng,
        ':id' => $id,
    ]);

    echo json_encode([
        'status' => 'success',
        'message' => 'Lokasi terupdate',
        'data' => [
            'id' => $id,
            'lat' => $lat,
            'lng' => $lng,
        ],
    ]);
} catch (PDOException $ex) {
    error_log('update-lokasi.php error: ' . $ex->getMessage());
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Gagal memperbarui lokasi',
    ]);
}
