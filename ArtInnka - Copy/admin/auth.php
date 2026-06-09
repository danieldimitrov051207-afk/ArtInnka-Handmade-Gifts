<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ==========================================
// ПАРОЛАТА ЗА ДОСТЪП ДО АДМИН ПАНЕЛА
// ==========================================
$admin_password = 'artinnka09'; 

if (isset($_POST['admin_login'])) {
    if ($_POST['admin_pass'] === $admin_password) {
        $_SESSION['admin_logged_in'] = true;
        header("Location: " . $_SERVER['REQUEST_URI']);
        exit;
    } else {
        $login_error = "ОТКАЗАН ДОСТЪП";
    }
}

if (isset($_GET['logout'])) {
    unset($_SESSION['admin_logged_in']);
    header("Location: index.php");
    exit;
}

// АКО НЕ Е ЛОГНАТ, ПОКАЗВАМЕ ЛОГИН ЕКРАНА И СПИРАМЕ СКРИПТА
if (empty($_SESSION['admin_logged_in'])) {
    ?>
    <!DOCTYPE html>
    <html lang="bg">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Вход | ArtInnka Admin</title>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;800;900&family=Playfair+Display:wght@700;900&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="admin.css?v=<?= time() ?>">
    </head>
    <body class="login-body">
        <div class="login-box">
            <div class="admin-logo-login">
                <h2>ArtInnka <span>Admin</span></h2>
            </div>
            
            <div class="polite-message">
                <i class="fas fa-user-shield"></i>
                <p class="pm-main">Тази страница е защитена и е предназначена само за оторизирани лица.</p>
                <p class="pm-sub">Ако сте попаднали тук случайно, моля, върнете се обратно в магазина.</p>
            </div>
            
            <?php if(isset($login_error)): ?>
                <div class="error-msg"><i class="fas fa-exclamation-circle"></i> <?= $login_error ?></div>
            <?php endif; ?>
            
            <form method="POST" class="login-form">
                <input type="password" name="admin_pass" placeholder="Въведете парола" required autofocus>
                <button type="submit" name="admin_login">ОТКЛЮЧИ ПАНЕЛА</button>
            </form>

            <a href="../index.php" class="btn-back-site"><i class="fas fa-store"></i> Към сайта</a>
        </div>
    </body>
    </html>
    <?php
    exit; // Спира изпълнението на всичко останало!
}
?>