<?php
require_once 'includes/db_connect.php';

// --- СИНХРОНИЗАЦИЯ С БАЗАТА ДАННИ ---
if (isset($_SESSION['user_id'])) {
    $stmt_cart = $pdo->prepare("SELECT product_id, quantity, customer_note, materials FROM user_cart WHERE user_id = ?");
    $stmt_cart->execute([$_SESSION['user_id']]);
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
}

$cart_items = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? $_SESSION['cart'] : [];
$total_eur = 0;
$cart_display_data = [];

if (!empty($cart_items)) {
    foreach ($cart_items as $key => $item) {
        if (!is_array($item) || !isset($item['product_id'])) {
            unset($_SESSION['cart'][$key]); continue;
        }

        $stmt = $pdo->prepare("SELECT p.id, p.name, p.price, p.image_main, c.name AS cat_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
        $stmt->execute([$item['product_id']]);
        $product = $stmt->fetch();

        if ($product) {
            $item_total_eur = $product['price'] * $item['quantity'];
            $total_eur += $item_total_eur;

            $cart_display_data[$key] = [
                'product' => $product,
                'quantity' => $item['quantity'],
                'customer_note' => $item['customer_note'],
                'materials' => $item['materials'] ?? [],
                'item_total_eur' => $item_total_eur
            ];
        }
    }
}

$total_bgn = $total_eur * 1.95583;
$show_bgn = (date('Y-m-d') < '2026-08-08');

include 'includes/header.php';
?>

<main class="cart-page">
    <div class="container max-w-1200">
        
        <div class="breadcrumbs-wrapper">
            <nav class="site-breadcrumbs">
                <a href="index.php"><i class="fas fa-home"></i> Начало</a>
                <i class="fas fa-chevron-right separator"></i>
                <span class="current">Моята Торбичка</span>
            </nav>
        </div>  
        
        <h1 class="page-title">Моята Торбичка</h1>

        <?php if (empty($cart_display_data)): ?>
            <div class="empty-cart-state">
                <div class="empty-icon-wrapper">
                    <i class="fas fa-shopping-bag"></i>
                </div>
                <h2>Торбичката ви е празна</h2>
                <p>Добавете артикули от каталога, за да я напълните с магия.</p>
                <a href="catalog.php" class="btn btn-empty-cart">Към каталога</a>
            </div>

        <?php else: ?>
            <div class="cart-layout">
                
                <div class="cart-items-list">
                    <?php foreach ($cart_display_data as $key => $data): 
                        $item_total_bgn = $data['item_total_eur'] * 1.95583;
                    ?>
                    <div class="cart-item-card" data-key="<?= $key ?>">
                        
                        <button class="btn-remove-item" data-key="<?= $key ?>" title="Премахни от торбичката">
                            <i class="fas fa-trash-alt"></i>
                        </button>

                        <div class="cart-item-left">
                            <div class="cart-item-image">
                                <a href="product.php?id=<?= $data['product']['id'] ?>">
                                    <img src="assets/img/products/<?= htmlspecialchars($data['product']['image_main'] ?: 'default-placeholder.jpg') ?>" alt="<?= htmlspecialchars($data['product']['name']) ?>">
                                </a>
                            </div>
                            <div class="cart-item-price-under-img">
                                <span class="eur-price" id="item-total-eur-<?= $key ?>"><?= number_format($data['item_total_eur'], 2) ?> €</span>
                                <?php if($show_bgn): ?>
                                    <span class="bgn-price" id="item-total-bgn-<?= $key ?>"><?= number_format($item_total_bgn, 2) ?> лв.</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="cart-item-right">
                            <div class="item-title-wrapper">
                                <span class="cart-item-category"><?= mb_strtoupper(htmlspecialchars($data['product']['cat_name']), 'UTF-8') ?></span>
                                <h3 class="cart-item-title">
                                    <a href="product.php?id=<?= $data['product']['id'] ?>"><?= htmlspecialchars($data['product']['name']) ?></a>
                                </h3>
                            </div>
                            
                            <div class="cart-item-options-box">
                                <?php if (!empty($data['materials'])): ?>
                                    <div class="cart-tags-container">
                                        <?php foreach($data['materials'] as $gName => $optName): ?>
                                            <span class="cart-tag"><?= htmlspecialchars($gName) ?>: <strong><?= htmlspecialchars($optName) ?></strong></span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($data['customer_note'])): ?>
                                    <div class="cart-customer-note">
                                        <div class="note-header"><i class="far fa-comment-dots"></i> Вашето запитване / изискване:</div>
                                        <p class="note-text"><?= htmlspecialchars($data['customer_note']) ?></p>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="options-bottom-row">
                                    <button class="btn-edit-cart-item" data-key="<?= $key ?>">
                                        <i class="fas fa-pencil-alt"></i> Редактирай детайлите
                                    </button>

                                    <div class="cart-qty-wrapper">
                                        <button type="button" class="btn-qty-minus" data-key="<?= $key ?>">-</i></button>
                                        <input type="text" class="input-qty" value="<?= $data['quantity'] ?>" readonly>
                                        <button type="button" class="btn-qty-plus" data-key="<?= $key ?>">+</i></button>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="cart-summary-wrapper">
                    <div class="cart-summary-card">
                        <h3>Общо за поръчката</h3>
                        
                        <div class="summary-total">
                            <div class="total-label">Обща<br>сума:</div>
                            <div class="total-values">
                                <span class="total-val-eur" id="cart-total-eur-main"><?= number_format($total_eur, 2) ?> €</span>
                                <span class="total-val-bgn" id="cart-total-bgn-main"><?= number_format($total_bgn, 2) ?> лв.</span>
                            </div>
                        </div>
                        
                        <div class="shipping-info-box">
                            <i class="fas fa-info-circle"></i>
                            <p>Доставката се изчислява допълнително от куриера при завършване на поръчката.</p>
                        </div>
                        
                        <a href="checkout.php" class="btn btn-primary btn-checkout">
                            ПРОДЪЛЖИ КЪМ ПОРЪЧКА
                        </a>
                    </div>
                </div>
                
            </div>
        <?php endif; ?>
    </div>
