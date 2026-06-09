<?php
require_once 'includes/db_connect.php';
include 'includes/header.php';

define('EUR_RATE', 1.95583);

// --- 1. МАКСИМАЛНА ЦЕНА (ВЕЧЕ В ЕВРО) ---
$stmt_max = $pdo->query("SELECT MAX(price) FROM products WHERE is_active = 1");
$absolute_max_eur = $stmt_max->fetchColumn();
$absolute_max_eur = $absolute_max_eur ? ceil($absolute_max_eur) : 100; 
$absolute_max_eur = max(1, $absolute_max_eur); 

// --- 2. ПАРАМЕТРИ ОТ URL ---
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 24; 
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$selected_cats = isset($_GET['cats']) ? $_GET['cats'] : [];

$min_price_eur = isset($_GET['min_price']) && is_numeric($_GET['min_price']) ? (int)$_GET['min_price'] : 0;
$max_price_eur = isset($_GET['max_price']) && is_numeric($_GET['max_price']) ? (int)$_GET['max_price'] : $absolute_max_eur;

if ($min_price_eur < 0) $min_price_eur = 0;
if ($max_price_eur > $absolute_max_eur) $max_price_eur = $absolute_max_eur;
if ($min_price_eur > $max_price_eur) $min_price_eur = $max_price_eur;

// --- 3. ИЗВЛИЧАНЕ НА КАТЕГОРИИ ---
$cat_sql = "
    SELECT c.*, 
    (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.is_active = 1) as product_count
    FROM categories c 
    WHERE c.id != 1 
    ORDER BY c.parent_id, c.id
";
$all_categories = $pdo->query($cat_sql)->fetchAll();

$category_tree = [];
$cat_names = []; 
foreach ($all_categories as $cat) {
    $cat_names[$cat['slug']] = $cat['name'];
    if ($cat['parent_id'] == NULL) {
        $category_tree[$cat['id']] = $cat;
        $category_tree[$cat['id']]['subcategories'] = [];
    }
}
foreach ($all_categories as $cat) {
    if ($cat['parent_id'] != NULL && isset($category_tree[$cat['parent_id']])) {
        $category_tree[$cat['parent_id']]['subcategories'][] = $cat;
        $category_tree[$cat['parent_id']]['product_count'] += $cat['product_count'];
    }
}

// --- 4. ЗАЩИТА НА КАТЕГОРИИТЕ В PHP ---
$cleaned_cats = [];
$main_cats_selected = [];

foreach ($category_tree as $main) {
    if (in_array($main['slug'], $selected_cats)) {
        $main_cats_selected[] = $main['slug'];
        $cleaned_cats[] = $main['slug'];
    }
}
foreach ($selected_cats as $slug) {
    $is_sub_of_selected_main = false;
    foreach ($category_tree as $main) {
        if (in_array($main['slug'], $main_cats_selected) && !empty($main['subcategories'])) {
            foreach ($main['subcategories'] as $sub) {
                if ($sub['slug'] === $slug) {
                    $is_sub_of_selected_main = true;
                    break 2;
                }
            }
        }
    }
    if (!$is_sub_of_selected_main && !in_array($slug, $cleaned_cats)) {
        $cleaned_cats[] = $slug;
    }
}
foreach ($category_tree as $main) {
    if (!empty($main['subcategories']) && !in_array($main['slug'], $cleaned_cats)) {
        $all_subs_selected = true;
        foreach ($main['subcategories'] as $sub) {
            if (!in_array($sub['slug'], $cleaned_cats)) {
                $all_subs_selected = false;
                break;
            }
        }
        if ($all_subs_selected) {
            foreach ($main['subcategories'] as $sub) {
                $cleaned_cats = array_diff($cleaned_cats, [$sub['slug']]);
            }
            $cleaned_cats[] = $main['slug'];
        }
    }
}
$selected_cats = array_values($cleaned_cats);

// --- 5. ФИЛТРИРАНЕ НА ПРОДУКТИ (С ДОБАВЕН РЕЙТИНГ ЗА МОДАЛА И ФИЛТРИТЕ) ---
$sql_base = "FROM products p 
             LEFT JOIN categories c ON p.category_id = c.id 
             LEFT JOIN (
                 SELECT product_id, ROUND(AVG(rating), 1) as avg_rating, COUNT(id) as review_count 
                 FROM reviews 
                 WHERE is_approved = 1 
                 GROUP BY product_id
             ) r ON p.id = r.product_id
             WHERE p.is_active = 1";
