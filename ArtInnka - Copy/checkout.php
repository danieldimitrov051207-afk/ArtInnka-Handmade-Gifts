<?php
require_once 'includes/db_connect.php';

$_SESSION['redirect_after_login'] = 'checkout.php';

ob_start();
include 'includes/header.php';
$header_html = ob_get_clean(); 

$is_logged_in = isset($_SESSION['user_id']) ? 'true' : 'false';

if (empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit;
}

$cart_items = $_SESSION['cart'];
$total_eur = 0;
$checkout_items = [];

foreach ($cart_items as $key => $item) {
    $stmt = $pdo->prepare("
        SELECT p.id, p.name, p.price, p.image_main, c.name AS cat_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.id = ?
    ");
    $stmt->execute([$item['product_id']]);
    $product = $stmt->fetch();

    if ($product) {
        $item_total = $product['price'] * $item['quantity'];
        $total_eur += $item_total;
        $checkout_items[] = [
            'product' => $product,
            'quantity' => $item['quantity'],
            'total' => $item_total,
            'materials' => $item['materials'] ?? [],
            'customer_note' => $item['customer_note'] ?? ''
        ];
    }
}

$total_bgn = $total_eur * 1.95583;
$show_bgn = (date('Y-m-d') < '2026-08-08');

echo $header_html;
?>

<script>const IS_LOGGED_IN = <?= $is_logged_in ?>;</script>

<main class="checkout-page">
    <div class="container max-w-1200">
        
        <div class="breadcrumbs-wrapper">
            <nav class="site-breadcrumbs">
                <a href="index.php"><i class="fas fa-home"></i> Начало</a>
                <i class="fas fa-chevron-right separator"></i>
                <a href="cart.php">Торбичка</a>
                <i class="fas fa-chevron-right separator"></i>
                <span class="current">Поръчка</span>
            </nav>
        </div>
        
        <h1 class="page-title">Завършване на поръчката</h1>
        
        <form id="checkoutForm" class="checkout-layout" action="backend/action_checkout.php" method="POST" novalidate>
            
            <div class="checkout-form-container">
                
                <div class="checkout-section">
                    <h2 class="section-title"><span class="step-badge">1</span> Данни за контакт</h2>
                    <div id="alert-section-1" class="alert-msg" style="display:none; background: #fde8e8; color: #e74c3c; border: 1px solid #fad2d2; padding: 15px; border-radius: 8px; font-weight: bold; margin-bottom: 20px; text-align: center;"></div>
                    
                    <div class="form-grid">
                        <div class="input-group">
                            <input type="text" name="first_name" required placeholder="Име">
                        </div>
                        <div class="input-group">
                            <input type="text" name="last_name" required placeholder="Фамилия">
                        </div>
                        <div class="input-group">
                            <input type="tel" name="phone" required placeholder="Телефон">
                        </div>
                        <div class="input-group">
                            <input type="email" name="email" required placeholder="Имейл">
                        </div>
                    </div>
                </div>

                <div class="checkout-section">
                    <h2 class="section-title"><span class="step-badge">2</span> Начин на доставка</h2>
                    <div id="alert-section-2" class="alert-msg" style="display:none; background: #fde8e8; color: #e74c3c; border: 1px solid #fad2d2; padding: 15px; border-radius: 8px; font-weight: bold; margin-bottom: 20px; text-align: center;"></div>
                    
                    <label class="block-label">Къде да доставим? <span class="required">*</span></label>
                    <div class="radio-cards-grid">
                        <label class="custom-radio-card">
                            <input type="radio" name="delivery_method" value="office" required>
                            <span class="card-content">
                                <i class="fas fa-store"></i>
                                <strong>До офис на куриер</strong>
                            </span>
                        </label>
                        <label class="custom-radio-card">
                            <input type="radio" name="delivery_method" value="address" required>
                            <span class="card-content">
                                <i class="fas fa-truck"></i>
                                <strong>До личен адрес</strong>
                            </span>
                        </label>
                    </div>

                    <div id="alert-section-3" class="alert-msg" style="display:none; background: #fde8e8; color: #e74c3c; border: 1px solid #fad2d2; padding: 15px; border-radius: 8px; font-weight: bold; margin-bottom: 20px; text-align: center;"></div>

                    <div class="delivery-blocks">
                        <label class="block-label">Изберете куриер <span class="required">*</span></label>
                        <div class="radio-cards-grid">
                            <label class="custom-radio-card courier-card">
                                <input type="radio" name="courier" value="econt" required>
                                <span class="card-content">
                                    <img src="assets/img/layout/econt-logo.png" alt="Еконт" class="courier-logo">
                                </span>
                            </label>
                            <label class="custom-radio-card courier-card">
                                <input type="radio" name="courier" value="speedy" required>
                                <span class="card-content">
                                    <img src="assets/img/layout/speedy-logo.png" alt="Спиди" class="courier-logo">
                                </span>
                            </label>
                        </div>
                    </div>

                    <div id="dynamic-fields-container" class="form-grid delivery-fields" style="margin-top: 20px; display: none;">
                        <div id="alert-section-4" class="alert-msg" style="display:none; background: #fde8e8; color: #e74c3c; border: 1px solid #fad2d2; padding: 15px; border-radius: 8px; font-weight: bold; margin-bottom: 20px; text-align: center; grid-column: 1/-1;"></div>
                        <div class="input-group full-width">
                            <input type="text" name="city" placeholder="Град" required id="city_input">
                        </div>
                        
                        <div id="alert-section-5" class="alert-msg" style="display:none; background: #fde8e8; color: #e74c3c; border: 1px solid #fad2d2; padding: 15px; border-radius: 8px; font-weight: bold; margin-bottom: 20px; text-align: center; grid-column: 1/-1;"></div>
                        <div class="input-group full-width" id="office-wrap" style="display:none;">
                            <input type="text" name="office_address" placeholder="Име или адрес на офис" id="office_input">
                        </div>

                        <div id="alert-section-6" class="alert-msg" style="display:none; background: #fde8e8; color: #e74c3c; border: 1px solid #fad2d2; padding: 15px; border-radius: 8px; font-weight: bold; margin-bottom: 20px; text-align: center; grid-column: 1/-1;"></div>
                        <div class="input-group" id="zip-wrap" style="display:none;">
                            <input type="text" name="zip_code" placeholder="Пощенски код" id="zip_input">
                        </div>
                        
                        <div id="alert-section-7" class="alert-msg" style="display:none; background: #fde8e8; color: #e74c3c; border: 1px solid #fad2d2; padding: 15px; border-radius: 8px; font-weight: bold; margin-bottom: 20px; text-align: center; grid-column: 1/-1;"></div>
                        <div class="input-group full-width" id="address-wrap" style="display:none;">
                            <textarea name="full_address" rows="2" placeholder="Точен адрес - Улица, номер, блок, вход, етаж..." id="address_input"></textarea>
                        </div>
                        
                        <div class="input-group full-width" style="margin-top: 10px;">
                            <label>Допълнителна бележка към поръчката</label>
                            <textarea name="customer_note" rows="2" placeholder="Ако имате специфични изисквания за доставката..."></textarea>
                        </div>
                    </div>
                </div>

                <div class="checkout-section">
                    <h2 class="section-title"><span class="step-badge">3</span> Начин на плащане</h2>                    
                    <div id="alert-section-8" class="alert-msg" style="display:none; background: #fde8e8; color: #e74c3c; border: 1px solid #fad2d2; padding: 15px; border-radius: 8px; font-weight: bold; margin-bottom: 20px; text-align: center;"></div>

                    <div class="radio-cards-grid">
                        <label class="custom-radio-card">
                            <input type="radio" name="payment_method" value="Наложен платеж" required>
                            <span class="card-content">
                                <i class="fas fa-hand-holding-usd"></i>
                                <strong>Наложен платеж</strong>
                                <small>Плащане при доставка</small>
                            </span>
                        </label>
                        <label class="custom-radio-card">
                            <input type="radio" name="payment_method" value="Банков превод" required>
                            <span class="card-content">
                                <i class="fas fa-university"></i>
                                <strong>Банков превод</strong>
                                <small>Инструкции след завършване</small>
                            </span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="checkout-summary-wrapper">
                <div class="checkout-summary-card">
                    <h3>Вашата поръчка</h3>
                    
                    <div class="checkout-items-text-only">
                        <?php foreach($checkout_items as $ci): ?>
                            <div class="text-only-item">
                                <span class="toi-name"><?= htmlspecialchars($ci['product']['name']) ?> (x<?= $ci['quantity'] ?>)</span>
                                <span class="toi-price"><?= number_format($ci['total'], 2) ?> €</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <button type="button" id="openOrderDetailsBtn" class="btn-view-details">
                        <i class="fas fa-sliders-h"></i> Виж подробности
                    </button>
                    
                    <div class="summary-divider"></div>
                    
                    <div class="summary-details">
                        <div class="summary-row">
                            <span>Междинна сума:</span>
                            <span class="summary-val-eur"><?= number_format($total_eur, 2) ?> €</span>
                        </div>
                        
                        <div class="summary-row shipping-row">
                            <span>Доставка:</span>
                            <span id="summary-courier-name">Изберете</span>
                        </div>
                    </div>
                    
                    <div class="summary-divider" style="margin-bottom: 10px;"></div>
                    
                    <div class="summary-total">
                        <span class="total-label">Обща сума:</span>
                        <div class="total-values">
                            <span class="total-val-eur"><?= number_format($total_eur, 2) ?> €</span>
                            <?php if($show_bgn): ?>
                                <span class="total-val-bgn"><?= number_format($total_bgn, 2) ?> лв.</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="checkout-terms-container">
                        <div class="shipping-info-box">
                            <i class="fas fa-info-circle"></i>
                            <p>Таксата за доставка се изчислява допълнително от куриера при завършване на поръчката.</p>
                        </div>
                        <div class="terms-checkbox">
                            <label>
                                <input type="checkbox" name="agree_terms" required>
                                <span>Съгласявам се с <a href="terms.php"><b>Общите условия</b></a> и <a href="policy.php"><b>Политиката за поверителност</b></a>.</span>
                            </label>
                        </div>
                    </div>

                    <div id="checkout-message" style="display:none; padding: 15px; border-radius: 8px; margin-bottom: 20px; font-weight: bold; text-align: center; font-size: 0.95rem; background: #fde8e8; color: #e74c3c; border: 1px solid #fad2d2;"></div>

                    <button type="submit" class="btn-checkout-submit" id="submitOrderBtn">ИЗПРАТИ ПОРЪЧКАТА</button>
                    <div class="secure-payment-badge"><i class="fas fa-lock"></i> Вашите данни са защитени</div>
                </div>
            </div>
        </form>
    </div>
</main>

<div class="custom-modal-overlay" id="orderDetailsModal">
    <div class="custom-modal-box order-details-box">
        
        <div class="edit-modal-header">
            <h3><i class="fas fa-sliders-h"></i> Избрани детайли</h3>
            <button type="button" id="closeOrderDetailsBtn" class="close-modal-btn"><i class="fas fa-times"></i></button>
        </div>
        
        <div class="order-details-content">
            <?php foreach($checkout_items as $ci): ?>
                
                <div class="detail-product-card">
                    <div class="dpc-top-header">
                        <span class="dpc-cat-label"><?= mb_strtoupper(htmlspecialchars($ci['product']['cat_name'] ?? 'ПРОДУКТ'), 'UTF-8') ?></span>
                        <h3 class="dpc-main-title"><?= htmlspecialchars($ci['product']['name']) ?></h3>
                    </div>

                    <div class="dpc-layout">
                        <div class="dpc-img-col">
                            <div class="dpc-img-wrapper">
                                <img src="assets/img/products/<?= htmlspecialchars($ci['product']['image_main'] ?: 'default-placeholder.jpg') ?>" alt="">
                                <span class="mini-qty-modal"><?= $ci['quantity'] ?></span>
                            </div>
                            <div class="dpc-price-tag">
                                <span class="dpc-price-eur"><?= number_format($ci['total'], 2) ?> €</span>
                                <?php if($show_bgn): ?>
                                    <span class="dpc-price-bgn"><?= number_format($ci['total'] * 1.95583, 2) ?> лв.</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="dpc-info-col">
                            <?php if(!empty($ci['materials'])): ?>
                                <div class="dpc-materials-list">
                                    <?php foreach($ci['materials'] as $gName => $optName): ?>
                                        <div class="material-row-tag">
                                            <span class="mat-label"><?= htmlspecialchars($gName) ?>:</span>
                                            <span class="mat-value"><?= htmlspecialchars($optName) ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <?php if(!empty($ci['customer_note'])): ?>
                                <div class="dpc-note-box">
                                    <div class="dpc-note-header">
                                        <i class="far fa-comment-dots"></i> Вашето запитване / изискване:
                                    </div>
                                    <div class="note-text-wrapper"><?= nl2br(htmlspecialchars(trim($ci['customer_note']))) ?></div>
                                    <button type="button" class="btn-expand-note">Виж цялото съобщение</button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="custom-modal-overlay" id="guestWarningModal">
    <div class="custom-modal-box guest-modal-box">
        <button type="button" class="close-modal-btn guest-close-btn" id="closeGuestWarningBtn"><i class="fas fa-times"></i></button>
        <div class="modal-icon warning" style="color: var(--color-primary); font-size: 3.5rem; margin-bottom: 15px;">
            <i class="fas fa-user-lock"></i>
        </div>
        <h3 style="font-family: var(--font-heading); font-size: 1.6rem; color: #1a2b3c; margin-bottom: 10px;">Необходим е профил</h3>
        <p style="color: #666; font-size: 0.95rem; margin-bottom: 25px; line-height: 1.5;">За да завършите поръчката и да се съгласите с нашите условия, трябва да влезете в профила си. Отнема само секунда!</p>
        <div class="modal-buttons" style="display: flex; justify-content: center;">
            <button type="button" id="openLoginFromGuestBtn" class="btn-primary-modal">Към Вход / Регистрация</button>
        </div>
    </div>
</div>

<div class="custom-modal-overlay" id="successOrderModal" style="background: rgba(0,0,0,0.85); z-index: 999999;">
    <div class="custom-modal-box guest-modal-box" style="max-width: 480px; padding: 45px 30px; box-shadow: 0 0 50px rgba(46, 204, 113, 0.3);">
        <div class="modal-icon success" style="color: #2ecc71; font-size: 4.5rem; margin-bottom: 20px;">
            <i class="fas fa-check-circle"></i>
        </div>
        <h3 style="font-family: var(--font-heading); font-size: 2.2rem; color: #1a2b3c; margin-bottom: 15px;">Благодарим Ви!</h3>
        <p style="color: #666; font-size: 1.05rem; margin-bottom: 30px; line-height: 1.6;">
            Вашата поръчка беше приета успешно.<br>
            Изпратихме Ви имейл с детайлите и ще се свържем с Вас скоро за потвърждение!
        </p>
        <div class="modal-buttons" style="display: flex; flex-direction: column; gap: 12px;">
            <a href="profile.php" class="btn-primary-modal" style="width: 100%; box-sizing: border-box; text-decoration: none; text-align: center;">Към Вашите поръчки</a>
            <a href="index.php" style="width: 100%; box-sizing: border-box; background: #f0f0f0; color: #555; padding: 14px; border-radius: 8px; text-decoration: none; font-weight: bold; font-size: 1.05rem; transition: 0.2s; text-align: center;">Към Начална страница</a>
        </div>
    </div>
</div>

<script src="assets/js/checkout.js?v=<?= time(); ?>"></script>
<?php include 'includes/footer.php'; ?>