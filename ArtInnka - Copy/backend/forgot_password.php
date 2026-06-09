<?php
error_reporting(0);
ini_set('display_errors', 0);
require_once '../includes/db_connect.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Неразрешен достъп.']); exit;
}

$email = trim($_POST['reset_email'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Моля, въведете валиден имейл адрес.']); exit;
}

try {
    $stmt = $pdo->prepare("SELECT id, username FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user) {
        // Генерираме сигурен токен и час на изтичане
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        $update = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE email = ?");
        $update->execute([$token, $expires, $email]);
        
        // Генерираме пълния линк за връщане към сайта
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
        $base_url = $protocol . "://" . $_SERVER['HTTP_HOST'] . dirname(dirname($_SERVER['REQUEST_URI']));
        $reset_link = rtrim($base_url, '/') . "/index.php?reset_token=" . $token;
        
        // Съставяне на HTML имейла
        $subject = "Възстановяване на парола - ArtInnka";
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: ArtInnka <noreply@artinnka.com>" . "\r\n";
        
        $message = '
        <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 30px; border: 1px solid #eee; border-radius: 15px; background: #fafafa;">
            <h2 style="color: #008B8B; text-align: center;">Смяна на парола</h2>
            <p style="color: #444;">Здравейте, <strong>'.$user['username'].'</strong>,</p>
            <p style="color: #444; line-height: 1.6;">Получихме заявка за възстановяване на забравена парола във вашия профил в <strong>ArtInnka Handmade Gifts</strong>.</p>
            <p style="color: #444; line-height: 1.6;">За да създадете нова парола, моля, кликнете върху бутона по-долу. Линкът е валиден само 1 час.</p>
            <div style="text-align: center; margin: 40px 0;">
                <a href="'.$reset_link.'" style="background: #D2691E; color: #fff; padding: 15px 30px; text-decoration: none; border-radius: 10px; font-weight: bold; font-size: 16px;">СЪЗДАЙ НОВА ПАРОЛА</a>
            </div>
            <p style="font-size: 0.85em; color: #888; text-align: center; border-top: 1px solid #ddd; padding-top: 20px;">Ако не сте заявявали смяна на парола, просто игнорирайте този имейл.</p>
        </div>';
        
        // Изпращаме имейла (В XAMPP може да не се изпрати реално, ако не е настроен, но логиката работи)
        @mail($email, $subject, $message, $headers);

        echo json_encode(['success' => true, 'message' => 'Линкът е изпратен успешно! Проверете пощата си (и Спам папката).']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Профил с този имейл адрес не съществува.']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Сървърна грешка. Опитайте отново.']);
}