$params = [];

if (!empty($search)) {
    $dict = [
        'hair' => 'коса', 'angel' => 'ангел', 'angels' => 'ангели',
        'bag' => 'чанта', 'bags' => 'чанти', 'accessory' => 'аксесоар',
        'accessories' => 'аксесоари', 'fairy' => 'фея', 'fairies' => 'феи',
        'doll' => 'кукла', 'dolls' => 'кукли', 'keychain' => 'ключодържател',
        'panel' => 'пано', 'macrame' => 'макраме', 'herbs' => 'билки'
    ];
    $search_lower = mb_strtolower($search, 'UTF-8');
    $search_translated = isset($dict[$search_lower]) ? $dict[$search_lower] : $search_lower;

    $sql_base .= " AND (
        p.name LIKE ? OR c.name LIKE ? OR COALESCE(p.description, '') LIKE ? OR 
        p.name LIKE ? OR c.name LIKE ? OR COALESCE(p.description, '') LIKE ?
    )";
    $search_param = "%" . $search . "%";
    $search_bg_param = "%" . $search_translated . "%";
    
    $params[] = $search_param; $params[] = $search_param; $params[] = $search_param;
    $params[] = $search_bg_param; $params[] = $search_bg_param; $params[] = $search_bg_param;
}

$slugs_to_search = $selected_cats;
foreach ($category_tree as $main) {
    if (in_array($main['slug'], $selected_cats) && !empty($main['subcategories'])) {
        foreach ($main['subcategories'] as $sub) {
            if (!in_array($sub['slug'], $slugs_to_search)) {
                $slugs_to_search[] = $sub['slug'];
            }
        }
    }
}

if (!empty($slugs_to_search)) {
    $placeholders = implode(',', array_fill(0, count($slugs_to_search), '?'));
    $sql_base .= " AND c.slug IN ($placeholders)";
    $params = array_merge($params, $slugs_to_search);
}

// ⚠️ ПРАВИЛНОТО ФИЛТРИРАНЕ ЗА ЦЕНА (В ЕВРО)
if ($min_price_eur > 0) {
    $sql_base .= " AND p.price >= ?";
    $params[] = $min_price_eur;
}
if ($max_price_eur < $absolute_max_eur) {
    $sql_base .= " AND p.price <= ?";
    $params[] = $max_price_eur;
}

$count_stmt = $pdo->prepare("SELECT COUNT(*) " . $sql_base);
$count_stmt->execute($params);
$total_products = $count_stmt->fetchColumn();
$total_pages = ceil($total_products / $limit);
if ($page > $total_pages && $total_pages > 0) $page = $total_pages;
$offset = ($page - 1) * $limit;

$sql_order = " ORDER BY p.id DESC";
if ($sort == 'rating') $sql_order = " ORDER BY IFNULL(r.avg_rating, 0) DESC, p.id DESC"; 
if ($sort == 'price_asc') $sql_order = " ORDER BY p.price ASC"; // Сортираме директно по евро
if ($sort == 'price_desc') $sql_order = " ORDER BY p.price DESC";
if ($sort == 'name_asc') $sql_order = " ORDER BY p.name ASC";
if ($sort == 'name_desc') $sql_order = " ORDER BY p.name DESC";

$sql_final = "SELECT p.*, c.name AS cat_name, IFNULL(r.avg_rating, 0) as avg_rating, IFNULL(r.review_count, 0) as review_count " . $sql_base . $sql_order . " LIMIT ? OFFSET ?";
$stmt = $pdo->prepare($sql_final);

