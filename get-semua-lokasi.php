<?php
require_once __DIR__ . '/db.php';
header('Content-Type: application/json; charset=utf-8');

try {
    $query = $conn->query("
        SELECT
            id,
            nama,
            no_urut,
            latitude,
            longitude,
            terakhir_online
        FROM anggota
        WHERE latitude IS NOT NULL AND longitude IS NOT NULL
        ORDER BY no_urut ASC
    ");

    $data = $query->fetchAll(PDO::FETCH_ASSOC);

    $result = [];
    $leader = null;
    $latestTime = 0;

    foreach ($data as $row) {
        $isOnline = false;
        $lastTime = !empty($row['terakhir_online']) ? strtotime($row['terakhir_online']) : false;

        if ($lastTime !== false) {
            if ((time() - $lastTime) <= 15) {
                $isOnline = true;
            }
            if ($lastTime > $latestTime) {
                $latestTime = $lastTime;
                $leader = $row['id'];
            }
        }

        $result[] = [
            'id' => (int)$row['id'],
            'nama' => $row['nama'],
            'no_urut' => (int)$row['no_urut'],
            'latitude' => (float)$row['latitude'],
            'longitude' => (float)$row['longitude'],
            'terakhir_online' => $row['terakhir_online'],
            'online' => $isOnline,
            'is_leader' => false,
        ];
    }

    if ($leader !== null) {
        foreach ($result as &$r) {
            if ($r['id'] === (int)$leader) {
                $r['is_leader'] = true;
            }
        }
        unset($r);
    }

    echo json_encode([
        'status' => 'success',
        'total' => count($result),
        'data' => $result,
    ]);
} catch (PDOException $ex) {
    error_log('get-semua-lokasi.php error: ' . $ex->getMessage());
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Gagal memuat data lokasi',
    ]);
}
