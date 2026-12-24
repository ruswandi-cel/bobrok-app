<?php
require_once __DIR__ . '/auth.php';
cekLogin();
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: checklist.php');
    exit;
}

if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
    header('Location: checklist.php');
    exit;
}

$id = (int)$_POST['id'];

$stmt = $conn->prepare("SELECT nama_barang FROM inventaris WHERE id_barang = ?");
$stmt->execute([$id]);
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    echo "<script>alert('Data tidak ditemukan!'); window.location='checklist.php';</script>";
    exit;
}

try {
    $stmt = $conn->prepare("DELETE FROM inventaris WHERE id_barang = ?");
    $stmt->execute([$id]);

    $msg = json_encode('Barang "' . (string)$item['nama_barang'] . '" berhasil dihapus!', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    echo "<script>alert($msg); window.location='checklist.php';</script>";
} catch (PDOException $ex) {
    error_log('hapus.php error: ' . $ex->getMessage());
    echo "<script>alert('Gagal menghapus data!'); window.location='checklist.php';</script>";
}
