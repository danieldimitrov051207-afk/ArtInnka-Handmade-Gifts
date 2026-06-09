<?php
error_reporting(0);
ini_set('display_errors', 0);
require_once '../includes/db_connect.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Неразрешен достъп.']); exit;
}

$token = trim($_POST['token'] ?? '');
$new_pass = $_POST['new_password'] ?? '';

// Проверка: Поне 8 знака и поне 1 символ/цифра (работи и с кирилица)
        // СИГУРНОСТ НА ПАРОЛАТА
    $hasNum = preg_match('/[0-9]/', $new_pass);
    $hasSym = preg_match('/[!@#$%^&*()_\-+=\[\]{};\':"\\\\|,.<>\/?]/', $new_pass);
    
    if (mb_strlen($new_pass) < 8 || (!$hasNum && !$hasSym)) {
        echo json_encode(['success' => false, 'message' => 'Паролата трябва да е поне 8 знака и да съдържа поне 1 символ или цифра.']); 
        exit;
    }

try {
    // Търсим валиден токен, който не е изтекъл
    $stmt = $pdo->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_expires > NOW()");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    
    if ($user) {
        $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
        
        // Сменяме паролата и изтриваме токена
        $update = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?");
        $update->execute([$hashed, $user['id']]);
        
        echo json_encode(['success' => true, 'message' => 'Паролата е променена успешно! Може да влезете в профила си.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Линкът е невалиден или е изтекъл. Моля, заявете нов.']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Сървърна грешка.']);
}