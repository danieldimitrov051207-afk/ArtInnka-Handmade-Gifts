<?php
// УБИВАМЕ КЕША НА БРАУЗЪРА ЗАРАДИ BACK БУТОНА
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header('Cross-Origin-Opener-Policy: same-origin-allow-popups');

if (session_status() === PHP_SESSION_NONE) { session_start(); } 
$current_page = basename($_SERVER['PHP_SELF']); 

require_once 'includes/db_connect.php';

// --- СЛИВАНЕ И ИЗВЛИЧАНЕ НА КОЛИЧКАТА ---
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    
    // 1. Сливане на количката от гост към профила
    if (!isset($_SESSION['cart_synced_for_user']) || $_SESSION['cart_synced_for_user'] !== $user_id) {
        if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
            foreach ($_SESSION['cart'] as $key => $g_item) {
                // ЗАЩИТА: Прескачаме счупени записи от стари опити
                if (!is_array($g_item) || !isset($g_item['product_id'], $g_item['quantity'])) {
                    unset($_SESSION['cart'][$key]);
                    continue; 
                }
                
                $mat_json = !empty($g_item['materials']) ? json_encode($g_item['materials'], JSON_UNESCAPED_UNICODE) : null;
                
                $stmt_chk = $pdo->prepare("SELECT id, quantity FROM user_cart WHERE user_id = ? AND product_id = ? AND customer_note = ? AND IFNULL(materials, '') = IFNULL(?, '')");
                $stmt_chk->execute([$user_id, $g_item['product_id'], $g_item['customer_note'] ?? '', $mat_json]);
                $row = $stmt_chk->fetch();
                
                if ($row) {
                    $new_qty = max($row['quantity'], $g_item['quantity']); 
                    $pdo->prepare("UPDATE user_cart SET quantity = ? WHERE id = ?")->execute([$new_qty, $row['id']]);
                } else {
                    $pdo->prepare("INSERT INTO user_cart (user_id, product_id, quantity, customer_note, materials) VALUES (?, ?, ?, ?, ?)")->execute([$user_id, $g_item['product_id'], $g_item['quantity'], $g_item['customer_note'] ?? '', $mat_json]);
                }
            }
        }
        $_SESSION['cart_synced_for_user'] = $user_id; 
    }
    
    // 2. Изтегляне от базата
    $stmt_cart = $pdo->prepare("SELECT product_id, quantity, customer_note, materials FROM user_cart WHERE user_id = ?");
    $stmt_cart->execute([$user_id]);
    $db_cart_items = $stmt_cart->fetchAll();
    
    $_SESSION['cart'] = []; 
    foreach ($db_cart_items as $item) {
        $mat_array = !empty($item['materials']) ? json_decode($item['materials'], true) : [];
        $mat_json = !empty($mat_array) ? json_encode($mat_array, JSON_UNESCAPED_UNICODE) : '';
        $cart_key = md5($item['product_id'] . '_' . trim($item['customer_note'] ?? '') . '_' . $mat_json);
        
        $_SESSION['cart'][$cart_key] = [
            'product_id' => $item['product_id'],
            'quantity' => $item['quantity'],
            'customer_note' => $item['customer_note'],
            'materials' => $mat_array
        ];
    }
} else {
    unset($_SESSION['cart_synced_for_user']); 
}

// --- ПРЕСМЯТАНЕ НА КОЛИЧКАТА (С БРОНЯ СРЕЩУ PHP ГРЕШКИ) ---
$h_cart_count = 0; 
$h_cart_eur = 0;
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $key => $item) {
        // Ако в сесията има отровени данни, ги изтриваме автоматично!
        if (!is_array($item) || !isset($item['product_id'], $item['quantity'])) {
            unset($_SESSION['cart'][$key]); 
            continue;
        }
        
        $h_cart_count += $item['quantity'];
        $stmt_p = $pdo->prepare("SELECT price FROM products WHERE id = ?");
        $stmt_p->execute([$item['product_id']]);
        $price = $stmt_p->fetchColumn();
        if($price) { $h_cart_eur += ($price * $item['quantity']); }
    }
}
$h_cart_bgn = $h_cart_eur * 1.95583;
$show_bgn = (date('Y-m-d') < '2026-08-08');

