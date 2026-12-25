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
        'message' => 'Hanya Leader yang dapat membuat titik rest',
    ]);
    exit;
}

$nama = trim((string)($_POST['nama_rest'] ?? ''));
$catatan = trim((string)($_POST['catatan'] ?? ''));
$latRaw = $_POST['lat'] ?? null;
$lngRaw = $_POST['lng'] ?? null;
$urutanRaw = $_POST['urutan'] ?? null;
$status = trim((string)($_POST['status'] ?? 'belum'));

if ($nama === '' || mb_strlen($nama) > 150) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Nama titik rest wajib diisi (maksimal 150 karakter)',
    ]);
    exit;
}

if (mb_strlen($catatan) > 255) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Catatan maksimal 255 karakter',
    ]);
    exit;
}

if (!is_numeric($latRaw) || !is_numeric($lngRaw)) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Koordinat latitude dan longitude tidak valid',
    ]);
    exit;
}

$lat = (float)$latRaw;
$lng = (float)$lngRaw;

if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Koordinat di luar batas valid',
    ]);
    exit;
}

if (!in_array($status, ['belum', 'tercapai'], true)) {
    $status = 'belum';
}

try {
    $trip = getActiveTrip($conn);
    $idTrip = $trip ? (int)$trip['id_trip'] : null;

    if ($urutanRaw !== null && $urutanRaw !== '' && is_numeric($urutanRaw) && (int)$urutanRaw > 0) {
        $urutan = (int)$urutanRaw;
    } else {
        if ($idTrip !== null) {
            $maxStmt = $conn->prepare("SELECT COALESCE(MAX(urutan), 0) FROM titik_rest WHERE id_trip = ? OR id_trip IS NULL");
            $maxStmt->execute([$idTrip]);
        } else {
            $maxStmt = $conn->query("SELECT COALESCE(MAX(urutan), 0) FROM titik_rest WHERE id_trip IS NULL");
        }
        $urutan = ((int)$maxStmt->fetchColumn()) + 1;
    }

    $stmt = $conn->prepare("
        INSERT INTO titik_rest (id_trip, urutan, nama_rest, latitude, longitude, catatan, status)
        VALUES (:id_trip, :urutan, :nama_rest, :lat, :lng, :catatan, :status)
    ");
    $stmt->execute([
        ':id_trip' => $idTrip,
        ':urutan' => $urutan,
        ':nama_rest' => $nama,
        ':lat' => $lat,
        ':lng' => $lng,
        ':catatan' => $catatan !== '' ? $catatan : null,
        ':status' => $status,
    ]);

    $newId = (int)$conn->lastInsertId();

    echo json_encode([
        'status' => 'success',
        'message' => 'Titik rest berhasil dibuat',
        'data' => [
            'id_rest' => $newId,
            'id_trip' => $idTrip,
            'urutan' => $urutan,
            'nama_rest' => $nama,
            'latitude' => $lat,
            'longitude' => $lng,
            'catatan' => $catatan,
            'status' => $status,
        ],
    ]);
} catch (PDOException $ex) {
    error_log('tambah-titik-rest.php error: ' . $ex->getMessage());
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Gagal menyimpan titik rest',
    ]);
}