$param_index = 1;
foreach ($params as $v) { $stmt->bindValue($param_index++, $v); }
$stmt->bindValue($param_index++, $limit, PDO::PARAM_INT);
$stmt->bindValue($param_index, $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll();
?>

<!-- НОВ КРЕАТИВЕН БАНЕР -->
<div class="creative-hero">
    <div class="hero-glass-container">
        <div class="hero-shapes">
            <div class="blob blob-1"></div>
            <div class="blob blob-2"></div>
        </div>
        <div class="hero-inner-content">
            <span class="hero-tag">Ръчна изработка</span>
            <h1>Открий своето вдъхновение</h1>
            <p>Уникални макраме творения, създадени с внимание към детайла и естествените материали.</p>
        </div>
    </div>
</div>

<div class="breadcrumbs-wrapper">
    <nav class="site-breadcrumbs">
        <a href="index.php"><i class="fas fa-home"></i> Начало</a>
        <i class="fas fa-chevron-right separator"></i>
        <span class="current">Каталог</span>
    </nav>
</div>

<div class="catalog-page">
    <div class="container catalog-container">
        
        <aside class="catalog-sidebar">
            <h3 class="sidebar-title">КАТЕГОРИИ</h3>
            
            <form action="catalog.php" method="GET" id="filter-form">
                <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                <input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>">
                <input type="hidden" name="limit" value="<?= $limit ?>">
                <input type="hidden" name="page" id="page-input" value="<?= $page ?>">
 
                <ul class="cat-menu">
                    <li class="cat-item">
                        <a href="#" onclick="selectAllProducts(event)" class="cat-row reset-link <?= empty($selected_cats) ? 'active' : '' ?>">
                            <span class="cat-label-wrap">Всички продукти</span>
                            <div class="cat-actions-wrap">
                                <span class="empty-arrow"></span>
                                <span class="cat-count-val">(<?= array_sum(array_column($category_tree, 'product_count')) ?>)</span>
                            </div>
                        </a>
                    </li>
                    
                    <?php foreach ($category_tree as $main_cat): ?>
                        <li class="cat-item">
                            <div class="cat-row <?= in_array($main_cat['slug'], $selected_cats) ? 'active' : '' ?>">
                                
                                <label class="cat-label-wrap">
                                    <input type="checkbox" name="cats[]" value="<?= $main_cat['slug'] ?>" <?= in_array($main_cat['slug'], $selected_cats) ? 'checked' : '' ?> class="hidden-cb main-cat-cb auto-submit">
                                    <span class="cat-text"><?= htmlspecialchars($main_cat['name']) ?></span>
                                </label>
                                
                                <div class="cat-actions-wrap">
                                    <?php if (!empty($main_cat['subcategories'])): ?>
                                        <span style="cursor:pointer; z-index:99; position:relative; padding:0 5px;" onclick="openMyMenu(event, 'sub-<?= $main_cat['id'] ?>', this)">
                                            <i class="fas fa-chevron-right arrow-icon" style="transition: transform 0.3s; color: #aaa;"></i>
                                        </span>
                                    <?php else: ?>
                                        <span class="empty-arrow"></span>
                                    <?php endif; ?>
                                    
                                    <span class="cat-count-val">(<?= $main_cat['product_count'] ?>)</span>
                                </div>
                            </div>
                            
                            <?php if (!empty($main_cat['subcategories'])): ?>
                                <ul class="sub-menu" id="sub-<?= $main_cat['id'] ?>">
                                    <?php foreach ($main_cat['subcategories'] as $sub_cat): ?>
                                        <li class="cat-item">
                                            <label class="cat-row sub-row <?= in_array($sub_cat['slug'], $selected_cats) ? 'active' : '' ?>">
                                                <input type="checkbox" name="cats[]" value="<?= $sub_cat['slug'] ?>" <?= in_array($sub_cat['slug'], $selected_cats) ? 'checked' : '' ?> class="hidden-cb sub-cat-cb auto-submit">
                                                <span class="cat-text"><?= htmlspecialchars($sub_cat['name']) ?></span>
                                                <div class="cat-actions-wrap">
                                                    <span class="empty-arrow"></span>
                                                    <span class="cat-count-val">(<?= $sub_cat['product_count'] ?>)</span>
                                                </div>
                                            </label>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <hr class="sidebar-divider">

                <h3 class="sidebar-title">ЦЕНА</h3>
                <div class="ozone-price-container">
                    <div class="ozone-inputs">
                        <div class="input-wrap">
                            <input type="number" id="input-min" value="<?= $min_price_eur ?>" min="0" max="<?= $absolute_max_eur ?>">
                            <span>€</span>
                        </div>
                        <div class="input-wrap">
                            <input type="number" id="input-max" value="<?= $max_price_eur ?>" min="0" max="<?= $absolute_max_eur ?>">
                            <span>€</span>
                        </div>
                    </div>
                    
                    <div class="range-slider">
                        <div class="slider-track" id="slider-track"></div>
                        <input type="range" name="min_price" id="range-min" min="0" max="<?= $absolute_max_eur ?>" value="<?= $min_price_eur ?>" step="1">
                        <input type="range" name="max_price" id="range-max" min="0" max="<?= $absolute_max_eur ?>" value="<?= $max_price_eur ?>" step="1">
                    </div>
                </div>
            </form>
        </aside>

        <main class="catalog-main">
            
            <div class="top-bar">
                <div class="tb-left">
                    <span class="tb-label">Филтри:</span>
                    <div class="search-box">
                        <input type="text" id="search-input" placeholder="Търсене..." value="<?= htmlspecialchars($search) ?>" onkeypress="if(event.key === 'Enter') applySearch(this.value)">
                        <button onclick="applySearch(document.getElementById('search-input').value)"><i class="fas fa-search"></i></button>
                    </div>
                    <span class="tb-results">Намерени: <b><?= $total_products ?></b></span>
                </div>

                <div class="tb-right">
                    <div class="tb-control">
                        <label>Брой артикули:</label>
                        <select class="custom-select auto-submit-select" name="limit">
                            <option value="12" <?= $limit == 12 ? 'selected' : '' ?>>12</option>
                            <option value="18" <?= $limit == 18 ? 'selected' : '' ?>>18</option>
                            <option value="24" <?= $limit == 24 ? 'selected' : '' ?>>24</option>
                        </select>
                    </div>

                    <div class="tb-control">
                        <label>Сортирай по:</label>
                        <select class="custom-select auto-submit-select" name="sort">
                            <option value="newest" <?= $sort == 'newest' ? 'selected' : '' ?>>Най-нови</option>
                            <option value="rating" <?= $sort == 'rating' ? 'selected' : '' ?>>Средна оценка</option>
                            <option value="price_asc" <?= $sort == 'price_asc' ? 'selected' : '' ?>>Цена &uarr;</option>
                            <option value="price_desc" <?= $sort == 'price_desc' ? 'selected' : '' ?>>Цена &darr;</option>
                            <option value="name_asc" <?= $sort == 'name_asc' ? 'selected' : '' ?>>А - Я</option>
                            <option value="name_desc" <?= $sort == 'name_desc' ? 'selected' : '' ?>>Я - А</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="active-filters-row">
                <?php if(!empty($search)): ?>
                    <span class="filter-pill">Търсене: <?=htmlspecialchars($search)?> <i class="fas fa-times" onclick="clearFilter('search')"></i></span>
                <?php endif; ?>
                
                <?php foreach($selected_cats as $cat_slug): ?>
                    <span class="filter-pill"><?= htmlspecialchars($cat_names[$cat_slug] ?? $cat_slug) ?> <i class="fas fa-times" onclick="clearFilter('cat', '<?=$cat_slug?>')"></i></span>
                <?php endforeach; ?>
                
                <?php if($min_price_eur > 0 || $max_price_eur < $absolute_max_eur): ?>
                    <span class="filter-pill">Цена: <?=$min_price_eur?>€ - <?=$max_price_eur?>€ <i class="fas fa-times" onclick="clearFilter('price')"></i></span>
                <?php endif; ?>

                <?php if(!empty($search) || !empty($selected_cats) || $min_price_eur > 0 || $max_price_eur < $absolute_max_eur): ?>
                    <span class="filter-clear-all" onclick="clearFilter('all')">Изчисти всички <i class="fas fa-trash-alt"></i></span>
                <?php endif; ?>
            </div>

            <div class="products-grid">
                <?php if ($total_products > 0): ?>
                    <?php foreach ($products as $product): ?>
                        <?php
                            // ⚠️ ПРАВИЛНАТА МАТЕМАТИКА ЗА ЦЕНАТА
                            $price_eur_raw = (float)$product['price']; 
                            $price_bgn_raw = $price_eur_raw * EUR_RATE; 

                            $img_path = 'assets/img/products/' . $product['image_main'];
                            if (empty($product['image_main']) || !file_exists($img_path)) $img_path = 'assets/img/no-image.jpg';
                            
                            $desc = isset($product['description']) ? $product['description'] : 'Ръчно изработен артикул с внимание към всеки детайл.';
                        ?>
                        <div class="product-card">
                            <div class="card-img-box">
                                <a href="product.php?id=<?= $product['id'] ?>">
                                    <img src="<?= $img_path ?>" alt="<?= htmlspecialchars($product['name']) ?>">
                                </a>
                            </div>
                            <div class="card-info-box">
                                <span class="card-category"><?= htmlspecialchars($product['cat_name']) ?></span>
                                <h3 class="card-title">
                                    <a href="product.php?id=<?= $product['id'] ?>"><?= htmlspecialchars($product['name']) ?></a>
                                </h3>
                                
                                <div class="card-prices">
                                    <span class="price-main"><?= number_format($price_eur_raw, 2) ?> €</span>
                                    <?php if (date('Y-m-d') < '2026-08-08'): ?>
                                        <span class="price-sub"><?= number_format($price_bgn_raw, 2) ?> лв.</span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="card-actions">
                                    <a href="product.php?id=<?= $product['id'] ?>" class="btn-card-primary">ЗАПИТВАНЕ</a>
                                    <button type="button" class="btn-card-icon quickview-trigger" 
                                            data-id="<?= $product['id'] ?>"
                                            data-name="<?= htmlspecialchars($product['name'], ENT_QUOTES) ?>"
                                            data-cat="<?= htmlspecialchars($product['cat_name'], ENT_QUOTES) ?>"
                                            data-eur="<?= number_format($price_eur_raw, 2) ?>"
                                            data-bgn="<?= number_format($price_bgn_raw, 2) ?>"
                                            data-img="<?= $img_path ?>"
                                            data-rating="<?= $product['avg_rating'] ?>"
                                            data-reviews="<?= $product['review_count'] ?>"
                                            data-desc="<?= htmlspecialchars($desc, ENT_QUOTES) ?>">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-box-open"></i>
                        <h2>Няма намерени артикули</h2>
                        <p>Опитайте да промените критериите за търсене или филтрите.</p>
                        <button class="btn-card-primary" style="margin-top: 15px; width: max-content; padding: 10px 30px;" onclick="clearFilter('all')">Изчисти филтрите</button>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($total_pages > 1): ?>
                <div class="pagination-box">
                    <!-- Бутон "Предишна" -->
                    <?php if ($page > 1): ?>
                        <a href="#" class="page-btn" onclick="goToPage(<?= $page - 1 ?>)"><i class="fas fa-chevron-left"></i></a>
                    <?php endif; ?>
                    
                    <?php
                    // ЛОГИКА ЗА КОМПАКТНА ПАГИНАЦИЯ С МНОГОТОЧИЕ
                    $adjacents = 1; // Колко страници да се виждат отляво и отдясно на текущата
                    
                    if ($total_pages <= (1 + ($adjacents * 2) + 2)) {
                        // Ако страниците са малко (напр. до 5), показваме ги всичките
                        for ($i = 1; $i <= $total_pages; $i++) {
                            echo '<a href="#" class="page-btn ' . ($i == $page ? 'active' : '') . '" onclick="goToPage(' . $i . ')">' . $i . '</a>';
                        }
                    } else {
                        // Ако страниците са много, използваме многоточия
                        
                        // 1. Винаги показваме Първа страница
                        echo '<a href="#" class="page-btn ' . (1 == $page ? 'active' : '') . '" onclick="goToPage(1)">1</a>';
                        
                        // 2. Многоточие след първата страница (ако текущата е достатъчно напред)
                        if ($page > ($adjacents + 2)) {
                            echo '<span class="page-dots">...</span>';
                        }
                        
                        // 3. Страниците около текущата (предишна, текуща, следваща)
                        $start = max(2, $page - $adjacents);
                        $end = min($total_pages - 1, $page + $adjacents);
                        
                        for ($i = $start; $i <= $end; $i++) {
                            echo '<a href="#" class="page-btn ' . ($i == $page ? 'active' : '') . '" onclick="goToPage(' . $i . ')">' . $i . '</a>';
                        }
                        
                        // 4. Многоточие преди последната страница (ако текущата е достатъчно назад)
                        if ($page < ($total_pages - $adjacents - 1)) {
                            echo '<span class="page-dots">...</span>';
                        }
                        
                        // 5. Винаги показваме Последна страница
                        echo '<a href="#" class="page-btn ' . ($total_pages == $page ? 'active' : '') . '" onclick="goToPage(' . $total_pages . ')">' . $total_pages . '</a>';
                    }
                    ?>

                    <!-- Бутон "Следваща" -->
                    <?php if ($page < $total_pages): ?>
                        <a href="#" class="page-btn" onclick="goToPage(<?= $page + 1 ?>)"><i class="fas fa-chevron-right"></i></a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        </main>
    </div>
</div>

<div id="quickview-modal" class="modal-backdrop">
    <div class="modal-box">
        <span class="modal-close" onclick="closeQuickView()"><i class="fas fa-times"></i></span>
        <div class="modal-split">
            <div class="modal-left" id="qv-zoom-frame">
                <img id="qv-img-target" src="" alt="">
            </div>
            
            <!-- ⚠️ МОДАЛ: РАЗМЕНЕНИ КАТЕГОРИЯ И ЗАГЛАВИЕ -->
            <div class="modal-right">
                <div id="qv-cat-target" class="modal-cat">Категория</div>
                <h2 id="qv-title-target" class="modal-title">Име на продукта</h2>
                
                <div class="modal-rating" id="qv-rating-container">
                    <div class="stars-outer"><div class="stars-inner" id="qv-stars-inner"></div></div>
                    <span id="qv-reviews-count" class="qv-reviews-text"></span>
                </div>
                
                <div class="modal-price-box">
                    <span id="qv-eur-target" class="modal-price-eur">0.00 €</span>
                    <?php if (date('Y-m-d') < '2026-08-08'): ?>
                        <span id="qv-bgn-target" class="modal-price-bgn">0.00 лв.</span>
                    <?php endif; ?>
                </div>
                
                <p class="modal-desc" id="qv-desc-target"></p>
                
                <a href="#" id="qv-link-target" class="btn-card-primary modal-action-btn">КЪМ АРТИКУЛА</a>
            </div>
        </div>
    </div>
</div>

<script>
function selectAllProducts(event) {
    event.preventDefault();
    var checkboxes = document.querySelectorAll('.hidden-cb');
    checkboxes.forEach(function(cb) { cb.checked = false; });
    var pageInput = document.getElementById('page-input');
    if (pageInput) pageInput.value = 1;
    document.getElementById('filter-form').submit();
}

function openMyMenu(event, menuId, btnElement) {
    event.preventDefault(); 
    event.stopPropagation(); 
    var menu = document.getElementById(menuId);
    if(menu) {
        var isNowOpen = menu.classList.toggle('open');
        var icon = btnElement.querySelector('i');
        if(icon) {
            icon.style.transform = isNowOpen ? 'rotate(90deg)' : 'rotate(0deg)';
            icon.style.color = isNowOpen ? 'var(--color-primary)' : '#aaa';
        }
        var openMenus = JSON.parse(sessionStorage.getItem('openMenus') || '[]');
        if (isNowOpen) {
            if (!openMenus.includes(menuId)) openMenus.push(menuId);
        } else {
            openMenus = openMenus.filter(id => id !== menuId);
        }
        sessionStorage.setItem('openMenus', JSON.stringify(openMenus));
    }
    return false;
}

document.addEventListener('DOMContentLoaded', function() {
    var savedMenus = JSON.parse(sessionStorage.getItem('openMenus') || '[]');
    savedMenus.forEach(function(id) {
        var menu = document.getElementById(id);
        if (menu) {
            menu.classList.add('open');
            var icon = document.querySelector('span[onclick*="' + id + '"] i');
            if (icon) {
                icon.style.transform = 'rotate(90deg)';
                icon.style.color = 'var(--color-primary)';
            }
        }
    });
});
</script>
<script src="assets/js/catalog.js?v=<?= time() ?>"></script>
<?php include 'includes/footer.php'; ?>