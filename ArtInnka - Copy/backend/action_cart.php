<?php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');
require_once '../includes/db_connect.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }

$action = isset($_POST['action']) ? $_POST['action'] : '';

try {
    if ($action === 'add') {
        $product_id = (int)$_POST['product_id'];
        $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
        $customer_note = trim($_POST['customer_note'] ?? '');
        
        $materials = (isset($_POST['materials']) && is_array($_POST['materials'])) ? $_POST['materials'] : [];
        $mat_json = !empty($materials) ? json_encode($materials, JSON_UNESCAPED_UNICODE) : '';
        
        $cart_key = md5($product_id . '_' . $customer_note . '_' . $mat_json);

        if (isset($_SESSION['cart'][$cart_key])) {
            $_SESSION['cart'][$cart_key]['quantity'] += $quantity;
        } else {
            $_SESSION['cart'][$cart_key] = [
                'product_id' => $product_id,
                'quantity' => $quantity,
                'customer_note' => $customer_note,
                'materials' => $materials
            ];
        }

        $stmt_prod = $pdo->prepare("SELECT name, image_main, price FROM products WHERE id = ?");
        $stmt_prod->execute([$product_id]);
        $prod = $stmt_prod->fetch();
    }

    if ($action === 'update') {
        $cart_key = $_POST['cart_key'] ?? '';
        $qty = (int)($_POST['quantity'] ?? 1);
        if ($qty > 0 && isset($_SESSION['cart'][$cart_key])) { $_SESSION['cart'][$cart_key]['quantity'] = $qty; }
    }

    if ($action === 'remove') {
        $cart_key = $_POST['cart_key'] ?? '';
        if (isset($_SESSION['cart'][$cart_key])) { unset($_SESSION['cart'][$cart_key]); }
    }

    // ==========================================
    // НОВО: 1. ВЗЕМИ МАТЕРИАЛИТЕ ЗА ПРОДУКТА
    // ==========================================
    if ($action === 'get_edit_details') {
        $cart_key = $_POST['cart_key'] ?? '';
        if (!isset($_SESSION['cart'][$cart_key])) {
            echo json_encode(['status' => 'error', 'message' => 'Артикулът не е намерен.']); exit;
        }
        $item = $_SESSION['cart'][$cart_key];
        
        // Взимаме категорията
        $stmt = $pdo->prepare("SELECT category_id FROM products WHERE id = ?");
        $stmt->execute([$item['product_id']]);
        $cat_id = $stmt->fetchColumn();

        // Взимаме материалите
        $stmt_mats = $pdo->prepare("
            SELECT mg.name AS group_name, mo.name AS option_name
            FROM category_materials cm
            JOIN material_groups mg ON cm.group_id = mg.id
            JOIN material_options mo ON mg.id = mo.group_id
            WHERE cm.category_id = ?
            ORDER BY mg.id, mo.id
        ");
        $stmt_mats->execute([$cat_id]);
        $raw_mats = $stmt_mats->fetchAll();

        $available_materials = [];
        foreach ($raw_mats as $row) {
            $gName = $row['group_name'];
            if (!isset($available_materials[$gName])) { $available_materials[$gName] = []; }
            $available_materials[$gName][] = ['option_name' => $row['option_name']];
        }

        echo json_encode([
            'status' => 'success',
            'note' => $item['customer_note'],
            'selected_materials' => $item['materials'] ?? [],
            'available_materials' => $available_materials
        ]);
        exit;
    }

    // ==========================================
    // НОВО: 2. ЗАПАЗИ ПРОМЕНИТЕ (Смяна на Ключ)
    // ==========================================
    if ($action === 'update_details') {
        $old_key = $_POST['cart_key'] ?? '';
        $new_note = trim($_POST['customer_note'] ?? '');
        $materials = (isset($_POST['materials']) && is_array($_POST['materials'])) ? $_POST['materials'] : [];

        if (isset($_SESSION['cart'][$old_key])) {
            $item = $_SESSION['cart'][$old_key];
            $mat_json = !empty($materials) ? json_encode($materials, JSON_UNESCAPED_UNICODE) : '';
            
            // Нов ключ спрямо новите избори
            $new_key = md5($item['product_id'] . '_' . $new_note . '_' . $mat_json);

            if ($new_key !== $old_key) {
                $item['customer_note'] = $new_note;
                $item['materials'] = $materials;
                
                // Сливаме, ако такъв продукт със същите избори вече е в количката
                if (isset($_SESSION['cart'][$new_key])) {
                    $_SESSION['cart'][$new_key]['quantity'] += $item['quantity'];
                } else {
                    $_SESSION['cart'][$new_key] = $item;
                }
                unset($_SESSION['cart'][$old_key]);
            } else {
                $_SESSION['cart'][$old_key]['customer_note'] = $new_note;
                $_SESSION['cart'][$old_key]['materials'] = $materials;
            }
        }
    }

    // ЖЕЛЯЗНА СИНХРОНИЗАЦИЯ С БАЗАТА ДАННИ (Добавен е update_details!)
    if (isset($_SESSION['user_id']) && in_array($action, ['add', 'update', 'remove', 'update_details'])) {
        $pdo->prepare("DELETE FROM user_cart WHERE user_id = ?")->execute([$_SESSION['user_id']]);
        if (!empty($_SESSION['cart'])) {
            $stmt_ins = $pdo->prepare("INSERT INTO user_cart (user_id, product_id, quantity, customer_note, materials) VALUES (?, ?, ?, ?, ?)");
            foreach ($_SESSION['cart'] as $c_item) {
                $m_json = (!empty($c_item['materials'])) ? json_encode($c_item['materials'], JSON_UNESCAPED_UNICODE) : null;
                $stmt_ins->execute([$_SESSION['user_id'], $c_item['product_id'], $c_item['quantity'], $c_item['customer_note'], $m_json]);
            }
        }
    }

    if (in_array($action, ['add', 'update', 'remove', 'update_details'])) {
        $new_count = 0; $new_eur = 0;
        if (!empty($_SESSION['cart'])) {
            foreach ($_SESSION['cart'] as $c_item) {
                $new_count += $c_item['quantity'];
                $st = $pdo->prepare("SELECT price FROM products WHERE id = ?");
                $st->execute([$c_item['product_id']]);
                $pr = $st->fetchColumn();
                if ($pr) { $new_eur += ($pr * $c_item['quantity']); }
            }
        }
        $response = [
            'status' => 'success',
            'new_count' => $new_count,
            'new_eur' => number_format($new_eur, 2),
            'new_bgn' => number_format($new_eur * 1.95583, 2),
            'is_empty' => empty($_SESSION['cart'])
        ];
        if ($action === 'add' && isset($prod) && $prod) {
            $response['alert_info'] = [
                'name' => $prod['name'],
                'image' => $prod['image_main'],
                'price' => number_format($prod['price'], 2),
                'quantity' => $quantity
            ];
        }
        echo json_encode($response);
        exit;
    }
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => 'PHP Грешка: ' . $e->getMessage()]);
    exit;
}