$curr_email = '';
if (isset($_SESSION['user_id'])) {
    $stmt_u = $pdo->prepare("SELECT email FROM users WHERE id = ?");
    $stmt_u->execute([$_SESSION['user_id']]);
    $curr_email = $stmt_u->fetchColumn();
}

$show_reset_modal = false;
$reset_token = '';
if (isset($_GET['reset_token'])) {
    $show_reset_modal = true;
    $reset_token = htmlspecialchars($_GET['reset_token']);
}

// --- ПРОСЛЕДЯВАНЕ ЗА ИЗТЕКЛА СЕСИЯ ---
// Ако е излязъл нарочно или си е изтрил профила, махаме проследяването
if (isset($_GET['logged_out']) || isset($_GET['account_deleted']) || isset($_GET['self_deleted'])) {
    setcookie('was_logged_in', '', time() - 3600, '/');
} 
// Ако бисквитката стои, но сесията я няма = СЕСИЯТА Е ИЗТЕКЛА!
elseif (isset($_COOKIE['was_logged_in']) && !isset($_SESSION['user_id']) && !isset($_COOKIE['remember_user'])) {
    $show_expired_session_modal = true;
    setcookie('was_logged_in', '', time() - 3600, '/'); // Трием я, за да не спами модала при всеки рефреш
}

// Отбелязваме чрез бисквитка, че потребителят е активен
if (isset($_SESSION['user_id'])) {
    if (!isset($_COOKIE['was_logged_in'])) {
        setcookie('was_logged_in', '1', time() + (86400 * 30), '/');
    }
}
?>
<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ArtInnka - Ръчно изработени подаръци</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/main.css?v=<?= time(); ?>">
    <link rel="stylesheet" href="assets/css/components/header.css?v=<?= time(); ?>">
    <link rel="stylesheet" href="assets/css/components/footer.css?v=<?= time(); ?>">
    <link rel="stylesheet" href="assets/css/components/auth-modal.css?v=<?= time(); ?>">
    <link rel="stylesheet" href="assets/css/components/cookie-banner.css?v=<?= time(); ?>">
    <?php if ($current_page == 'index.php'): ?>
    <link rel="stylesheet" href="assets/css/pages/home.css?v=<?= time(); ?>">
    <?php elseif ($current_page == 'catalog.php'): ?>
    <link rel="stylesheet" href="assets/css/pages/catalog.css?v=<?= time(); ?>">
    <?php elseif ($current_page == 'product.php'): ?>
    <link rel="stylesheet" href="assets/css/pages/product.css?v=<?= time(); ?>">
    <?php elseif ($current_page == 'cart.php'): ?>
    <link rel="stylesheet" href="assets/css/pages/cart.css?v=<?= time(); ?>">
    <?php elseif ($current_page == 'events.php'): ?>
    <link rel="stylesheet" href="assets/css/pages/events.css?v=<?= time(); ?>">
    <?php elseif ($current_page == 'terms.php'): ?>
    <link rel="stylesheet" href="assets/css/pages/terms.css?v=<?= time(); ?>">
    <?php elseif ($current_page == 'policy.php'): ?>
    <link rel="stylesheet" href="assets/css/pages/policy.css?v=<?= time(); ?>">
    <?php elseif ($current_page == 'contacts.php'): ?>
    <link rel="stylesheet" href="assets/css/pages/contacts.css?v=<?= time(); ?>">
    <?php elseif ($current_page == 'checkout.php'): ?>
    <link rel="stylesheet" href="assets/css/pages/checkout.css?v=<?= time(); ?>">
    <?php elseif ($current_page == 'profile.php'): ?>
    <link rel="stylesheet" href="assets/css/pages/profile.css?v=<?= time(); ?>">
    <?php endif; ?>
    
    <script src="https://accounts.google.com/gsi/client" async defer></script>
    <script>
    window.addEventListener("pageshow", function (event) {
        if (event.persisted) { window.location.reload(); }
    });
    </script>

    <!-- ======================================================== -->
    <!-- ⚠️ ЖЕЛЯЗНА ЗАЩИТНА СТЕНА ЗА МОДАЛИТЕ ⚠️ -->
    <!-- Това гарантира, че нито един модал няма да блокира -->
    <!-- екрана ти, когато е скрит и няма клас "active"! -->
    <!-- ======================================================== -->
    <style>
        .auth-modal-overlay:not(.active),
        .delete-modal-overlay:not(.active) {
            opacity: 0 !important;
            visibility: hidden !important;
            pointer-events: none !important;
        }
    </style>
