<?php
session_start();
require_once '../includes/db_connect.php';

header('Content-Type: application/json');

if (empty($_SESSION['admin_logged_in'])) {
    echo json_encode(['success' => false, 'error' => 'Нямате права!']);
    exit;
}

$action = $_POST['action'] ?? '';
$order_id = $_POST['order_id'] ?? 0;

if (!$order_id) {
    echo json_encode(['success' => false, 'error' => 'Липсва ID на поръчката']);
    exit;
}

if ($action === 'update_status') {
    $status = $_POST['status'] ?? 'pending';
    $stmt = $pdo->prepare("UPDATE inquiries SET status = ? WHERE id = ?");
    if ($stmt->execute([$status, $order_id])) { 
        echo json_encode(['success' => true]); 
    } else { 
        echo json_encode(['success' => false, 'error' => $stmt->errorInfo()[2]]); 
    }
} 
elseif ($action === 'archive') {
    $stmt = $pdo->prepare("SELECT * FROM inquiries WHERE id = ?");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($order) {
        $stmt_items = $pdo->prepare("SELECT ii.*, p.name, p.image_main FROM inquiry_items ii LEFT JOIN products p ON ii.product_id = p.id WHERE ii.inquiry_id = ?");
        $stmt_items->execute([$order_id]);
        $order['items'] = $stmt_items->fetchAll(PDO::FETCH_ASSOC);
        
        $json_data = json_encode($order, JSON_UNESCAPED_UNICODE);

        $stmt_arch = $pdo->prepare("INSERT INTO deleted_inquiries_archive (original_inquiry_id, user_id, inquiry_data) VALUES (?, ?, ?)");
        $stmt_arch->execute([$order_id, $order['user_id'], $json_data]);

        $pdo->prepare("DELETE FROM inquiry_items WHERE inquiry_id = ?")->execute([$order_id]);
        $pdo->prepare("DELETE FROM inquiries WHERE id = ?")->execute([$order_id]);

        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Не е намерена.']);
    }
}
elseif ($action === 'restore') {
    $stmt = $pdo->prepare("SELECT * FROM deleted_inquiries_archive WHERE original_inquiry_id = ?");
    $stmt->execute([$order_id]);
    $archive = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($archive) {
        $data = json_decode($archive['inquiry_data'], true);
        
        $stmt_user = $pdo->prepare("SELECT id FROM users WHERE id = ?");
        $stmt_user->execute([$archive['user_id']]);
        if (!$stmt_user->fetch()) {
            echo json_encode(['success' => false, 'error' => 'Профилът на клиента е изтрит. Поръчката не може да бъде върната.']);
            exit;
        }

        $stmt_ins = $pdo->prepare("INSERT INTO inquiries (id, user_id, client_name, client_email, client_phone, delivery_method, courier, office_address, personal_address, city, zip_code, payment_method, customer_note, status, total_price, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        try {
            $stmt_ins->execute([
                $data['id'], $data['user_id'], $data['client_name'], $data['client_email'], $data['client_phone'],
                $data['delivery_method'], $data['courier'], $data['office_address'], $data['personal_address'],
                $data['city'], $data['zip_code'], $data['payment_method'], $data['customer_note'], 
                $data['status'], $data['total_price'], $data['created_at']
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Грешка при запис (Възможно е ID-то вече да е заето).']); exit;
        }

        if (!empty($data['items'])) {
            $stmt_item_ins = $pdo->prepare("INSERT INTO inquiry_items (inquiry_id, product_id, quantity, custom_notes, materials, price_at_moment) VALUES (?, ?, ?, ?, ?, ?)");
            foreach ($data['items'] as $item) {
                $stmt_item_ins->execute([$data['id'], $item['product_id'], $item['quantity'], $item['custom_notes'], $item['materials'], $item['price_at_moment']]);
            }
        }

        $pdo->prepare("DELETE FROM deleted_inquiries_archive WHERE original_inquiry_id = ?")->execute([$order_id]);

        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Не е намерена в архива.']);
    }
}
// НОВОТО ДЕЙСТВИЕ ЗА ИЗТРИВАНЕ ЗАВИНАГИ
elseif ($action === 'delete_permanent') {
    $stmt = $pdo->prepare("DELETE FROM deleted_inquiries_archive WHERE original_inquiry_id = ?");
    if ($stmt->execute([$order_id])) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Грешка при изтриване от базата данни.']);
    }
}
?>