<?php
// Първо зареждаме връзката с базата
require_once '../includes/db_connect.php';

// След това стартираме сесията, само ако вече не е стартирана
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Проверяваме дали потребителят е логнат
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

// Ако заявката идва от бутона за изтриване
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_account'])) {
    $user_id = $_SESSION['user_id'];

    try {
        $pdo->beginTransaction();

        // 1. Взимаме данните на потребителя
        $stmtUserFetch = $pdo->prepare("SELECT id, username, email FROM users WHERE id = ?");
        $stmtUserFetch->execute([$user_id]);
        $user = $stmtUserFetch->fetch();
        
        if ($user) {
            $user_email = $user['email'];

            // --- АРХИВИРАНЕ НА ДАННИТЕ (НОВО) ---
            
            // Взимаме количката
            $stmtCartFetch = $pdo->prepare("SELECT * FROM user_cart WHERE user_id = ?");
            $stmtCartFetch->execute([$user_id]);
            $cart_data = json_encode($stmtCartFetch->fetchAll(PDO::FETCH_ASSOC), JSON_UNESCAPED_UNICODE);

            // Взимаме всички поръчки (запитвания) и техните артикули
            $stmtInquiriesFetch = $pdo->prepare("SELECT * FROM inquiries WHERE client_email = ?");
            $stmtInquiriesFetch->execute([$user_email]);
            $inquiries = $stmtInquiriesFetch->fetchAll(PDO::FETCH_ASSOC);
            
            // Прикачваме артикулите към всяка поръчка
            foreach ($inquiries as &$inq) {
                $stmtItemsFetch = $pdo->prepare("SELECT * FROM inquiry_items WHERE inquiry_id = ?");
                $stmtItemsFetch->execute([$inq['id']]);
                $inq['items'] = $stmtItemsFetch->fetchAll(PDO::FETCH_ASSOC);
            }
            $inquiries_data = json_encode($inquiries, JSON_UNESCAPED_UNICODE);

            // Записваме всичко в АРХИВНАТА ТАБЛИЦА
            $stmtArchive = $pdo->prepare("INSERT INTO deleted_accounts_archive (original_user_id, username, email, cart_data, inquiries_data) VALUES (?, ?, ?, ?, ?)");
            $stmtArchive->execute([$user['id'], $user['username'], $user['email'], $cart_data, $inquiries_data]);


            // --- ФАКТИЧЕСКО ИЗТРИВАНЕ ОТ САЙТА ---

            // Изтриваме артикулите (inquiry_items), свързани с тези поръчки
            $stmtItems = $pdo->prepare("
                DELETE ii FROM inquiry_items ii 
                JOIN inquiries i ON ii.inquiry_id = i.id 
                WHERE i.client_email = ?
            ");
            $stmtItems->execute([$user_email]);

            // Изтриваме самите поръчки (inquiries)
            $stmtInquiries = $pdo->prepare("DELETE FROM inquiries WHERE client_email = ?");
            $stmtInquiries->execute([$user_email]);
        }

        // Изтриваме количката
        $stmtCart = $pdo->prepare("DELETE FROM user_cart WHERE user_id = ?");
        $stmtCart->execute([$user_id]);

        // Накрая изтриваме самия потребител
        $stmtUserDelete = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmtUserDelete->execute([$user_id]);

        $pdo->commit();

        // Унищожаваме сесията (делогираме го)
        $_SESSION = array();
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
        }
        session_destroy();

        // Връщаме го на началната страница със сигнал за самоизтриване
        header("Location: ../index.php?self_deleted=1");
        exit();

    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Грешка при изтриване на профил: " . $e->getMessage());
        header("Location: ../index.php");
        exit();
    }
} else {
    header("Location: ../index.php");
    exit();
}