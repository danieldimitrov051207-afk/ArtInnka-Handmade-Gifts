<?php
error_reporting(0); // Спираме излишни текстове, за да пазим JSON-а чист
header('Content-Type: application/json');

try {
    // Вкарваме твоя файл за връзка
    require_once '../includes/db_connect.php';

    // Проверка дали $pdo съществува (според твоя код)
    if (!isset($pdo)) {
        throw new Exception("Променливата \$pdo не е намерена! Провери db_connect.php.");
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = trim($_POST['reg_username'] ?? '');
        $email = trim($_POST['reg_email'] ?? '');
        $password = $_POST['reg_password'] ?? '';

        // Защита от празни полета
        if (empty($username) || empty($email) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Всички полета са задължителни.']);
            exit;
        }

        // Проверка дали Името или Имейлът вече съществуват
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        
        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => false, 'message' => 'Потребителското име или имейлът вече са заети.']);
            exit;
        }

        // Криптиране на паролата (Задължително за сигурност!)
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $role = 'user'; // По подразбиране е клиент
// Проверка: Поне 8 знака и поне 1 символ/цифра (работи и с кирилица)
        // СИГУРНОСТ НА ПАРОЛАТА
    $hasNum = preg_match('/[0-9]/', $password);
    $hasSym = preg_match('/[!@#$%^&*()_\-+=\[\]{};\':"\\\\|,.<>\/?]/', $password);

    if (mb_strlen($password) < 8 || (!$hasNum && !$hasSym)) {
        echo json_encode(['success' => false, 'message' => 'Паролата трябва да е поне 8 знака и да съдържа поне 1 символ или цифра.']); 
        exit;
    }
        // Запис в базата данни
        $insert = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
        $insert->execute([$username, $email, $hashed_password, $role]);
        
        $new_id = $pdo->lastInsertId();

        // Автоматично логване след регистрация
        $_SESSION['user_id'] = $new_id;
        $_SESSION['username'] = $username;
        $_SESSION['role'] = $role;
        
        echo json_encode(['success' => true, 'message' => 'Успешна регистрация! Влизане в профила...']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Невалидна заявка.']);
    }
// --- ПРЕХВЪРЛЯНЕ НА КОЛИЧКАТА ОТ ГОСТ КЪМ ПРОФИЛ ---
        if (!empty($_SESSION['cart'])) {
            $stmt_ins = $pdo->prepare("INSERT INTO user_cart (user_id, product_id, quantity, customer_note, materials) VALUES (?, ?, ?, ?, ?)");
            foreach ($_SESSION['cart'] as $c_item) {
                // Избягваме дублиране, първо изтриваме ако има стара със същия продукт
                $m_json = (!empty($c_item['materials']) && is_array($c_item['materials'])) ? json_encode($c_item['materials'], JSON_UNESCAPED_UNICODE) : null;
                $stmt_ins->execute([$_SESSION['user_id'], $c_item['product_id'], $c_item['quantity'], $c_item['customer_note'], $m_json]);
            }
        }
// Хващаме специфични SQL грешки (напр. ако все още липсва колоната email)
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'SQL Грешка: ' . $e->getMessage()]);
// Хващаме всички останали грешки
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'Системна Грешка: ' . $e->getMessage()]);
}
?>