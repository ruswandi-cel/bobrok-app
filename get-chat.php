<?php
require_once __DIR__ . '/db.php';
header('Content-Type: application/json; charset=utf-8');

try {
    $query = "SELECT chat.id_chat, chat.id_anggota, chat.pesan, chat.created_at, anggota.nama
              FROM chat
              JOIN anggota ON chat.id_anggota = anggota.id
              ORDER BY chat.created_at DESC
              LIMIT 15";

    $stmt = $conn->query($query);
    $chats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(array_reverse($chats));
} catch (PDOException $ex) {
    error_log('get-chat.php error: ' . $ex->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Gagal memuat chat']);
}
