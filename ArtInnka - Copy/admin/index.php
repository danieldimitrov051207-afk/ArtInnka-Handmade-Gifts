<?php
require_once 'admin_header.php';
require_once '../includes/db_connect.php';

$stmt = $pdo->query("SELECT * FROM inquiries ORDER BY created_at DESC");
$orders = $stmt->fetchAll();

// Подсигуряваме цветовете
function getStatusColor($status) {
    switch (trim(strtolower($status))) {
        case 'completed': return '#2ecc71'; 
        case 'shipping': return '#3498db'; 
        case 'cancelled': return '#e74c3c'; 
        case 'in_discussion': return '#9b59b6'; 
        default: return '#f39c12'; 
    }
}

$show_bgn = (date('Y-m-d') < '2026-08-08');
?>

    <main class="admin-main">
        <header class="admin-header">
            <h1>Активни поръчки</h1>
            <div class="header-user">Защитена връзка <i class="fas fa-lock"></i></div>
        </header>

        <div class="admin-content">
            <div class="admin-table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Дата</th>
                            <th>Клиент</th>
                            <th>Сума</th>
                            <th>Статус</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($orders)): ?>
                            <tr>
                                <td colspan="6">
                                    <div class="empty-table-state">
                                        <i class="fas fa-inbox"></i>
                                        <h3>Няма налични поръчки</h3>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($orders as $order): 
                                $currentStatus = trim(strtolower($order['status']));
                            ?>
                                <tr id="orderRow_<?= $order['id'] ?>" class="<?= $currentStatus === 'cancelled' ? 'row-cancelled' : '' ?>">
                                    <td class="td-id">#<?= $order['id'] ?></td>
                                    <td><?= date('d.m.Y H:i', strtotime($order['created_at'])) ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($order['client_name']) ?></strong>
                                    </td>
                                    <td class="td-price">
                                        <?= number_format($order['total_price'], 2) ?> €
                                        <?php if($show_bgn): ?>
                                            <span style="display:block; font-size:0.85em; color:#888; font-weight:normal; margin-top:2px;">
                                                <?= number_format($order['total_price'] * 1.95583, 2) ?> лв.
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <select class="status-select" data-order-id="<?= $order['id'] ?>" style="border-left: 4px solid <?= getStatusColor($order['status']) ?>;">
                                            <option value="pending" <?= $currentStatus === 'pending' ? 'selected' : '' ?>>Чакаща</option>
                                            <option value="in_discussion" <?= $currentStatus === 'in_discussion' ? 'selected' : '' ?>>В дискусия</option>
                                            <option value="shipping" <?= $currentStatus === 'shipping' ? 'selected' : '' ?>>Изпратена</option>
                                            <option value="completed" <?= $currentStatus === 'completed' ? 'selected' : '' ?>>Приключена</option>
                                            <option value="cancelled" <?= $currentStatus === 'cancelled' ? 'selected' : '' ?>>Отказана</option>
                                        </select>
                                    </td>
                                    <td class="td-actions">
                                        <div class="action-buttons">
                                            <button class="btn-action btn-view" onclick="openOrderModal(<?= $order['id'] ?>)" title="Детайли"><i class="fas fa-eye"></i></button>
                                            <button class="btn-action btn-archive" onclick="confirmArchive(<?= $order['id'] ?>)" title="Архивирай поръчката"><i class="fas fa-archive"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <div class="admin-modal-overlay" id="archiveConfirmModal">
        <div class="delete-confirm-box" style="border-top: 5px solid #f39c12;">
            <div class="delete-icon" style="color: #f39c12;"><i class="fas fa-archive"></i></div>
            <h3>Архивиране на поръчка</h3>
            <p>Сигурни ли сте, че искате да архивирате тази поръчка? Тя ще бъде преместена в "Архив".</p>
            <div class="delete-buttons">
                <button class="btn-cancel-delete" onclick="closeArchiveModal()">Отказ</button>
                <button class="btn-confirm-delete btn-confirm-archive" id="executeArchiveBtn">Да, архивирай</button>
            </div>
        </div>
    </div>

    <?php foreach ($orders as $order): 
        $stmt_items = $pdo->prepare("SELECT ii.*, p.name, p.image_main FROM inquiry_items ii JOIN products p ON ii.product_id = p.id WHERE ii.inquiry_id = ?");
        $stmt_items->execute([$order['id']]);
        $items = $stmt_items->fetchAll();
    ?>
        <div class="admin-modal-overlay" id="adminModal_<?= $order['id'] ?>">
            <div class="admin-modal-box">
                <div class="admin-modal-header">
                    <h2>Поръчка <span style="color:#aaa;">#<?= $order['id'] ?></span></h2>
                    <button class="close-admin-modal" onclick="closeOrderModal(<?= $order['id'] ?>)"><i class="fas fa-times"></i></button>
                </div>
                <div class="admin-modal-body">
                    <div class="admin-grid-2">
                        
                        <div class="admin-card">
                            <h3><i class="fas fa-user"></i> Клиент</h3>
                            <p><strong>Име:</strong> <?= htmlspecialchars($order['client_name']) ?></p>
                            <p><strong>Тел:</strong> <?= htmlspecialchars($order['client_phone']) ?></p>
                            <p><strong>Имейл:</strong> <?= htmlspecialchars($order['client_email']) ?></p>
                        </div>
                        <div class="admin-card">
                            <h3><i class="fas fa-truck"></i> Доставка & Плащане</h3>
                            <p><strong>Куриер:</strong> <?= htmlspecialchars($order['courier']) ?> (<?= $order['delivery_method'] === 'office' ? 'Офис' : 'Личен адрес' ?>)</p>
                            <p><strong>Метод:</strong> <?= htmlspecialchars($order['payment_method']) ?></p>
                            <p>
                                <strong><?= $order['delivery_method'] === 'office' ? 'Адрес за офис на куриер:' : 'Адрес на клиент:' ?></strong> 
                                <?= htmlspecialchars($order['city']) ?><?= $order['zip_code'] && $order['delivery_method'] !== 'office' ? ', ПК: '.$order['zip_code'] : '' ?><br>
                                <?= $order['delivery_method'] === 'office' ? htmlspecialchars($order['office_address']) : htmlspecialchars($order['personal_address']) ?>
                            </p>
                        </div>

                    </div>
                    <?php if(!empty($order['customer_note'])): ?>
                        <div class="admin-note-card"><strong>Обща бележка:</strong><br><?= nl2br(htmlspecialchars($order['customer_note'])) ?></div>
                    <?php endif; ?>
                    <h3 class="admin-items-title">Артикули</h3>
                    <div class="admin-items-list">
                        <?php foreach ($items as $item): $materials = json_decode($item['materials'], true); ?>
                            <div class="admin-item-row">
                                <div class="ai-img"><img src="../assets/img/products/<?= htmlspecialchars($item['image_main']) ?>" alt=""></div>
                                <div class="ai-info">
                                    <h4><?= htmlspecialchars($item['name']) ?> <span>(x<?= $item['quantity'] ?>)</span></h4>
                                    <?php if (!empty($materials)): ?>
                                        <div class="ai-materials">
                                            <?php foreach($materials as $gName => $optName): ?>
                                                <span class="ai-tag"><?= htmlspecialchars($gName) ?>: <strong><?= htmlspecialchars($optName) ?></strong></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if(!empty($item['custom_notes'])): ?>
                                        <div class="ai-note"><strong>Изискване:</strong> <?= nl2br(htmlspecialchars($item['custom_notes'])) ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="ai-price" style="text-align: right;">
                                    <div><?= number_format($item['price_at_moment'], 2) ?> €</div>
                                    <?php if($show_bgn): ?>
                                        <div style="font-size: 0.85rem; color: #888; font-weight: normal; margin-top: 4px;">
                                            <?= number_format($item['price_at_moment'] * 1.95583, 2) ?> лв.
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="admin-total-footer" style="display: flex; justify-content: flex-end; align-items: flex-end; gap: 15px;">
                        <span>Общо:</span>
                        <div style="text-align: right;">
                            <strong><?= number_format($order['total_price'], 2) ?> €</strong>
                            <?php if($show_bgn): ?>
                                <div style="font-size: 1rem; color: #888; font-weight: 600; margin-top: 5px;">
                                    <?= number_format($order['total_price'] * 1.95583, 2) ?> лв.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <div id="toast" class="toast-message">Успешно!</div>

    <script src="admin_script.js?v=<?= time() ?>"></script>
</body>
</html>