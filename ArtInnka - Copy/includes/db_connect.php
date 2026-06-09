<?php
// ==========================================
// 1. НАСТРОЙКИ ЗА СЕСИИТЕ
// ==========================================
$lifetime = 315360000; // 10 години
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', $lifetime); 
    session_set_cookie_params($lifetime); 
    session_start();
}

// ==========================================
// 2. ВРЪЗКА С БАЗАТА ДАННИ
// ==========================================
$host = 'localhost'; 
$db   = 'portopro_db'; 
$user = 'portopro_daniel'; 
$pass = 'Daniel_1111'; 
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, 
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,      
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    throw new \PDOException($e->getMessage(), (int)$e->getCode());
}

// ==========================================
// 3. АВТОМАТИЧЕН ЛОГИН (ИСТИНСКО ЗАПОМНИ МЕ)
// ==========================================
// Ако не си логнат в сесията, НО имаш бисквитката "remember_user"
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_user'])) {
    $token = $_COOKIE['remember_user'];
    
    // Търсим този токен в базата
    $stmt_token = $pdo->prepare("SELECT id, username, role FROM users WHERE remember_token = ?");
    $stmt_token->execute([$token]);
    $user_with_token = $stmt_token->fetch();

    if ($user_with_token) {
        // Ура! Намерихме те. Логваме те отново незабелязано.
        $_SESSION['user_id'] = $user_with_token['id'];
        $_SESSION['username'] = $user_with_token['username'];
        $_SESSION['role'] = $user_with_token['role'];
    } else {
        // Токенът е невалиден (може би си цъкнал "Изход" на друго устройство)
        setcookie('remember_user', '', time() - 3600, '/');
    }
}

// ==========================================
// 4. ОХРАНИТЕЛ: Проверка дали профилът съществува
// ==========================================
if (isset($_SESSION['user_id'])) {
    $checkUser = $pdo->prepare("SELECT id FROM users WHERE id = ?");
    $checkUser->execute([$_SESSION['user_id']]);
    
    if (!$checkUser->fetch()) {
        session_unset(); 
        session_destroy(); 
        setcookie('remember_user', '', time() - 3600, '/'); // Трием и токена
        header("Location: index.php?account_deleted=1");
        exit;
    }
}
?>