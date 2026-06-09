<?php
error_reporting(0);
ini_set('display_errors', 0);
require_once '../includes/db_connect.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['credential'])) {
    echo json_encode(['success' => false, 'message' => 'Невалидна заявка.']);
    exit;
}

$credential = $_POST['credential'];
$client_id = '261935892538-4cgba7in73jsna4l92ektjtmp826q1sc.apps.googleusercontent.com';

// 1. Използваме cURL вместо file_get_contents (заобикаля хостинг защити)
$url = 'https://oauth2.googleapis.com/tokeninfo?id_token=' . $credential;
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$response = curl_exec($ch);
curl_close($ch);

if (!$response) {
    echo json_encode(['success' => false, 'message' => 'Сървърът не успя да се свърже с Google.']);
    exit;
}

$payload = json_decode($response, true);

// 2. Проверяваме токена
if (!isset($payload['aud']) || $payload['aud'] !== $client_id) {
    echo json_encode(['success' => false, 'message' => 'Невалиден или изтекъл Google токен.']);
    exit;
}

$google_id = $payload['sub']; 
$email = $payload['email'];
$name = $payload['name'];

try {
    $stmt = $pdo->prepare("SELECT id, username, role FROM users WHERE email = ? OR google_id = ?");
    $stmt->execute([$email, $google_id]);
    $user = $stmt->fetch();

    if ($user) {
        $update = $pdo->prepare("UPDATE users SET google_id = ? WHERE id = ?");
        $update->execute([$google_id, $user['id']]);

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];

        // --- АВТОМАТИЧНО "ЗАПОМНИ МЕ" ЗА GOOGLE ВХОД ---
$token = bin2hex(random_bytes(32)); 
$pdo->prepare("UPDATE users SET remember_token = ? WHERE id = ?")->execute([$token, $user['id']]);
setcookie('remember_user', $token, time() + 315360000, "/", "", false, true);

        echo json_encode(['success' => true, 'message' => 'Успешен вход с Google!']);
    } else {
        $random_password = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT); 
        
        $insert = $pdo->prepare("INSERT INTO users (username, email, password, google_id, role) VALUES (?, ?, ?, ?, 'user')");
        $insert->execute([$name, $email, $random_password, $google_id]);

        $new_id = $pdo->lastInsertId();

        $_SESSION['user_id'] = $new_id;
        $_SESSION['username'] = $name;
        $_SESSION['role'] = 'user';

        echo json_encode(['success' => true, 'message' => 'Профилът е създаден успешно!']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Базата данни върна грешка.']);
}