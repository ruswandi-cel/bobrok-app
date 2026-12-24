<?php
require_once __DIR__ . '/db.php';
header('Content-Type: application/json; charset=utf-8');

try {
    $query = $conn->query("SELECT * FROM trip WHERE status = 'aktif' LIMIT 1");
    $trip = $query->fetch(PDO::FETCH_ASSOC);

    if (!$trip) {
        echo json_encode(['error' => 'Tidak ada trip aktif']);
        exit;
    }

    $id_trip = (int)$trip['id_trip'];

    $sqlTotal = $conn->prepare("SELECT SUM(nominal) AS total FROM belanja WHERE id_trip = ?");
    $sqlTotal->execute([$id_trip]);
    $totalBelanja = (int)($sqlTotal->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);

    $sqlHistory = $conn->prepare("SELECT keterangan, nominal, waktu FROM belanja WHERE id_trip = ? ORDER BY waktu DESC LIMIT 5");
    $sqlHistory->execute([$id_trip]);
    $riwayat = $sqlHistory->fetchAll(PDO::FETCH_ASSOC);

    $budgetAwal = (int)$trip['budget_awal'];
    $sisa = $budgetAwal - $totalBelanja;
    $persentase = ($budgetAwal > 0) ? ($totalBelanja / $budgetAwal) * 100 : 0;

    echo json_encode([
        'id_trip' => $id_trip,
        'nama_trip' => $trip['nama_trip'],
        'budget_awal' => $budgetAwal,
        'terpakai' => $totalBelanja,
        'sisa' => $sisa,
        'persen_terpakai' => round($persentase, 2),
        'riwayat' => $riwayat,
    ]);
} catch (PDOException $ex) {
    error_log('get-budget.php error: ' . $ex->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Gagal memuat data budget']);
}