</head>
<body>

<header class="site-header">
    <div class="container header-container">
        <a href="index.php" class="logo">
            <img src="assets/img/logo1.jpg" alt="ArtInnka Logo">
        </a>

        <div class="menu-toggle" id="mobile-menu">
            <span class="bar"></span>
            <span class="bar"></span>
            <span class="bar"></span>
        </div>

        <nav class="nav-menu">
            <ul>
                <li><a href="index.php" class="<?= $current_page == 'index.php' ? 'active' : '' ?>">Начало</a></li>
                <li><a href="catalog.php" class="<?= $current_page == 'catalog.php' ? 'active' : '' ?>">Каталог</a></li>
                <li><a href="about.php" class="<?= $current_page == 'about.php' ? 'active' : '' ?>">За нас</a></li>
                <li><a href="events.php" class="<?= $current_page == 'events.php' ? 'active' : '' ?>">Събития</a></li>
                <li><a href="contacts.php" class="<?= $current_page == 'contacts.php' ? 'active' : '' ?>">Контакти</a></li>
            </ul>
        </nav>

        <div class="header-icons"> 
            <div style="position: relative; display: flex; align-items: center;">
                <a href="cart.php" class="cart-link" style="display: flex; align-items: center; text-decoration: none;"> 
                    <span class="cart-total-price" style="margin-right: 10px;"> 
                        <span id="header-cart-eur" style="font-weight: 700; color: var(--color-primary);"><?= number_format($h_cart_eur, 2) ?> €</span>
                        <?php if($show_bgn): ?>
                            / <span id="header-cart-bgn" style="font-size: 0.8rem; color: #888;"><?= number_format($h_cart_bgn, 2) ?> лв.</span> 
                        <?php endif; ?>
                    </span> 
                    <div class="cart-icon-wrapper"> 
                        <img src="assets/img/cart-icon.png" alt="Количка" class="shopping-bag-icon"> 
                        <span class="cart-count" id="header-cart-count"><?= $h_cart_count ?></span> 
                    </div> 
                </a> 
                <div id="quick-cart-alert" class="quick-cart-alert">
                    <div class="alert-header-success">
                        <div class="success-icon-wrapper">
                            <i class="fas fa-check"></i>
                        </div>
                        <span>Успешно добавено в торбичката!</span>
                    </div>
                    <div class="alert-content">
                        <div class="alert-img-wrapper">
                            <img id="alert-product-img" src="" alt="Продукт">
                            <span id="alert-qty-badge" class="alert-qty-badge" style="display: none;"></span>
                        </div>
                        <div class="alert-text">
                            <strong id="alert-product-name"></strong>
                            <span id="alert-product-price" class="alert-price"></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="profile-menu-container">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <div class="profile-btn logged-in" id="profileDropdownBtn">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="profile-dropdown" id="profileDropdown">
                        <div class="dropdown-header">
                            Здравейте,<br>
                            <strong><?= htmlspecialchars($_SESSION['username']); ?></strong>
                        </div>
                        <ul class="dropdown-list">
                            <li><a href="#" id="openProfileModal"><i class="fas fa-user-cog"></i> Моят профил</a></li>
                            <li><a href="profile.php"><i class="fas fa-box-open"></i> Моите поръчки</a></li>
                            <li class="logout-li"><a href="backend/logout.php"><i class="fas fa-sign-out-alt"></i> Изход</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="#" class="profile-btn" id="openAuthModal">
                        <i class="far fa-user"></i>
                    </a>
                <?php endif; ?>
            </div>
        </div> 
    </div> 
