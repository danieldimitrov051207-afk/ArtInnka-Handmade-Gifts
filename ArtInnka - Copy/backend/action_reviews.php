<?php
// Позволяваме на PHP да покаже грешката, ако има такава, за да я видим!
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../includes/db_connect.php';

// Ако потребителят не е логнат
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Моля, влезте в профила си.']);
    exit;
}

$action = $_POST['action'] ?? '';

try {
    if ($action === 'add') {
        $product_id = (int)$_POST['product_id'];
        $rating = (int)($_POST['rating'] ?? 0);
        $comment = trim($_POST['comment'] ?? '');
        
        $user_id = $_SESSION['user_id'];
        // Взимаме потребителското име (провери дали при логин го запазваш като 'username' или 'user_name')
        $user_name = $_SESSION['username'] ?? 'Клиент';

        if ($rating < 1 || $rating > 5 || empty($comment)) {
            echo json_encode(['status' => 'error', 'message' => 'Изберете оценка и напишете коментар.']);
            exit;
        }

        // ЗАПИС В БАЗАТА (is_approved = 1)
        $stmt = $pdo->prepare("INSERT INTO reviews (product_id, user_id, user_name, rating, comment, is_approved) VALUES (?, ?, ?, ?, ?, 1)");
        $stmt->execute([$product_id, $user_id, $user_name, $rating, $comment]);
        
        echo json_encode(['status' => 'success']);
        exit;
    }

    if ($action === 'delete') {
        $review_id = (int)$_POST['review_id'];
        $user_id = $_SESSION['user_id'];
        $role = $_SESSION['role'] ?? 'user';

        if ($role === 'admin') {
            $stmt = $pdo->prepare("DELETE FROM reviews WHERE id = ?");
            $stmt->execute([$review_id]);
        } else {
            $stmt = $pdo->prepare("DELETE FROM reviews WHERE id = ? AND user_id = ?");
            $stmt->execute([$review_id, $user_id]);
        }
        
        if ($stmt->rowCount() > 0) {
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Нямате права за изтриване.']);
        }
        exit;
    }
// ---------------------------------------------------------
    // 3. РЕДАКТИРАНЕ НА ОТЗИВ
    // ---------------------------------------------------------
    if ($action === 'edit') {
        $review_id = (int)$_POST['review_id'];
        $rating = (int)($_POST['rating'] ?? 0);
        $comment = trim($_POST['comment'] ?? '');
        $user_id = $_SESSION['user_id'];
        $role = $_SESSION['role'] ?? 'user';

        if ($rating < 1 || $rating > 5 || empty($comment)) {
            echo json_encode(['status' => 'error', 'message' => 'Изберете оценка и напишете коментар.']);
            exit;
        }

        // Админът може да редактира всичко, потребителят - само своите
        if ($role === 'admin') {
            $stmt = $pdo->prepare("UPDATE reviews SET rating = ?, comment = ? WHERE id = ?");
            $stmt->execute([$rating, $comment, $review_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE reviews SET rating = ?, comment = ? WHERE id = ? AND user_id = ?");
            $stmt->execute([$rating, $comment, $review_id, $user_id]);
        }
        
        // Връщаме успех (дори и да не е променил текста, заявката е валидна)
        echo json_encode(['status' => 'success']);
        exit;
    }
} catch (Exception $e) {
    // Хващаме SQL грешката и я пращаме към JS
    echo json_encode(['status' => 'error', 'message' => 'SQL Грешка: ' . $e->getMessage()]);
    exit;
}