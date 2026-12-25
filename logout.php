<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

if (!empty($_SESSION['user_id'])) {
    try {
        $conn->prepare("UPDATE anggota SET status = 'offline' WHERE id = ?")
            ->execute([(int)$_SESSION['user_id']]);
    } catch (PDOException $ex) {
        error_log('logout.php error: ' . $ex->getMessage());
    }
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}
session_destroy();

header('Location: login.php');
exit;