</header>

<?php if (!isset($_SESSION['user_id'])): ?>
<div class="auth-modal-overlay" id="authModal">
    <div class="auth-modal-box">
        <button class="close-auth-modal" data-close="authModal"><i class="fas fa-times"></i></button>
        
        <div class="auth-tabs">
            <button class="auth-tab active" data-target="loginForm">Вход</button>
            <button class="auth-tab" data-target="registerForm">Регистрация</button>
        </div>

        <div id="g_id_onload"
             data-client_id="261935892538-4cgba7in73jsna4l92ektjtmp826q1sc.apps.googleusercontent.com"
             data-context="signin"
             data-ux_mode="popup"
             data-callback="handleGoogleLogin" 
             data-auto_prompt="false">
        </div>

        <div id="authMessage" class="auth-message" style="display: none;"></div>

        <form id="loginForm" class="auth-form active" method="POST">
            <h3>Добре дошли!</h3>
            <p>Влезте във вашия профил.</p>
            
            <div class="google-btn-wrapper">
                <div class="g_id_signin" data-type="standard" data-shape="rectangular" data-theme="outline" data-text="signin_with" data-size="large" data-width="320" data-logo_alignment="center"></div>
            </div>
            <div class="auth-separator">или</div>
            
            <div class="input-group">
                <i class="far fa-user left-icon"></i>
                <input type="text" name="login_username" placeholder="Потребителско име" required>
            </div>
            <div class="input-group">
                <i class="fas fa-lock left-icon"></i>
                <input type="password" name="login_password" id="loginPass" placeholder="Парола" required>
                <i class="far fa-eye right-icon toggle-password" data-target="loginPass"></i>
            </div>
            
            <div class="auth-actions">
                <label><input type="checkbox" name="remember"> Запомни ме</label>
                <a href="#" class="forgot-pass-link" id="openForgotPassModal">Забравена парола?</a>
            </div>
            
            <button type="submit" class="btn btn-primary auth-submit">
                <span class="btn-text">ВЛЕЗ В ПРОФИЛА</span>
                <i class="fas fa-spinner fa-spin loader" style="display:none;"></i>
            </button>
        </form>

        <form id="registerForm" class="auth-form" method="POST">
            <h3>Създай профил</h3>
            <p>Стани част от семейството на <strong>ArtInnka</strong>.</p>

            <div class="google-btn-wrapper">
                <div class="g_id_signin" data-type="standard" data-shape="rectangular" data-theme="outline" data-text="signup_with" data-size="large" data-width="320" data-logo_alignment="center"></div>
            </div>
            <div class="auth-separator">или</div>

            <div class="input-group">
                <i class="far fa-user left-icon"></i>
                <input type="text" name="reg_username" placeholder="Потребителско име" required>
            </div>
            <div class="input-group">
                <i class="far fa-envelope left-icon"></i>
                <input type="email" name="reg_email" placeholder="Имейл адрес" required>
            </div>
            <div class="input-group">
                <i class="fas fa-lock left-icon"></i>
                <input type="password" name="reg_password" id="regPass" placeholder="Парола" required>
                <i class="far fa-eye right-icon toggle-password" data-target="regPass"></i>
            </div>
            <div class="input-group">
                <i class="fas fa-lock left-icon"></i>
                <input type="password" name="reg_password_confirm" id="regPassConf" placeholder="Потвърди паролата" required>
                <i class="far fa-eye right-icon toggle-password" data-target="regPassConf"></i>
            </div>
            
            <button type="submit" class="btn btn-primary auth-submit">
                <span class="btn-text">РЕГИСТРИРАЙ СЕ</span>
                <i class="fas fa-spinner fa-spin loader" style="display:none;"></i>
            </button>
            <p class="auth-terms-text">Със създаването на профил се съгласявате с нашите <a href="terms.php"><strong>Общи условия</strong></a> и <a href="policy.php"><strong>Политика за поверителност</strong></a>!</p>
        </form>
    </div>
</div>

