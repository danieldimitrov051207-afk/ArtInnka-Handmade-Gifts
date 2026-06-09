<?php
require_once 'includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];

$stmt_orders = $pdo->prepare("SELECT * FROM inquiries WHERE user_id = ? ORDER BY created_at DESC");
$stmt_orders->execute([$user_id]);
$orders = $stmt_orders->fetchAll();

// ФИКСИРАНИТЕ СТАТУСИ (Вече търсят правилните думи от базата данни)
function getStatusDisplay($status) {
    switch (trim(strtolower($status))) {
        case 'completed': 
        case 'приключена':
            return ['label' => 'Приключена', 'color' => '#2ecc71', 'bg' => '#eafaf1', 'icon' => 'fa-check-circle'];
        case 'shipping': 
        case 'shipped': 
        case 'изпратена':
            return ['label' => 'Изпратена', 'color' => '#3498db', 'bg' => '#eaf4fc', 'icon' => 'fa-truck'];
        case 'cancelled': 
        case 'отказана':
            return ['label' => 'Отказана', 'color' => '#e74c3c', 'bg' => '#fdecea', 'icon' => 'fa-times-circle'];
        case 'in_discussion':
        case 'в дискусия':
            return ['label' => 'В дискусия', 'color' => '#9b59b6', 'bg' => '#f4ecf8', 'icon' => 'fa-comments'];
        default: // pending или нещо неразпознато
            return ['label' => 'Чакаща', 'color' => '#f39c12', 'bg' => '#fdf3e5', 'icon' => 'fa-clock'];
    }
}

$show_bgn = (date('Y-m-d') < '2026-08-08');

include 'includes/header.php';
?>

<link rel="stylesheet" href="assets/css/pages/profile.css?v=<?= time() ?>">

