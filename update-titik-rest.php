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
        'message' => 'Hanya Leader yang dapat mengubah titik rest',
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
    $check = $conn->prepare("SELECT * FROM titik_rest WHERE id_rest = ? LIMIT 1");
    $check->execute([$idRest]);
    $existing = $check->fetch(PDO::FETCH_ASSOC);

    if (!$existing) {
        http_response_code(404);
        echo json_encode([
            'status' => 'error',
            'message' => 'Titik rest tidak ditemukan',
        ]);
        exit;
    }

    $fields = [];
    $params = [':id_rest' => $idRest];

    if (array_key_exists('nama_rest', $_POST)) {
        $nama = trim((string)$_POST['nama_rest']);
        if ($nama === '' || mb_strlen($nama) > 150) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Nama titik rest wajib diisi (maks 150 karakter)']);
            exit;
        }
        $fields[] = 'nama_rest = :nama_rest';
        $params[':nama_rest'] = $nama;
    }

    if (array_key_exists('catatan', $_POST)) {
        $catatan = trim((string)$_POST['catatan']);
        if (mb_strlen($catatan) > 255) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Catatan maksimal 255 karakter']);
            exit;
        }
        $fields[] = 'catatan = :catatan';
        $params[':catatan'] = $catatan !== '' ? $catatan : null;
    }

    if (array_key_exists('urutan', $_POST) && $_POST['urutan'] !== '') {
        if (!is_numeric($_POST['urutan']) || (int)$_POST['urutan'] <= 0) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Urutan harus berupa angka positif']);
            exit;
        }
        $fields[] = 'urutan = :urutan';
        $params[':urutan'] = (int)$_POST['urutan'];
    }

    if (array_key_exists('lat', $_POST) && array_key_exists('lng', $_POST)) {
        if (!is_numeric($_POST['lat']) || !is_numeric($_POST['lng'])) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Koordinat tidak valid']);
            exit;
        }
        $lat = (float)$_POST['lat'];
        $lng = (float)$_POST['lng'];
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Koordinat di luar batas valid']);
            exit;
        }
        $fields[] = 'latitude = :lat';
        $fields[] = 'longitude = :lng';
        $params[':lat'] = $lat;
        $params[':lng'] = $lng;
    }

    if (array_key_exists('status', $_POST)) {
        $status = trim((string)$_POST['status']);
        if (!in_array($status, ['belum', 'tercapai'], true)) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Status tidak valid']);
            exit;
        }
        $fields[] = 'status = :status';
        $params[':status'] = $status;
    }

    if (empty($fields)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Tidak ada perubahan yang dikirim']);
        exit;
    }

    $sql = "UPDATE titik_rest SET " . implode(', ', $fields) . " WHERE id_rest = :id_rest";
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);

    echo json_encode([
        'status' => 'success',
        'message' => 'Titik rest diperbarui',
    ]);
} catch (PDOException $ex) {
    error_log('update-titik-rest.php error: ' . $ex->getMessage());
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Gagal memperbarui titik rest',
    ]);
}