<div class="auth-modal-overlay" id="forgotPassModal">
    <div class="auth-modal-box">
        <button class="close-auth-modal" data-close="forgotPassModal"><i class="fas fa-times"></i></button>
        
        <form id="forgotPassForm" class="auth-form active" style="margin-top: 10px;" method="POST">
            <div class="modal-icon" style="font-size: 3rem; color: var(--color-accent); margin-bottom: 15px;">
                <i class="fas fa-envelope-open-text"></i>
            </div>
            <h3 style="color: var(--color-accent);">Забравена парола</h3>
            <p>Въведете имейла си и ние ще ви изпратим линк за създаване на нова парола.</p>
            
            <div id="forgotMessage" class="auth-message" style="display: none;"></div>

            <div class="input-group">
                <i class="far fa-envelope left-icon"></i>
                <input type="email" name="reset_email" placeholder="Вашият имейл адрес" required>
            </div>
            
            <button type="submit" class="btn btn-primary auth-submit" style="background: var(--color-accent); box-shadow: 0 5px 15px rgba(210, 105, 30, 0.2);">
                <span class="btn-text">ИЗПРАТИ ЛИНК</span>
                <i class="fas fa-spinner fa-spin loader" style="display:none;"></i>
            </button>

            <a href="#" id="backToLogin" class="auth-terms-text" style="display: block; text-align: center; margin-top: 20px; font-size: 0.9rem !important;">
                <i class="fas fa-arrow-left"></i> Назад към Вход
            </a>
        </form>
    </div>
</div>

<?php if($show_reset_modal): ?>
<div class="auth-modal-overlay active" id="resetPassModal">
    <div class="auth-modal-box">
        <button class="close-auth-modal" onclick="window.location.href='index.php'"><i class="fas fa-times"></i></button>
        
        <form id="resetPassForm" class="auth-form active" style="margin-top: 10px;" method="POST">
            <input type="hidden" name="token" value="<?= $reset_token ?>">
            <div class="modal-icon" style="font-size: 3rem; color: var(--color-primary); margin-bottom: 15px;">
                <i class="fas fa-key"></i>
            </div>
            <h3 style="color: var(--color-primary);">Нова парола</h3>
            <p>Моля, въведете вашата нова парола по-долу.</p>
            
            <div id="resetMessage" class="auth-message" style="display: none;"></div>

            <div class="input-group">
                <i class="fas fa-lock left-icon"></i>
                <input type="password" name="new_password" id="rpPass1" placeholder="Нова парола" required>
                <i class="far fa-eye right-icon toggle-password" data-target="rpPass1"></i>
            </div>
            <div class="input-group">
                <i class="fas fa-lock left-icon"></i>
                <input type="password" name="confirm_password" id="rpPass2" placeholder="Потвърди паролата" required>
                <i class="far fa-eye right-icon toggle-password" data-target="rpPass2"></i>
            </div>
            
            <button type="submit" class="btn btn-primary auth-submit">
                <span class="btn-text">ЗАПАЗИ ПАРОЛАТА</span>
                <i class="fas fa-spinner fa-spin loader" style="display:none;"></i>
            </button>
        </form>
    </div>
</div>
<?php endif; ?>
<?php endif; ?>

<?php if (isset($_SESSION['user_id'])): ?>