<main class="profile-page">
    <div class="container max-w-1200">
        
        <div class="breadcrumbs-wrapper">
            <nav class="site-breadcrumbs">
                <a href="index.php"><i class="fas fa-home"></i> Начало</a>
                <i class="fas fa-chevron-right separator"></i>
                <span class="current">Моите поръчки</span>
            </nav>
        </div>

        <h1 class="page-title text-center">Моите поръчки</h1>

        <?php if (empty($orders)): ?>
            <div class="empty-cart-state">
                <div class="empty-icon-wrapper">
                    <i class="fas fa-box-open"></i>
                </div>
                <h2>Все още нямате поръчки</h2>
                <p>Когато направите поръчка, тя ще се появи тук.</p>
                <a href="catalog.php" class="btn-empty-cart">КЪМ КАТАЛОГА</a>
            </div>
        <?php else: ?>
            <div class="orders-list-wrapper">
                <?php foreach ($orders as $order): 
                    $statusInfo = getStatusDisplay($order['status']);
                    $isCancelled = (trim(strtolower($order['status'])) === 'cancelled') ? 'cancelled-order' : '';
                ?>
                    <div class="order-row-card <?= $isCancelled ?>">
                        
                        <div class="or-col or-meta">
                            <span class="or-id">Поръчка #<?= $order['id'] ?></span>
                            <span class="or-date"><i class="far fa-calendar-alt"></i> <?= date('d.m.Y', strtotime($order['created_at'])) ?></span>
                        </div>

                        <div class="or-col or-status">
                            <div class="status-badge" style="color: <?= $statusInfo['color'] ?>; background-color: <?= $statusInfo['bg'] ?>;">
                                <i class="fas <?= $statusInfo['icon'] ?>"></i> <?= $statusInfo['label'] ?>
                            </div>
                        </div>

                        <div class="or-col or-courier">
                            <span class="or-label">Куриер:</span>
                            <span class="or-value">
                                <?= htmlspecialchars($order['courier'] === 'econt' ? 'Еконт' : ($order['courier'] === 'speedy' ? 'Спиди' : $order['courier'])) ?>
                            </span>
                        </div>

                        <div class="or-col or-total">
                            <span class="or-label">Сума:</span>
                            <div class="or-price-wrapper">
                                <span class="or-price"><?= number_format($order['total_price'], 2) ?> €</span>
                                <?php if($show_bgn): ?>
                                    <span class="or-price-bgn"><?= number_format($order['total_price'] * 1.95583, 2) ?> лв.</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="or-col or-action">
                            <button class="btn-outline-primary btn-view-order" data-order-id="<?= $order['id'] ?>"><i class="fas fa-search"></i> Детайли</button>
                        </div>
                        
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php foreach ($orders as $order): 
    $stmt_items = $pdo->prepare("
        SELECT ii.*, p.name, p.image_main, c.name AS cat_name 
        FROM inquiry_items ii 
        JOIN products p ON ii.product_id = p.id 
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE ii.inquiry_id = ?
    ");
    $stmt_items->execute([$order['id']]);
    $items = $stmt_items->fetchAll();
    $statusInfo = getStatusDisplay($order['status']);
?>
    <div class="custom-modal-overlay order-modal-overlay" id="orderModal_<?= $order['id'] ?>">
        <div class="custom-modal-box order-details-box">
            <div class="edit-modal-header">
                <h3><i class="fas fa-receipt"></i> Поръчка <span class="header-order-id">#<?= $order['id'] ?></span> - Детайли</h3>
                <button type="button" class="close-modal-btn close-order-modal"><i class="fas fa-times"></i></button>
            </div>
            
            <div class="order-details-content">
                <div class="modal-status-banner" style="background-color: <?= $statusInfo['bg'] ?>; color: <?= $statusInfo['color'] ?>;">
                    <i class="fas <?= $statusInfo['icon'] ?>"></i> Статус: <strong><?= $statusInfo['label'] ?></strong>
                </div>

                <div class="modal-delivery-card">
                    <h4 class="mdc-header"><i class="fas fa-map-marker-alt"></i> Информация за доставка</h4>
                    
                    <div class="delivery-info-compact">
                        <div class="di-item">
                            <span class="di-label">ПОЛУЧАТЕЛ</span>
                            <span class="di-val"><?= htmlspecialchars($order['client_name']) ?></span>
                        </div>
                        <div class="di-item">
                            <span class="di-label">ТЕЛЕФОН</span>
                            <span class="di-val"><?= htmlspecialchars($order['client_phone']) ?></span>
                        </div>
                        <div class="di-item">
                            <span class="di-label">НАЧИН НА ПЛАЩАНЕ</span>
                            <span class="di-val"><?= htmlspecialchars($order['payment_method']) ?></span>
                        </div>
                        <div class="di-item">
                            <span class="di-label">КУРИЕР</span>
                            <span class="di-val"><?= htmlspecialchars($order['courier'] === 'econt' ? 'Еконт' : ($order['courier'] === 'speedy' ? 'Спиди' : $order['courier'])) ?> (<?= $order['delivery_method'] === 'office' ? 'До офис' : 'До адрес' ?>)</span>
                        </div>
                        <div class="di-item">
                            <span class="di-label"><?= $order['delivery_method'] === 'office' ? 'АДРЕС ЗА ОФИС НА КУРИЕР' : 'АДРЕС' ?></span>
                            <span class="di-val text-right">
                                Град <?= htmlspecialchars($order['city']) ?><?= $order['zip_code'] && $order['delivery_method'] !== 'office' ? ", ПК: " . htmlspecialchars($order['zip_code']) : "" ?>,<br>
                                <?= $order['delivery_method'] === 'office' ? htmlspecialchars($order['office_address']) : htmlspecialchars($order['personal_address']) ?>
                            </span>
                        </div>
                    </div>

                    <?php if(!empty($order['customer_note'])): ?>
                        <div class="delivery-global-note">
                            <span class="note-label">Бележка:</span>
                            <p class="note-text-content"><?= nl2br(htmlspecialchars($order['customer_note'])) ?></p>
                        </div>
                    <?php endif; ?>
                </div>

                <h3 class="items-heading">Поръчани продукти</h3>
                
                <div class="modal-items-list">
                    <?php foreach ($items as $item): 
                        $materials = json_decode($item['materials'], true);
                        $item_total_bgn = $item['price_at_moment'] * 1.95583;
                    ?>
                        <div class="modal-product-card">
                            
                            <div class="cart-item-left">
                                <div class="cart-item-image">
                                    <img src="assets/img/products/<?= htmlspecialchars($item['image_main'] ?: 'default-placeholder.jpg') ?>" alt="">
                                    <span class="mini-qty-badge"><?= $item['quantity'] ?></span>
                                </div>
                                <div class="price-under-img">
                                    <span class="eur-price"><?= number_format($item['price_at_moment'], 2) ?> €</span>
                                    <?php if($show_bgn): ?>
                                        <span class="bgn-price"><?= number_format($item_total_bgn, 2) ?> лв.</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="cart-item-right">
                                <?php if (!empty($item['cat_name'])): ?>
                                    <span class="dpc-cat-label"><?= mb_strtoupper(htmlspecialchars($item['cat_name']), 'UTF-8') ?></span>
                                <?php endif; ?>
                                
                                <h3 class="cart-item-title"><?= htmlspecialchars($item['name']) ?></h3>
                                
                                <div class="cart-item-options-box modal-options-box">
                                    <?php if (!empty($materials)): ?>
                                        <div class="cart-tags-container">
                                            <?php foreach($materials as $gName => $optName): 
                                                $formattedGName = mb_strtoupper(mb_substr($gName, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($gName, 1, null, 'UTF-8');
                                            ?>
                                                <span class="cart-tag">&bull; <?= htmlspecialchars($formattedGName) ?>: <strong><?= htmlspecialchars($optName) ?></strong></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (!empty($item['custom_notes'])): ?>
                                        <div class="cart-customer-note">
                                            <div class="note-header"><i class="far fa-comment-dots"></i> Вашето запитване / изискване:</div>
                                            <p class="note-text text-clamp"><?= nl2br(htmlspecialchars($item['custom_notes'])) ?></p>
                                            <button type="button" class="btn-expand-note">Виж цялото съобщение</button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="modal-total-price">
                    <span>Обща сума (без доставка):</span>
                    <div class="mt-price-wrapper">
                        <strong><?= number_format($order['total_price'], 2) ?> €</strong>
                        <?php if($show_bgn): ?>
                            <span class="mt-bgn-price"><?= number_format($order['total_price'] * 1.95583, 2) ?> лв.</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<script src="assets/js/profile.js?v=<?= time() ?>"></script>
<?php include 'includes/footer.php'; ?>