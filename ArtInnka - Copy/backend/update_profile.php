<?php
// Спираме грешките да не чупят JSON отговора
error_reporting(0);
ini_set('display_errors', 0);

require_once '../includes/db_connect.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Неразрешен достъп.']);
    exit;
}

$action = $_POST['action'] ?? '';
$user_id = $_SESSION['user_id'];

try {
    if ($action === 'username') {
        $new_username = trim($_POST['new_username'] ?? '');
        
        if (empty($new_username)) {
            echo json_encode(['success' => false, 'message' => 'Името не може да бъде празно.']); exit;
        }

        // Проверка дали името вече е заето от ДРУГ потребител
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $stmt->execute([$new_username, $user_id]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Това потребителско име вече е заето.']); exit;
        }

        // Обновяване
        $update = $pdo->prepare("UPDATE users SET username = ? WHERE id = ?");
        $update->execute([$new_username, $user_id]);
        
        $_SESSION['username'] = $new_username; // Обновяваме сесията
        echo json_encode(['success' => true, 'message' => 'Името е запазено успешно! Презареждане...']);
        exit;
    }

    elseif ($action === 'email') {
        $new_email = trim($_POST['new_email'] ?? '');
        
        if (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Невалиден имейл адрес.']); exit;
        }

        // Проверка дали имейлът е зает
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$new_email, $user_id]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Този имейл вече е регистриран.']); exit;
        }

        $update = $pdo->prepare("UPDATE users SET email = ? WHERE id = ?");
        $update->execute([$new_email, $user_id]);
        
        echo json_encode(['success' => true, 'message' => 'Имейлът е запазен успешно!']);
        exit;
    }

        // Проверка: Поне 8 знака и поне 1 символ/цифра (работи и с кирилица)
        elseif ($action === 'password') {
        $new_password = $_POST['new_password'] ?? '';
        
        $hasNum = preg_match('/[0-9]/', $new_password);
        $hasSym = preg_match('/[!@#$%^&*()_\-+=\[\]{};\':"\\\\|,.<>\/?]/', $new_password);
        
        if (mb_strlen($new_password) < 8 || (!$hasNum && !$hasSym)) {
            echo json_encode(['success' => false, 'message' => 'Паролата трябва да е поне 8 знака и да съдържа поне 1 символ или цифра.']); 
            exit;
        }

        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        // ... останалият код надолу си е същият

        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

        $update = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $update->execute([$hashed_password, $user_id]);
        
        echo json_encode(['success' => true, 'message' => 'Паролата е променена! Излизане от профила...']);
        exit;
    }

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Възникна сървърна грешка.']);
    exit;
}