<div class="auth-modal-overlay" id="profileModal">
    <div class="auth-modal-box profile-modal-box">
        <button class="close-auth-modal" data-close="profileModal" style="z-index: 100;"><i class="fas fa-times"></i></button>
        
        <div class="profile-layout">
            <div class="profile-sidebar">
                <div class="sidebar-header">
                    <div class="avatar-circle"><i class="fas fa-user"></i></div>
                    <h4><?= htmlspecialchars($_SESSION['username']); ?></h4>
                    <span class="role-badge">Клиент</span>
                </div>
                <ul class="profile-menu">
                    <li><button class="profile-tab active" data-target="prof-username"><i class="fas fa-user-edit"></i> Потребителско име</button></li>
                    <li><button class="profile-tab" data-target="prof-email"><i class="fas fa-envelope"></i> Имейл адрес</button></li>
                    <li><button class="profile-tab" data-target="prof-password"><i class="fas fa-key"></i> Смяна на парола</button></li>
                </ul>
                <div class="sidebar-footer">
                    <button id="triggerDeleteModalBtn" class="btn-danger-outline"><i class="fas fa-trash-alt"></i> Изтрий профил</button>
                </div>
            </div>

            <div class="profile-content">
                <div id="profileMessage" class="auth-message" style="display: none;"></div>

                <form id="prof-username" class="prof-form active" method="POST">
                    <input type="hidden" name="action" value="username">
                    <h3>Потребителско име</h3>
                    <p>Променете името, с което се показвате в сайта и в отзивите.</p>
                    <div class="input-group">
                        <i class="far fa-user left-icon"></i>
                        <input type="text" name="new_username" value="<?= htmlspecialchars($_SESSION['username']); ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary auth-submit">
                        <span class="btn-text">ЗАПАЗИ ПРОМЕНИТЕ</span>
                        <i class="fas fa-spinner fa-spin loader" style="display:none;"></i>
                    </button>
                </form>

                <form id="prof-email" class="prof-form" method="POST">
                    <input type="hidden" name="action" value="email">
                    <h3>Имейл адрес</h3>
                    <p>Актуализирайте имейла за връзка с вас и за възстановяване на парола.</p>
                    <div class="input-group">
                        <i class="far fa-envelope left-icon"></i>
                        <input type="email" name="new_email" value="<?= htmlspecialchars($curr_email); ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary auth-submit">
                        <span class="btn-text">ЗАПАЗИ ИМЕЙЛА</span>
                        <i class="fas fa-spinner fa-spin loader" style="display:none;"></i>
                    </button>
                </form>

                <form id="prof-password" class="prof-form" method="POST">
                    <input type="hidden" name="action" value="password">
                    <h3>Смяна на парола</h3>
                    <p>Въведете вашата нова сигурна парола по-долу.</p>
                    <div class="input-group">
                        <i class="fas fa-lock left-icon"></i>
                        <input type="password" name="new_password" id="npPass" placeholder="Нова парола" required>
                        <i class="far fa-eye right-icon toggle-password" data-target="npPass"></i>
                    </div>
                    <div class="input-group">
                        <i class="fas fa-lock left-icon"></i>
                        <input type="password" name="confirm_password" id="npPassConf" placeholder="Потвърди паролата" required>
                        <i class="far fa-eye right-icon toggle-password" data-target="npPassConf"></i>
                    </div>
                    <button type="button" id="triggerPassConfirmBtn" class="btn btn-primary auth-submit">
                        <span class="btn-text">СМЕНИ ПАРОЛАТА</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="delete-modal-overlay" id="confirmPassModal" style="z-index: 100000;">
    <div class="delete-modal-box">
        <button class="close-delete-modal" data-close="confirmPassModal"><i class="fas fa-times"></i></button>
        <div class="delete-modal-icon" style="color: var(--color-primary);">
            <i class="fas fa-shield-alt"></i>
        </div>
        <h3 style="margin-bottom: 10px; font-family: var(--font-heading); font-size: 1.6rem;">Смяна на парола</h3>
        <p style="color: #666; margin-bottom: 25px; line-height: 1.5; font-size: 0.95rem;">Сигурни ли сте, че искате да промените вашата парола?</p>
        <div class="delete-modal-actions">
            <button class="btn-cancel" data-close="confirmPassModal" type="button">Отказ</button>
            <button type="button" id="actualSubmitPassBtn" class="btn-confirm-delete" style="background: var(--color-primary); box-shadow: 0 5px 15px rgba(0,139,139,0.2);">Да, смени я</button>
        </div>
    </div>
</div>

<div class="delete-modal-overlay" id="deleteModal" style="z-index: 100000;">
    <div class="delete-modal-box">
        <button class="close-delete-modal" data-close="deleteModal"><i class="fas fa-times"></i></button>
        <div class="delete-modal-icon">
            <i class="fas fa-trash-alt"></i>
        </div>
        <h3>Изтриване на профил</h3>
        <p>Сигурни ли сте, че искате да изтриете своя профил? <br><strong>Това действие е необратимо</strong> и ще загубите достъп до историята на своите поръчки.</p>
        <div class="delete-modal-actions">
            <button class="btn-cancel" data-close="deleteModal" type="button">Отказ</button>
            <form action="backend/delete_account.php" method="POST" style="margin: 0; flex: 1;">
                <button type="submit" class="btn-confirm-delete" name="delete_account">Да, изтрий профила</button>
            </form>
        </div>
    </div>