</main>

<div class="custom-modal-overlay" id="removeCartItemModal">
    <div class="custom-modal-box">
        <div class="modal-icon warning"><i class="fas fa-trash-alt"></i></div>
        <h3>Премахване на продукт</h3>
        <p>Сигурни ли сте, че искате да премахнете този артикул от торбичката?<br><strong>Всички избрани детайли ще бъдат изгубени.</strong></p>
        <div class="modal-buttons">
            <button class="btn-cancel" id="cancelRemoveItemBtn">Отказ</button>
            <button class="btn-confirm-delete" id="confirmRemoveItemBtn">Да, премахни</button>
        </div>
    </div>
</div>

<div class="custom-modal-overlay" id="editDetailsModal">
    <div class="custom-modal-box edit-modal-box">
        <div class="edit-modal-header">
            <h3>Редактиране на детайли</h3>
            <button id="closeEditModalBtn" class="close-modal-btn"><i class="fas fa-times"></i></button>
        </div>
        
        <div id="editModalLoader" class="edit-modal-loader">
            <i class="fas fa-spinner fa-spin"></i>
            <p>Зареждане на опции...</p>
        </div>
        
                <div id="editModalContent" style="display: none;">
            <div id="editMaterialsContainer"></div>
            
            <hr class="edit-modal-divider" id="editModalDivider">
            
            <div class="edit-note-section">
                <label>Вашето запитване / изискване:</label>
                <textarea id="editNoteTextarea" class="custom-textarea" rows="3"></textarea>
            </div>
        </div>

        <div class="edit-modal-footer">
            <button class="btn-cancel" id="cancelEditDetailsBtn">Отказ</button>
            <button class="btn-save-edit" id="saveEditDetailsBtn">Запази промените</button>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>