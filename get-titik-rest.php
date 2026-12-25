<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';
header('Content-Type: application/json; charset=utf-8');

try {
    $trip = getActiveTrip($conn);
    $idTrip = $trip ? (int)$trip['id_trip'] : null;

    if ($idTrip !== null) {
        $stmt = $conn->prepare("
            SELECT id_rest, id_trip, urutan, nama_rest, latitude, longitude, catatan, status, created_at
            FROM titik_rest
            WHERE id_trip = :id_trip OR id_trip IS NULL
            ORDER BY urutan ASC, id_rest ASC
        ");
        $stmt->execute([':id_trip' => $idTrip]);
    } else {
        $stmt = $conn->query("
            SELECT id_rest, id_trip, urutan, nama_rest, latitude, longitude, catatan, status, created_at
            FROM titik_rest
            WHERE id_trip IS NULL
            ORDER BY urutan ASC, id_rest ASC
        ");
    }

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $data = array_map(static function (array $row): array {
        return [
            'id_rest' => (int)$row['id_rest'],
            'id_trip' => $row['id_trip'] !== null ? (int)$row['id_trip'] : null,
            'urutan' => (int)$row['urutan'],
            'nama_rest' => $row['nama_rest'],
            'latitude' => (float)$row['latitude'],
            'longitude' => (float)$row['longitude'],
            'catatan' => $row['catatan'] ?? '',
            'status' => $row['status'],
            'created_at' => $row['created_at'],
        ];
    }, $rows);

    echo json_encode([
        'status' => 'success',
        'id_trip' => $idTrip,
        'total' => count($data),
        'is_leader' => isLeader($conn),
        'data' => $data,
    ]);
} catch (PDOException $ex) {
    error_log('get-titik-rest.php error: ' . $ex->getMessage());
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Gagal memuat titik rest',
    ]);
}
