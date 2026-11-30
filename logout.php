<?php
require_once __DIR__ . '/config/app.php';

$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();

// Restart session for flash
session_start();
setFlash('info', 'Anda telah berhasil keluar dari akun.');
header('Location: ' . baseUrl('index.php'));
exit;

