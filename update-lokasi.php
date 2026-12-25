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

if (!isset($_POST['lat'], $_POST['lng'])
    || !is_numeric($_POST['lat'])
    || !is_numeric($_POST['lng'])) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Koordinat lat dan lng wajib diisi',
    ]);
    exit;
}

$id = currentUserId();

$lat = (float)$_POST['lat'];
$lng = (float)$_POST['lng'];

$akurasi = (isset($_POST['akurasi']) && $_POST['akurasi'] !== '' && is_numeric($_POST['akurasi']))
    ? round(max(0.0, min(50000.0, (float)$_POST['akurasi'])), 2)
    : null;

$kecepatan = (isset($_POST['kecepatan']) && $_POST['kecepatan'] !== '' && is_numeric($_POST['kecepatan']))
    ? round(max(0.0, min(400.0, (float)$_POST['kecepatan'])), 2)
    : null;

$heading = (isset($_POST['heading']) && $_POST['heading'] !== '' && is_numeric($_POST['heading']))
    ? round(fmod(fmod((float)$_POST['heading'], 360.0) + 360.0, 360.0), 1)
    : null;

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
                akurasi = :akurasi,
                kecepatan = :kecepatan,
                heading = :heading,
                status = 'online',
                terakhir_online = NOW()
            WHERE id = :id";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':lat' => $lat,
        ':lng' => $lng,
        ':akurasi' => $akurasi,
        ':kecepatan' => $kecepatan,
        ':heading' => $heading,
        ':id' => $id,
    ]);

    echo json_encode([
        'status' => 'success',
        'message' => 'Lokasi terupdate',
        'data' => [
            'id' => $id,
            'lat' => $lat,
            'lng' => $lng,
            'akurasi' => $akurasi,
            'kecepatan' => $kecepatan,
            'heading' => $heading,
        ],
    ]);
} catch (PDOException $ex) {
    // Fallback jika kolom akurasi/kecepatan/heading belum dimigrasi
    if ($ex->getCode() === '42S22') {
        try {
            $sql = "UPDATE anggota
                    SET latitude = :lat,
                        longitude = :lng,
                        status = 'online',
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
                'message' => 'Lokasi terupdate (mode dasar)',
                'schema_outdated' => true,
                'data' => [
                    'id' => $id,
                    'lat' => $lat,
                    'lng' => $lng,
                ],
            ]);
            exit;
        } catch (PDOException $inner) {
            error_log('update-lokasi.php fallback error: ' . $inner->getMessage());
        }
    }

    error_log('update-lokasi.php error: ' . $ex->getMessage());
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Gagal memperbarui lokasi',
    ]);
}
