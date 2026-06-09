<?php
require_once '../includes/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_contact'])) {
    
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);

    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        header("Location: ../contacts.php?msg=empty");
        exit();
    }

    try {
        // 1. ЗАПИСВАНЕ В БАЗАТА ДАННИ
        $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $email, $subject, $message]);

        // Уникален номер
        $ref_number = strtoupper(substr(uniqid(), -6));

        // ==========================================
        // ⚠️ ОПРАВЕН ЛИНК: Добавено е https://
        // ==========================================
        $logo_url = "https://portopromo.eu/ArtInnka/assets/img/logo1.jpg"; 
        
        $server_email = "artinnka@portopromo.eu"; 
        $admin_email = "artinnka@abv.bg";

        // ==========================================
        // ИМЕЙЛ 1: ИЗВЕСТИЕ ДО ТЕБ (АДМИНА)
        // ==========================================
        $admin_subject_raw = "[ArtInnka - Заявки] Ново запитване #" . $ref_number;
        // ⚠️ КОДИРАНЕ ЗА АБВ: Това превръща кирилицата в четим формат за сървърите!
        $admin_subject = "=?UTF-8?B?" . base64_encode($admin_subject_raw) . "?=";
        
        $admin_body = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; border: 1px solid #ddd; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.05);'>
            <div style='background-color: #008B8B; color: #ffffff; padding: 25px 20px; text-align: center;'>
                <h2 style='margin: 0; font-size: 24px;'>Ново съобщение от клиент</h2>
            </div>
            
            <div style='padding: 30px; background-color: #ffffff; color: #333333;'>
                <p style='margin-top: 0;'><strong>Реф. Номер:</strong> <span style='color: #9370DB;'>#{$ref_number}</span></p>
                <p><strong>От:</strong> {$name} (<a href='mailto:{$email}' style='color: #D2691E;'>{$email}</a>)</p>
                <p><strong>Относно:</strong> {$subject}</p>
                
                <hr style='border: none; border-bottom: 1px solid #eee; margin: 25px 0;'>
                
                <p style='margin-bottom: 10px;'><strong>Съобщение:</strong></p>
                <div style='background-color: #f9f9f9; padding: 20px; border-left: 4px solid #D2691E; border-radius: 4px; font-size: 15px; white-space: pre-wrap; line-height: 1.6;'>".htmlspecialchars($message)."</div>
            </div>
        </div>
        ";

        $admin_headers = "MIME-Version: 1.0\r\n";
        $admin_headers .= "Content-type:text/html;charset=UTF-8\r\n";
        $admin_headers .= "From: ArtInnka Server <{$server_email}>\r\n";
        $admin_headers .= "Reply-To: {$email}\r\n";

        // Пращаме до теб
        @mail($admin_email, $admin_subject, $admin_body, $admin_headers);

        // ==========================================
        // ПАУЗА ЗА ХОСТИНГА
        // ==========================================
        sleep(2);

        // ==========================================
        // ИМЕЙЛ 2: КРАСИВ АВТОМАТИЧЕН ОТГОВОР ДО КЛИЕНТА
        // ==========================================
        $client_subject_raw = "Запитване #{$ref_number} е получено - ArtInnka";
        // ⚠️ КОДИРАНЕ И ЗА КЛИЕНТА
        $client_subject = "=?UTF-8?B?" . base64_encode($client_subject_raw) . "?=";
        
        $client_body = "
        <div style='font-family: Helvetica, Arial, sans-serif; max-width: 600px; margin: 0 auto; background-color: #ffffff; border: 1px solid #eaeaea; border-radius: 12px; overflow: hidden; box-shadow: 0 5px 20px rgba(0,0,0,0.05);'>
            
            <div style='text-align: center; padding: 35px 20px; border-bottom: 4px solid #008B8B; background-color: #fcfcfc;'>
                <img src='{$logo_url}' alt='ArtInnka Logo' style='height: 80px; display: inline-block; border-radius: 15%;'>
                <h1 style='color: #008B8B; margin: 15px 0 0 0; font-size: 26px; font-weight: normal;'>ArtInnka Handmade Gifts</h1>
            </div>

            <div style='padding: 40px 30px; color: #444444; line-height: 1.6;'>
                <h2 style='color: #333333; margin-top: 0; font-size: 20px;'>Здравейте, {$name}!</h2>
                <p>Благодарим Ви, че се свързахте с нас. Това е автоматично потвърждение, че получихме Вашето съобщение.</p>
                <p>Вашето запитване е регистрирано под номер <strong style='color: #9370DB;'>#{$ref_number}</strong>. Ние вече го разглеждаме и ще се свържем с Вас възможно най-скоро!</p>
                
                <p style='margin-top: 30px; margin-bottom: 0;'>С топли поздрави,</p>
                <p style='margin: 5px 0 0 0; font-weight: bold; color: #008B8B;'>ArtInnka Handmade Gifts</p>
            </div>
            
            <div style='background-color: #f5f5f5; padding: 20px 30px; text-align: center; font-size: 12px; color: #888888;'>
                Това е автоматично съобщение. Моля, не отговаряйте директно на този имейл.<br>
                Ако имате допълнителни въпроси, пишете ни на <a href='mailto:{$admin_email}' style='color: #D2691E;'>{$admin_email}</a>.<br>
                &copy; ".date('Y')." ArtInnka Handmade Gifts.
            </div>
        </div>
        ";

        $client_headers = "MIME-Version: 1.0\r\n";
        $client_headers .= "Content-type:text/html;charset=UTF-8\r\n";
        $client_headers .= "From: ArtInnka Handmade Gifts <{$server_email}>\r\n"; 
        $client_headers .= "Reply-To: {$admin_email}\r\n";

        // Пращаме до клиента
        @mail($email, $client_subject, $client_body, $client_headers);

        header("Location: ../contacts.php?msg=success");
        exit();

    } catch (PDOException $e) {
        error_log("Грешка при запис на съобщение: " . $e->getMessage());
        header("Location: ../contacts.php?msg=error");
        exit();
    }

} else {
    header("Location: ../contacts.php");
    exit();
}