</div>

<?php endif; ?>

<?php if(isset($_GET['account_deleted']) && $_GET['account_deleted'] == '1'): ?>
    <div id="deletedAccountModal" class="delete-modal-overlay active" style="z-index: 100005;">
        <div class="delete-modal-box">
            <div class="delete-modal-icon" style="color: var(--color-accent);">
                <i class="fas fa-user-slash"></i>
            </div>
            <h3>Профилът Ви беше премахнат!</h3>
            <p>Съжаляваме, но вашият профил беше изтрит от системата. Можете да си създадете нов.<br>Ако смятате, че това е грешка, свържете се с нас.</p>
            <div class="delete-modal-actions">
                <button class="btn-confirm-delete" style="background: var(--color-accent); box-shadow: 0 5px 15px rgba(210, 105, 30, 0.2);" onclick="document.getElementById('deletedAccountModal').classList.remove('active'); window.history.replaceState(null, null, window.location.pathname);">Разбрах</button>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if(isset($_GET['logged_out']) && $_GET['logged_out'] == '1'): ?>
    <div id="loggedOutModal" class="delete-modal-overlay active" style="z-index: 100005;">
        <div class="delete-modal-box">
            <div class="delete-modal-icon" style="color: var(--color-primary);">
                <i class="fas fa-sign-out-alt"></i>
            </div>
            <h3>Успешен изход!</h3>
            <p>Вие излязохте успешно от своя профил. <br>Ще се радваме да ви видим отново скоро!</p>
            <div class="delete-modal-actions">
                <button class="btn-confirm-delete" style="background: var(--color-primary); box-shadow: 0 5px 15px rgba(0,139,139,0.2);" onclick="document.getElementById('loggedOutModal').classList.remove('active'); window.history.replaceState(null, null, window.location.pathname);">До нови срещи</button>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if(isset($_GET['self_deleted']) && $_GET['self_deleted'] == '1'): ?>
    <div id="selfDeletedModal" class="delete-modal-overlay active" style="z-index: 100005;">
        <div class="delete-modal-box">
            <div class="delete-modal-icon" style="color: #e74c3c;">
                <i class="fas fa-user-times"></i>
            </div>
            <h3>Профилът е изтрит!</h3>
            <p>Вие успешно изтрихте своя профил и всички свързани с него данни от нашата система.<br>Ще се радваме да ви посрещнем отново в бъдеще!</p>
            <div class="delete-modal-actions">
                <button class="btn-confirm-delete" style="background: #e74c3c; box-shadow: 0 5px 15px rgba(231, 76, 60, 0.2);" onclick="document.getElementById('selfDeletedModal').classList.remove('active'); window.history.replaceState(null, null, window.location.pathname);">Затвори</button>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if(isset($show_expired_session_modal) && $show_expired_session_modal): ?>
    <div id="expiredSessionModal" class="delete-modal-overlay active" style="z-index: 100005;">
        <div class="delete-modal-box">
            <div class="delete-modal-icon" style="color: #f39c12;">
                <i class="fas fa-hourglass-end"></i>
            </div>
            <h3>Сесията ви изтече!</h3>
            <p>Заради вашата сигурност, вие бяхте автоматично отписани поради дълга неактивност.<br>Моля, влезте отново в профила си.</p>
            <div class="delete-modal-actions">
                <button class="btn-confirm-delete" style="background: #f39c12; box-shadow: 0 5px 15px rgba(243, 156, 18, 0.2);" onclick="document.getElementById('expiredSessionModal').classList.remove('active'); document.getElementById('authModal').classList.add('active');">Вход в профила</button>
            </div>
        </div>
    </div>
<?php endif; ?>

<main>