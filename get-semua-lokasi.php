<?php
require_once __DIR__ . '/db.php';
header('Content-Type: application/json; charset=utf-8');

try {
    $schemaOutdated = false;
    try {
        $query = $conn->query("
            SELECT
                id,
                nama,
                role,
                no_urut,
                foto_profil,
                latitude,
                longitude,
                akurasi,
                kecepatan,
                heading,
                terakhir_online,
                TIMESTAMPDIFF(SECOND, terakhir_online, NOW()) AS detik_lalu
            FROM anggota
            ORDER BY (role = 'leader') DESC, no_urut ASC, id ASC
        ");
        $data = $query->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $inner) {
        if ($inner->getCode() !== '42S22') {
            throw $inner;
        }
        $schemaOutdated = true;
        try {
            // Fallback jika kolom role/akurasi sudah ada tapi foto_profil belum dimigrasi
            $query = $conn->query("
                SELECT
                    id,
                    nama,
                    role,
                    no_urut,
                    NULL AS foto_profil,
                    latitude,
                    longitude,
                    akurasi,
                    kecepatan,
                    heading,
                    terakhir_online,
                    TIMESTAMPDIFF(SECOND, terakhir_online, NOW()) AS detik_lalu
                FROM anggota
                ORDER BY (role = 'leader') DESC, no_urut ASC, id ASC
            ");
            $data = $query->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $legacy) {
            if ($legacy->getCode() !== '42S22') {
                throw $legacy;
            }
            $query = $conn->query("
                SELECT
                    id,
                    nama,
                    'member' AS role,
                    no_urut,
                    NULL AS foto_profil,
                    latitude,
                    longitude,
                    NULL AS akurasi,
                    NULL AS kecepatan,
                    NULL AS heading,
                    terakhir_online,
                    TIMESTAMPDIFF(SECOND, terakhir_online, NOW()) AS detik_lalu
                FROM anggota
                ORDER BY no_urut ASC, id ASC
            ");
            $data = $query->fetchAll(PDO::FETCH_ASSOC);
        }
    }

    // Tentukan leader eksplisit dari kolom role, fallback ke no_urut paling kecil
    $leaderId = null;
    foreach ($data as $row) {
        if (($row['role'] ?? '') === 'leader') {
            $leaderId = (int)$row['id'];
            break;
        }
    }
    if ($leaderId === null && !empty($data)) {
        $minUrut = null;
        foreach ($data as $row) {
            $urut = (int)$row['no_urut'];
            if ($minUrut === null || $urut < $minUrut) {
                $minUrut = $urut;
                $leaderId = (int)$row['id'];
            }
        }
    }

    $result = [];
    $liveCount = 0;
    $onlineCount = 0;
    $withLocationCount = 0;

    foreach ($data as $row) {
        $hasLokasi = $row['latitude'] !== null && $row['longitude'] !== null;
        $detikLalu = $row['detik_lalu'] !== null ? max(0, (int)$row['detik_lalu']) : null;

        if (!$hasLokasi || $detikLalu === null) {
            $signal = 'none';
            $isOnline = false;
        } elseif ($detikLalu <= 20) {
            $signal = 'live';
            $isOnline = true;
            $liveCount++;
            $onlineCount++;
        } elseif ($detikLalu <= 120) {
            $signal = 'stale';
            $isOnline = true;
            $onlineCount++;
        } else {
            $signal = 'offline';
            $isOnline = false;
        }

        if ($hasLokasi) {
            $withLocationCount++;
        }

        $isLeaderRow = ((int)$row['id'] === $leaderId);

        $avatarUrl = getFotoProfilUrl($row['foto_profil'] ?? null);

        $result[] = [
            'id' => (int)$row['id'],
            'nama' => $row['nama'],
            'role' => $isLeaderRow ? 'leader' : 'member',
            'no_urut' => (int)$row['no_urut'],
            'foto_profil' => ($avatarUrl !== 'logo.png') ? ($row['foto_profil'] ?? null) : null,
            'avatar_url' => $avatarUrl,
            'has_lokasi' => $hasLokasi,
            'latitude' => $hasLokasi ? (float)$row['latitude'] : null,
            'longitude' => $hasLokasi ? (float)$row['longitude'] : null,
            'akurasi' => $row['akurasi'] !== null ? (float)$row['akurasi'] : null,
            'kecepatan' => $row['kecepatan'] !== null ? (float)$row['kecepatan'] : null,
            'heading' => $row['heading'] !== null ? (float)$row['heading'] : null,
            'terakhir_online' => $row['terakhir_online'],
            'detik_lalu' => $detikLalu,
            'signal' => $signal,
            'online' => $isOnline,
            'is_leader' => $isLeaderRow,
        ];
    }

    echo json_encode([
        'status' => 'success',
        'schema_outdated' => $schemaOutdated,
        'leader_id' => $leaderId,
        'total' => count($result),
        'total_lokasi' => $withLocationCount,
        'total_online' => $onlineCount,
        'total_live' => $liveCount,
        'server_time' => date('Y-m-d H:i:s'),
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
