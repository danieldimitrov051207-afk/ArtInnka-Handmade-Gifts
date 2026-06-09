<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);

ob_start();

require_once '../includes/db_connect.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$response = [];

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Невалидна заявка. Разрешен е само POST метод.');
    }
    
    if (!isset($_SESSION['user_id']) || empty($_SESSION['cart'])) {
        throw new Exception('Количката е празна или сесията е изтекла. Презаредете страницата.');
    }

    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    
    if (empty($first_name)) {
        throw new Exception('Данните не бяха получени. Моля, попълнете формата отново.');
    }

    $user_id = $_SESSION['user_id'];
    $client_name = $first_name . ' ' . $last_name;
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');

    $delivery_method = trim($_POST['delivery_method'] ?? 'office');
    $courier_db = trim($_POST['courier'] ?? 'econt'); 
    
    $courier_email = ($courier_db === 'econt') ? 'Еконт' : (($courier_db === 'speedy') ? 'Спиди' : 'Непосочен');
    
    $payment_method = trim($_POST['payment_method'] ?? 'Наложен платеж');
    $customer_note = trim($_POST['customer_note'] ?? '');
    $city = trim($_POST['city'] ?? '');

    $office_address = '';
    $personal_address = '';
    $zip_code = '';

    if ($delivery_method === 'office') {
        $office_address = trim($_POST['office_address'] ?? '');
        $delivery_type_text = 'До офис на куриер';
        $full_address_text = "<strong>Град:</strong> {$city}<br><strong>Офис:</strong> {$office_address}";
    } else {
        $personal_address = trim($_POST['full_address'] ?? ''); 
        $zip_code = trim($_POST['zip_code'] ?? '');
        $delivery_type_text = 'До личен адрес';
        $full_address_text = "<strong>Град:</strong> {$city} (ПК: {$zip_code})<br><strong>Адрес:</strong> {$personal_address}";
    }

    $cart_items = $_SESSION['cart'];
    $total_price = 0;
    
    $email_items_html_admin = ''; 
    $email_items_html_client = ''; 

    $pdo->beginTransaction();

    foreach ($cart_items as $item) {
        $stmt = $pdo->prepare("SELECT id, name, price FROM products WHERE id = ?");
        $stmt->execute([$item['product_id']]);
        $prod = $stmt->fetch();
        if ($prod) {
            $item_total = $prod['price'] * $item['quantity'];
            $total_price += $item_total;
            
            $mat_html = '';
            if (!empty($item['materials'])) {
                foreach ($item['materials'] as $k => $v) {
                    $mat_html .= "<div style='font-size: 12px; color: #666; margin-top: 3px;'>&bull; {$k}: <strong>{$v}</strong></div>";
                }
            }
            
            $item_note = trim($item['customer_note'] ?? '');
            $note_html_admin = '';
            $note_html_client = '';
            
            if (!empty($item_note)) {
                $note_html_admin = "<div style='font-size: 13px; color: #d35400; margin-top: 6px; padding-left: 8px; border-left: 3px solid #d35400; background: #fff5eb; padding: 5px;'><strong>Бележка:</strong> " . htmlspecialchars($item_note) . "</div>";
                $note_html_client = "<div style='font-size: 13px; color: #d35400; margin-top: 6px;'><em>Вашето изискване: " . htmlspecialchars($item_note) . "</em></div>";
            }

            $email_items_html_admin .= "
                <tr>
                    <td style='padding: 15px 10px; border-bottom: 1px solid #eee; vertical-align: top;'>
                        <strong style='color: #2c3e50; font-size: 15px;'>{$prod['name']}</strong> 
                        <span style='background: #008b8b; color: white; padding: 2px 6px; border-radius: 4px; font-size: 12px; margin-left: 5px;'>x{$item['quantity']}</span>
                        {$mat_html}
                        {$note_html_admin}
                    </td>
                    <td style='padding: 15px 10px; border-bottom: 1px solid #eee; text-align: right; color: #008b8b; font-size: 16px; vertical-align: top;'>
                        <strong>" . number_format($item_total, 2) . " &euro;</strong>
                    </td>
                </tr>
            ";

            $email_items_html_client .= "
                <tr>
                    <td style='padding: 15px 0; border-bottom: 1px dashed #ddd; vertical-align: top;'>
                        <strong style='color: #1a2b3c; font-size: 15px;'>{$prod['name']}</strong> (x{$item['quantity']})
                        {$mat_html}
                        {$note_html_client}
                    </td>
                    <td style='padding: 15px 0; border-bottom: 1px dashed #ddd; text-align: right; color: #008b8b; font-size: 16px; vertical-align: top;'>
                        <strong>" . number_format($item_total, 2) . " &euro;</strong>
                    </td>
                </tr>
            ";
        }
    }

    $stmt = $pdo->prepare("
        INSERT INTO inquiries 
        (user_id, client_name, client_email, client_phone, delivery_method, courier, office_address, personal_address, city, zip_code, payment_method, customer_note, status, total_price) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)
    ");
    $stmt->execute([
        $user_id, $client_name, $email, $phone, $delivery_method, $courier_db, $office_address, $personal_address, $city, $zip_code, $payment_method, $customer_note, $total_price
    ]);
    
    $inquiry_id = $pdo->lastInsertId();

    $stmt_items = $pdo->prepare("
        INSERT INTO inquiry_items (inquiry_id, product_id, quantity, custom_notes, materials, price_at_moment) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    foreach ($cart_items as $item) {
        $stmt_price = $pdo->prepare("SELECT price FROM products WHERE id = ?");
        $stmt_price->execute([$item['product_id']]);
        $price = $stmt_price->fetchColumn();

        $mat_json = !empty($item['materials']) ? json_encode($item['materials'], JSON_UNESCAPED_UNICODE) : null;
        $note = trim($item['customer_note'] ?? '');

        $stmt_items->execute([
            $inquiry_id,
            $item['product_id'],
            $item['quantity'],
            $note,
            $mat_json,
            $price
        ]);
    }

    $stmt_clear = $pdo->prepare("DELETE FROM user_cart WHERE user_id = ?");
    $stmt_clear->execute([$user_id]);
    $_SESSION['cart'] = [];

    $pdo->commit();

    $response = ['status' => 'success'];

    // ==========================================
    // ИМЕЙЛИ С АНТИ-СПАМ ХЕДЪРИ
    // ==========================================
    try {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
        $base_dir = dirname($_SERVER['PHP_SELF'], 2);
        if ($base_dir === '\\' || $base_dir === '/') { $base_dir = ''; }
        $site_url = $protocol . $_SERVER['HTTP_HOST'] . $base_dir;
        $logo_url = $site_url . "/assets/img/logo1.jpg";

        $domain = str_replace('www.', '', $_SERVER['HTTP_HOST']);
        $system_email = "no-reply@" . $domain;

        // 1. ИМЕЙЛ ДО АДМИНА
        $admin_email = "artinnka@abv.bg"; 
        
        // ВРЪЩАМЕ СТАРОТО ЗАГЛАВИЕ, ЗА ДА РАБОТИ ФИЛТЪРЪТ В ABV!
        $subject_admin = "=?UTF-8?B?".base64_encode("[ArtInnka - Поръчки] Нова поръчка #$inquiry_id")."?=";
        
        $global_note_html = !empty($customer_note) ? "
            <div style='background: #fff3e0; border-left: 4px solid #e67e22; padding: 15px; margin-bottom: 20px; border-radius: 4px;'>
                <strong style='color: #d35400;'>Обща бележка към поръчката:</strong><br>
                <span style='color: #555; font-style: italic;'>{$customer_note}</span>
            </div>" : "";

        $message_admin = "
        <div style='font-family: Arial, sans-serif; max-width: 650px; margin: 0 auto; background: #ffffff; border: 1px solid #ddd; border-radius: 8px; overflow: hidden;'>
            <div style='background: #2c3e50; color: #fff; padding: 20px; text-align: center;'>
                <h2 style='margin: 0; font-size: 22px;'>НОВА ПОРЪЧКА #{$inquiry_id}</h2>
            </div>
            <div style='padding: 25px;'>
                
                {$global_note_html}
                
                <table width='100%' cellpadding='0' cellspacing='0' border='0' style='margin-bottom: 25px;'>
                    <tr>
                        <td width='50%' style='vertical-align: top; padding-right: 10px;'>
                            <h3 style='border-bottom: 2px solid #008b8b; padding-bottom: 5px; color: #1a2b3c; font-size: 16px; margin-top:0;'>Клиент</h3>
                            <p style='margin: 5px 0; font-size: 14px;'><strong>Име:</strong> {$client_name}</p>
                            <p style='margin: 5px 0; font-size: 14px;'><strong>Тел:</strong> <a href='tel:{$phone}' style='color: #008b8b; text-decoration: none;'>{$phone}</a></p>
                            <p style='margin: 5px 0; font-size: 14px;'><strong>Имейл:</strong> <a href='mailto:{$email}' style='color: #008b8b; text-decoration: none;'>{$email}</a></p>
                        </td>
                        <td width='50%' style='vertical-align: top; padding-left: 10px;'>
                            <h3 style='border-bottom: 2px solid #008b8b; padding-bottom: 5px; color: #1a2b3c; font-size: 16px; margin-top:0;'>Доставка и Плащане</h3>
                            <p style='margin: 5px 0; font-size: 14px;'><strong>Куриер:</strong> {$courier_email} ({$delivery_type_text})</p>
                            <p style='margin: 5px 0; font-size: 14px;'><strong>Плащане:</strong> {$payment_method}</p>
                            <p style='margin: 5px 0; font-size: 14px; line-height: 1.4; margin-top: 10px; background: #f9f9f9; padding: 8px; border: 1px solid #eee;'>
                                {$full_address_text}
                            </p>
                        </td>
                    </tr>
                </table>

                <h3 style='border-bottom: 2px solid #f0f0f0; padding-bottom: 8px; color: #1a2b3c;'>Поръчани продукти</h3>
                <table style='width: 100%; border-collapse: collapse;'>
                    {$email_items_html_admin}
                    <tr>
                        <td style='padding-top: 15px; text-align: right; font-size: 16px;'><strong>Междинна сума (без доставка):</strong></td>
                        <td style='padding-top: 15px; text-align: right; color: #008b8b; font-size: 20px;'><strong>" . number_format($total_price, 2) . " &euro;</strong></td>
                    </tr>
                </table>
                <div style='text-align: center; margin-top: 30px;'>
                    <a href='{$site_url}/admin/orders.php' style='background: #008b8b; color: #fff; text-decoration: none; padding: 12px 25px; border-radius: 5px; font-weight: bold; display: inline-block;'>Към Админ Панела</a>
                </div>
            </div>
        </div>
        ";
        
        $headers_admin  = "MIME-Version: 1.0\r\n";
        $headers_admin .= "Content-type: text/html; charset=utf-8\r\n";
        $headers_admin .= "From: ArtInnka <{$system_email}>\r\n";
        $headers_admin .= "Reply-To: {$email}\r\n"; 
        $headers_admin .= "X-Mailer: PHP/" . phpversion() . "\r\n";
        
        @mail($admin_email, $subject_admin, $message_admin, $headers_admin, "-f{$system_email}");


        // 2. ИМЕЙЛ ДО КЛИЕНТА
        $subject_client = "=?UTF-8?B?".base64_encode("Благодарим Ви за поръчката! (#$inquiry_id) | ArtInnka")."?=";
        
        $message_client = "
        <div style='background-color: #fbf9ff; padding: 30px 10px; font-family: Helvetica, Arial, sans-serif;'>
            <table width='100%' cellpadding='0' cellspacing='0' border='0' style='max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.05);'>
                <tr>
                    <td style='background: #f4fbfb; padding: 30px; text-align: center; border-bottom: 3px solid #008b8b;'>
                        <img src='{$logo_url}' alt='ArtInnka' style='height: 80px; margin-bottom: 15px;'>
                        <h1 style='color: #008b8b; margin: 0; font-size: 24px;'>Благодарим Ви, {$first_name}!</h1>
                        <p style='color: #555; font-size: 16px; margin-top: 10px; margin-bottom: 0;'>Вашата поръчка <strong>#{$inquiry_id}</strong> е приета успешно.</p>
                    </td>
                </tr>
                <tr>
                    <td style='padding: 30px 30px 0 30px;'>
                        <div style='background: #fffcf0; border: 1px solid #fbd3bb; border-left: 5px solid #e67e22; border-radius: 6px; padding: 15px; text-align: center;'>
                            <strong style='color: #d35400; font-size: 16px; display: block; margin-bottom: 5px;'>Внимание!</strong>
                            <span style='color: #555; font-size: 15px; line-height: 1.5;'>Моля, следете имейла си за обратна връзка с детайли, уточнения по изработката и насоки за плащане.</span>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td style='padding: 30px;'>
                        <table width='100%' cellpadding='0' cellspacing='0' border='0'>
                            <tr>
                                <td width='48%' style='vertical-align: top; background: #fafafa; padding: 15px; border-radius: 8px; border: 1px solid #eee;'>
                                    <h4 style='margin-top: 0; color: #1a2b3c; border-bottom: 1px solid #ddd; padding-bottom: 8px;'>Данни за доставка</h4>
                                    <p style='margin: 5px 0; font-size: 14px; color: #555;'><strong>Куриер:</strong> {$courier_email}</p>
                                    <p style='margin: 5px 0; font-size: 14px; color: #555;'><strong>Начин:</strong> {$delivery_type_text}</p>
                                    <p style='margin: 10px 0 0 0; font-size: 14px; color: #555; line-height: 1.4;'>{$full_address_text}</p>
                                </td>
                                <td width='4%'></td>
                                <td width='48%' style='vertical-align: top; background: #fafafa; padding: 15px; border-radius: 8px; border: 1px solid #eee;'>
                                    <h4 style='margin-top: 0; color: #1a2b3c; border-bottom: 1px solid #ddd; padding-bottom: 8px;'>Плащане и Контакт</h4>
                                    <p style='margin: 5px 0; font-size: 14px; color: #555;'><strong>Метод:</strong> {$payment_method}</p>
                                    <p style='margin: 5px 0; font-size: 14px; color: #555;'><strong>Телефон:</strong> {$phone}</p>
                                    <p style='margin: 5px 0; font-size: 14px; color: #555;'><strong>Имейл:</strong> {$email}</p>
                                </td>
                            </tr>
                        </table>

                        <h3 style='border-bottom: 2px solid #f0f0f0; padding-bottom: 8px; color: #1a2b3c; margin-top: 30px;'>Детайли на поръчката</h3>
                        <table style='width: 100%; border-collapse: collapse; margin-bottom: 10px;'>
                            {$email_items_html_client}
                            <tr>
                                <td style='padding-top: 15px; text-align: right; font-size: 15px; color: #666;'><strong>Междинна сума (без доставка):</strong></td>
                                <td style='padding-top: 15px; text-align: right; color: #008b8b; font-size: 22px;'><strong>" . number_format($total_price, 2) . " &euro;</strong></td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td style='background: #f4f4f4; padding: 20px; text-align: center;'>
                        <p style='margin: 0 0 10px 0; font-size: 14px; color: #777;'>С най-топли пожелания,<br><strong style='color: #444;'>Екипът на ArtInnka</strong></p>
                        <span style='color: #999; font-size: 12px;'>&copy; " . date('Y') . " ArtInnka. Всички права запазени.</span>
                    </td>
                </tr>
            </table>
        </div>
        ";
        
        $headers_client  = "MIME-Version: 1.0\r\n";
        $headers_client .= "Content-type: text/html; charset=utf-8\r\n";
        $headers_client .= "From: ArtInnka <{$system_email}>\r\n";
        $headers_client .= "X-Mailer: PHP/" . phpversion() . "\r\n";
        
        @mail($email, $subject_client, $message_client, $headers_client, "-f{$system_email}");
    } catch (\Throwable $e) {
        error_log("Грешка при изпращане на имейл: " . $e->getMessage());
    }

} catch (\Throwable $e) { 
    if (isset($pdo) && $pdo->inTransaction()) { $pdo->rollBack(); }
    $response = ['status' => 'error', 'message' => 'Грешка в базата: ' . $e->getMessage()];
}

$buffered_output = ob_get_clean();
if(!empty($buffered_output)) { error_log("Скрит изход: " . $buffered_output); }

header('Content-Type: application/json');
echo json_encode($response);
exit;