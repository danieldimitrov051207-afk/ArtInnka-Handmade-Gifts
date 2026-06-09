<?php
require_once '../includes/db_connect.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Ако потребителят е бил логнат, трием токена му от базата
if (isset($_SESSION['user_id'])) {
    $pdo->prepare("UPDATE users SET remember_token = NULL WHERE id = ?")->execute([$_SESSION['user_id']]);
}

// 2. Трием бисквитката за "Запомни ме"
setcookie('remember_user', '', time() - 3600, '/');

// 3. Изчистваме сесията
$_SESSION = array();
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
}
session_destroy();

header("Location: ../index.php?logged_out=1");
exit;