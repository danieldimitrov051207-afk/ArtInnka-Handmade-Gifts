<?php
require_once 'includes/db_connect.php';

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// 1. ИЗВЛИЧАМЕ ПРОДУКТА И SLUG-ОВЕТЕ ОТ КАТЕГОРИИТЕ
$stmt = $pdo->prepare("
    SELECT p.*, 
           c.name AS subcat_name, c.slug AS subcat_slug, c.parent_id, 
           cp.name AS parent_name, cp.slug AS parent_slug
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    LEFT JOIN categories cp ON c.parent_id = cp.id 
    WHERE p.id = ? AND p.is_active = 1
");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) { header("Location: catalog.php"); exit; }

// 2. СНИМКИТЕ
$main_image = !empty($product['image_main']) ? $product['image_main'] : 'default-placeholder.jpg';
$second_image = $product['image_secondary'] ?? null;
$third_image = $product['image_third'] ?? null; // Добавяме променливата за 3-та снимка

// 3. ОТЗИВИ (Свързваме ги с users)
$stmt_rev = $pdo->prepare("
    SELECT r.*, u.role AS author_role 
    FROM reviews r 
    LEFT JOIN users u ON r.user_id = u.id 
    WHERE r.product_id = ? AND r.is_approved = 1 
    ORDER BY r.created_at DESC
");
$stmt_rev->execute([$product_id]);
$reviews = $stmt_rev->fetchAll();
$avg_rating = count($reviews) > 0 ? round(array_sum(array_column($reviews, 'rating')) / count($reviews), 1) : 0;
// 4. ПОДОБНИ
$stmt_sim = $pdo->prepare("SELECT id, name, price, image_main FROM products WHERE category_id = ? AND id != ? LIMIT 4");
$stmt_sim->execute([$product['category_id'], $product_id]);
$similar_products = $stmt_sim->fetchAll();

// 5. МАТЕРИАЛИ (НОВАТА СИСТЕМА MANY-TO-MANY)
$stmt_mat = $pdo->prepare("
    SELECT mg.id AS group_id, mg.name AS group_name, mg.image_main, 
           mo.id AS option_id, mo.name AS option_name
    FROM material_groups mg
    JOIN category_materials cm ON mg.id = cm.group_id
    LEFT JOIN material_options mo ON mg.id = mo.group_id
    WHERE cm.category_id = ?
    ORDER BY mg.id, mo.id
");
$stmt_mat->execute([$product['category_id']]);
$raw_materials = $stmt_mat->fetchAll();

$materials_data = [];
foreach ($raw_materials as $row) {
    $gid = $row['group_id'];
    if (!isset($materials_data[$gid])) {
        $materials_data[$gid] = [
            'name' => $row['group_name'],
            'image' => $row['image_main'],
            'options' => []
        ];
    }
    if ($row['option_id']) {
        $materials_data[$gid]['options'][] = [
            'id' => $row['option_id'],
            'name' => $row['option_name']
        ];
    }
}
$has_materials = count($materials_data) > 0;

include 'includes/header.php';
?>

<div class="product-page">
    <div class="container max-w-1200"> 
        <div class="breadcrumbs-wrapper">
            <nav class="site-breadcrumbs">
                <a href="index.php"><i class="fas fa-home"></i> Начало</a>
                <i class="fas fa-chevron-right separator"></i>
                
                <a href="catalog.php">Каталог</a>
                <i class="fas fa-chevron-right separator"></i>
                
                <?php if($product['parent_name']): ?>
                    <a href="catalog.php?cats[]=<?= urlencode($product['parent_slug']) ?>"><?= htmlspecialchars($product['parent_name']) ?></a>
                    <i class="fas fa-chevron-right separator"></i>
                <?php endif; ?>
                
                <a href="catalog.php?cats[]=<?= urlencode($product['subcat_slug']) ?>"><?= htmlspecialchars($product['subcat_name']) ?></a>
                <i class="fas fa-chevron-right separator"></i>
                
                <span class="current"><?= htmlspecialchars($product['name']) ?></span>
            </nav>
        </div>

        <div class="product-main-layout">
            
           <div class="product-gallery-card">
                <div class="main-frame" id="zoomable-frame">
                    <img src="assets/img/products/<?= htmlspecialchars($main_image) ?>" id="current-main-img" alt="<?= htmlspecialchars($product['name']) ?>">
                    
                    <button type="button" id="openLightboxBtn" class="btn-expand-image" aria-label="Уголеми снимката">
                        <i class="fas fa-expand-arrows-alt"></i>
                    </button>
                </div>
                <div class="bottom-thumbs">
                    <img src="assets/img/products/<?= htmlspecialchars($main_image) ?>" class="side-img active" onclick="updateMainImage(this)">
                    
                    <?php if(!empty($second_image)): ?>
                        <img src="assets/img/products/<?= htmlspecialchars($second_image) ?>" class="side-img" onclick="updateMainImage(this)">
                    <?php endif; ?>

                    <!-- НОВО: Добавяме третата снимка, ако я има в базата -->
                    <?php if(!empty($third_image)): ?>
                        <img src="assets/img/products/<?= htmlspecialchars($third_image) ?>" class="side-img" onclick="updateMainImage(this)">
                    <?php endif; ?>
                </div>
            </div>

            <div class="product-details">
                <span class="product-category-label"><?= mb_strtoupper(htmlspecialchars($product['subcat_name']), 'UTF-8') ?></span>
                <h1 class="prod-title"><?= htmlspecialchars($product['name']) ?></h1>
                
                <div class="main-rating">
                    <div class="stars-outer"><div class="stars-inner" style="width: <?= ($avg_rating / 5) * 100 ?>%;"></div></div>
                    <a href="#reviews-section" class="rev-link">(<?= count($reviews) ?> отзива)</a>
                </div>

                <div class="price-display-card">
                    <span class="eur"><?= number_format($product['price'], 2) ?> €</span>
                    <?php if (date('Y-m-d') < '2026-08-08'): ?>
                        <span class="bgn"><?= number_format($product['price'] * 1.95583, 2) ?> лв.</span>
                    <?php endif; ?>
                </div>

                <?php if($has_materials): ?>
                    <button type="button" class="btn-materials-modal" id="openMaterialsModal">
                        <i class="fas fa-magic"></i> ИЗБЕРИ МАТЕРИАЛИ И ЦВЕТОВЕ ЗА ИЗРАБОТКА
                    </button>
                <?php endif; ?>

                <form id="addToCartForm" class="add-to-cart-form">
                    <input type="hidden" name="product_id" value="<?= $product_id ?>">
                    
                    <div id="selected-materials-container" class="selected-materials-container"></div>
                    <div id="hidden-materials-inputs"></div>

                    <div class="requirement-box">
                        <label for="customer_note">
                           Запитване за наличност / Изискване: 
                            <?php if($has_materials): ?>
                                <span style="font-weight:normal; color:#888; font-size:0.85rem;"></span>
                            <?php else: ?>
                                <span style="color:#e74c3c; font-weight:bold;">*</span>
                            <?php endif; ?>
                        </label>
                        <textarea name="customer_note" id="customer_note" placeholder="Напишете Вашите желания тук..."></textarea>
                    </div>

                    <div id="cart-validation-msg" style="display:none; color: #e74c3c; background: #fdf0ed; padding: 12px 15px; border-radius: 10px; margin-bottom: 15px; font-size: 0.95rem; font-weight: 600; border-left: 4px solid #e74c3c;"></div>

                    <div class="buy-row">
                        <div class="qty-selector">
                            <button type="button" class="btn-qty" id="qty-minus">-</button>
                            <input type="text" name="quantity" id="qty-input" value="1" readonly>
                            <button type="button" class="btn-qty" id="qty-plus">+</button>
                        </div>
                        <button type="submit" class="btn-add-cart">ДОБАВИ В ТОРБИЧКАТА</button>
                    </div>
                </form>

                <div class="product-accordion">
                    <div class="acc-item">
                        <button class="acc-btn" type="button">Описание на продукта <i class="fas fa-chevron-down"></i></button>
                        <div class="acc-content"><p><?= nl2br(htmlspecialchars($product['description'])) ?></p></div>
                    </div>
                    <div class="acc-item">
                        <button class="acc-btn" type="button">Информация за поръчка <i class="fas fa-chevron-down"></i></button>
                        <div class="acc-content">
                            <p><strong>Как да персонализирате:</strong><br>
                            1. Ако искате този модел отправете запитване, ние ще се свържем с вас да ви кажем дали е наличен.<br>
                            2. Можете да изберете детайли от бутона за материали.<br>
                            3. Можете да оставите и допълнителни изисквания.<br>
                            4. За да продължите, трябва да сте избрали материали или да сте оставили бележка.<br><br>
                            <em>Времето за изработка е между 1 и 5 работни дни.</em></p>
                        </div>
                    </div>
                    <div class="color-disclaimer">
    <div class="disclaimer-icon">
        <i class="fas fa-palette"></i>
    </div>
    <div class="disclaimer-text">
        <strong>Малка бележка за цветовете:</strong> 
        Стараем се снимките да предават максимално точно реалните нюанси. Въпреки това, заради различните настройки на екраните и магията на светлината, е възможно леко разминаване в цветовете на живо. Но ви обещаваме едно – в ръцете ви артикулите ще изглеждат още по-прекрасни! ✨
    </div>
</div>
                </div>
            </div>
        </div>

        <?php if(count($similar_products) > 0): ?>
        <section class="similar-section">
            <h2 class="section-title">Подобни творения</h2>
            <div class="similar-grid">
                <?php foreach($similar_products as $sim): ?>
                    <a href="product.php?id=<?= $sim['id'] ?>" class="sim-card">
                        <img src="assets/img/products/<?= htmlspecialchars($sim['image_main'] ?: 'default-placeholder.jpg') ?>" alt="<?= htmlspecialchars($sim['name']) ?>">
                        <div class="sim-card-body">
                            <h4><?= htmlspecialchars($sim['name']) ?></h4>
                            <div class="sim-price">
                                <span class="eur"><?= number_format($sim['price'], 2) ?> €</span>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <section id="reviews-section" class="reviews-section">
            <h2 class="section-title">Отзиви от клиенти</h2>
            
            <div class="reviews-container-card">
                <?php if(isset($_SESSION['user_id'])): ?>
                    <div class="review-form-box">
                        <form id="productReviewForm">
                            <input type="hidden" name="product_id" value="<?= $product_id ?>">
                            <div class="star-rating-input">
                                <input type="radio" name="rating" value="5" id="s5" required><label for="s5"><i class="fas fa-star"></i></label>
                                <input type="radio" name="rating" value="4" id="s4"><label for="s4"><i class="fas fa-star"></i></label>
                                <input type="radio" name="rating" value="3" id="s3"><label for="s3"><i class="fas fa-star"></i></label>
                                <input type="radio" name="rating" value="2" id="s2"><label for="s2"><i class="fas fa-star"></i></label>
                                <input type="radio" name="rating" value="1" id="s1"><label for="s1"><i class="fas fa-star"></i></label>
                            </div>
                            <textarea name="comment" placeholder="Споделете мнението си..." required></textarea>
                            <button type="submit" class="btn-submit-review">ИЗПРАТИ ОТЗИВ</button>
                        </form>
                    </div>
                <?php else: ?>
                    <p class="login-msg">Трябва да влезете във Вашия профил или да се регистрирате, за да оставите своя отзив.</p>
                <?php endif; ?>

                <div class="reviews-list">
                    <?php if(count($reviews) > 0): ?>
                        <div class="reviews-wrapper" id="reviewsWrapper">
                            <?php foreach($reviews as $index => $rev): ?>
                                <div class="review-item <?= $index > 0 ? 'hidden-review' : '' ?>">
                                    <div class="rev-header">
                                        <div class="rev-author">
                                            <i class="fas fa-user-circle"></i>
                                            <strong><?= htmlspecialchars($rev['user_name']) ?></strong>
                                            <?php if($rev['author_role'] === 'admin'): ?>
                                                <span class="admin-badge">Админ</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="stars-outer"><div class="stars-inner" style="width: <?= ($rev['rating']/5)*100 ?>%;"></div></div>
                                    </div>
                                    
                                    <p class="rev-text"><?= nl2br(htmlspecialchars($rev['comment'])) ?></p>
                                    
                                    <div class="rev-footer">
    <span class="rev-date"><?= date('d.m.Y', strtotime($rev['created_at'])) ?></span>
    <?php 
    $is_logged_in = isset($_SESSION['user_id']);
    $is_owner = $is_logged_in && ($_SESSION['user_id'] == $rev['user_id']);
    $is_admin = $is_logged_in && isset($_SESSION['role']) && ($_SESSION['role'] === 'admin');
    if ($is_owner || $is_admin): 
    ?>
        <div class="rev-actions">
            <button class="btn-edit-review" data-id="<?= $rev['id'] ?>" data-rating="<?= $rev['rating'] ?>" data-comment="<?= htmlspecialchars($rev['comment'], ENT_QUOTES) ?>">
                <i class="fas fa-edit"></i> <?= $is_admin && !$is_owner ? 'Редактирай (Админ)' : 'Редактирай' ?>
            </button>
            
            <button class="btn-delete-review" data-id="<?= $rev['id'] ?>">
                <i class="fas fa-trash-alt"></i> <?= $is_admin && !$is_owner ? 'Изтрий (Админ)' : 'Изтрий' ?>
            </button>
        </div>
    <?php endif; ?>
</div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if(count($reviews) > 1): ?>
                            <button type="button" class="btn-show-all-reviews" id="showAllReviewsBtn">Прочети всички отзиви (<?= count($reviews) ?>)</button>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="no-reviews">Все още няма отзиви за това творение. Бъдете първи!</p>
                    <?php endif; ?>
                </div>
            </div>
        </section>  
    </div>
</div>
<div id="deleteReviewModal" class="custom-modal-overlay">
    <div class="custom-modal-box">
        <div class="modal-icon warning"><i class="fas fa-exclamation-triangle"></i></div>
        <h3>Изтриване на отзив</h3>
        <p>Сигурни ли сте, че искате да изтриете отзива си?</p>
        <div class="modal-buttons">
            <button type="button" class="btn-cancel" id="cancelDeleteReview">Отказ</button>
            <button type="button" class="btn-confirm-delete" id="confirmDeleteReview">Да, изтрий го</button>
        </div>
    </div>
</div>
<div id="editReviewModal" class="custom-modal-overlay">
    <div class="custom-modal-box">
        <div class="modal-header-edit">
            <h3>Редактирай отзива</h3>
            <button type="button" class="close-modal-btn" id="closeEditModal">&times;</button>
        </div>
        <form id="editReviewForm">
            <input type="hidden" name="review_id" id="edit_review_id">
            
            <div class="star-rating-input" style="justify-content: center; margin-bottom: 20px;">
                <input type="radio" name="rating" value="5" id="es5"><label for="es5"><i class="fas fa-star"></i></label>
                <input type="radio" name="rating" value="4" id="es4"><label for="es4"><i class="fas fa-star"></i></label>
                <input type="radio" name="rating" value="3" id="es3"><label for="es3"><i class="fas fa-star"></i></label>
                <input type="radio" name="rating" value="2" id="es2"><label for="es2"><i class="fas fa-star"></i></label>
                <input type="radio" name="rating" value="1" id="es1"><label for="es1"><i class="fas fa-star"></i></label>
            </div>
            
            <textarea name="comment" id="edit_review_comment" placeholder="Вашият отзив..." required style="width: 100%; min-height: 100px; padding: 15px; border-radius: 12px; border: 2px solid #eee; margin-bottom: 20px; font-family: inherit;"></textarea>
            
            <button type="submit" class="btn-submit-review" style="width: 100%;">ЗАПАЗИ ПРОМЕНИТЕ</button>
        </form>
    </div>
</div>
<div id="imageLightbox" class="custom-modal-overlay" style="z-index: 999999;">
    <span class="lightbox-close" style="position:absolute; top:20px; right:40px; font-size:40px; color:#fff; cursor:pointer;">&times;</span>
    <img class="lightbox-content" id="lightboxImg" style="max-width:90%; max-height:90vh; border-radius:15px; box-shadow:0 0 30px rgba(0,0,0,0.8);">
</div>

<?php if($has_materials): ?>
<div class="materials-modal-overlay" id="materialsModal">
    <div class="materials-modal-box">
        <button type="button" class="close-modal-btn" id="closeMaterialsModal"><i class="fas fa-times"></i></button>
        <div class="modal-header">
            <h3>Избери детайли</h3>
            <p>Персонализирайте своето творението</p>
        </div>
        <div class="modal-body">
            <?php foreach($materials_data as $gid => $group): ?>
                <div class="material-group-section">
                    <h4 class="group-title"><?= htmlspecialchars($group['name']) ?></h4>
                    <div class="material-split-view">
                        <div class="material-image-col">
                            <img src="assets/img/materials/<?= htmlspecialchars($group['image'] ?: 'default-group.jpg') ?>" alt="<?= htmlspecialchars($group['name']) ?>">
                        </div>
                        <div class="material-options-col">
                            <?php foreach($group['options'] as $opt): ?>
                                <label class="custom-radio-label">
                                    <input type="radio" name="mat_group_<?= $gid ?>" id="mat_opt_<?= $opt['id'] ?>" value="<?= htmlspecialchars($opt['name']) ?>" data-group="<?= htmlspecialchars($group['name']) ?>">
                                    <span class="radio-text"><?= htmlspecialchars($opt['name']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-confirm-materials" id="confirmMaterialsBtn">ПОТВЪРДИ ИЗБОРА</button>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>