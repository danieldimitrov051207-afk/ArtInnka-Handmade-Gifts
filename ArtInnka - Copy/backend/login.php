<?php
error_reporting(0);
header('Content-Type: application/json');

try {
    require_once '../includes/db_connect.php';

    if (!isset($pdo)) {
        throw new Exception("Променливата \$pdo не е намерена! Провери db_connect.php.");
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = trim($_POST['login_username'] ?? '');
        $password = $_POST['login_password'] ?? '';
        $remember = isset($_POST['remember']); // Проверяваме дали е отметнато

        if (empty($username) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Въведете име и парола.']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            // --- АВТОМАТИЧНО "ЗАПОМНИ МЕ" ЗА GOOGLE ВХОД ---
            $token = bin2hex(random_bytes(32)); 
            $pdo->prepare("UPDATE users SET remember_token = ? WHERE id = ?")->execute([$token, $user['id']]);
            setcookie('remember_user', $token, time() + 315360000, "/", "", false, true);
            // --- ЛОГИКА ЗА "ЗАПОМНИ МЕ" ---
            if ($remember) {
                // Създаваме уникален токен
                $token = bin2hex(random_bytes(32)); 
                // Записваме го в базата
                $pdo->prepare("UPDATE users SET remember_token = ? WHERE id = ?")->execute([$token, $user['id']]);
                // Записваме го в браузъра (за 10 години)
                setcookie('remember_user', $token, time() + 315360000, "/", "", false, true); // true = HttpOnly (по-сигурно)
            } else {
                // Ако НЕ е отметнато, за всеки случай трием стар токен (ако има)
                $pdo->prepare("UPDATE users SET remember_token = NULL WHERE id = ?")->execute([$user['id']]);
                setcookie('remember_user', '', time() - 3600, '/');
            }

            echo json_encode(['success' => true, 'message' => 'Успешен вход! Зареждане...']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Грешно потребителско име или парола.']);
        }
    }

    // Прехвърляне на количката
    if (!empty($_SESSION['cart']) && isset($_SESSION['user_id'])) {
        $stmt_ins = $pdo->prepare("INSERT INTO user_cart (user_id, product_id, quantity, customer_note, materials) VALUES (?, ?, ?, ?, ?)");
        foreach ($_SESSION['cart'] as $c_item) {
            $m_json = (!empty($c_item['materials']) && is_array($c_item['materials'])) ? json_encode($c_item['materials'], JSON_UNESCAPED_UNICODE) : null;
            $stmt_ins->execute([$_SESSION['user_id'], $c_item['product_id'], $c_item['quantity'], $c_item['customer_note'] ?? '', $m_json]);
        }
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'SQL Грешка: ' . $e->getMessage()]);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'Системна Грешка: ' . $e->getMessage()]);
}
?>