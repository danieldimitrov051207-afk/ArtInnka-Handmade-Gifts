<?php
require_once 'admin_header.php';
require_once '../includes/db_connect.php';

$stmt = $pdo->query("SELECT * FROM deleted_inquiries_archive ORDER BY deleted_at DESC");
$archived_orders = $stmt->fetchAll();

$show_bgn = (date('Y-m-d') < '2026-08-08');
?>

    <main class="admin-main">
        <header class="admin-header">
            <h1>Изтрити поръчки (Архив)</h1>
            <div class="header-user">Защитена връзка <i class="fas fa-lock"></i></div>
        </header>

        <div class="admin-content">
            <div class="admin-table-wrapper">
                <table class="admin-table archive-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Дата на поръчка</th>
                            <th>Клиент</th>
                            <th>Сума</th>
                            <th>Статус</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($archived_orders)): ?>
                            <tr>
                                <td colspan="6">
                                    <div class="empty-table-state">
                                        <i class="fas fa-box-open"></i>
                                        <h3>Няма изтрити поръчки</h3>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($archived_orders as $arch): 
                                $data = json_decode($arch['inquiry_data'], true);
                            ?>
                                <tr id="archRow_<?= $arch['original_inquiry_id'] ?>">
                                    <td class="td-id">#<?= $data['id'] ?></td>
                                    <td><?= date('d.m.Y H:i', strtotime($data['created_at'])) ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($data['client_name']) ?></strong>
                                    </td>
                                    <td class="td-price">
                                        <?= number_format($data['total_price'], 2) ?> €
                                        <?php if($show_bgn): ?>
                                            <span style="display:block; font-size:0.85em; color:#888; font-weight:normal; margin-top:2px;">
                                                <?= number_format($data['total_price'] * 1.95583, 2) ?> лв.
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span style="color: #e74c3c; font-weight: bold;"><i class="fas fa-archive"></i> Архивирана</span></td>
                                    <td class="td-actions">
                                        <div class="action-buttons">
                                            <button class="btn-action btn-view" onclick="openOrderModal(<?= $data['id'] ?>)" title="Детайли"><i class="fas fa-eye"></i></button>
                                            <button class="btn-action btn-restore" onclick="confirmRestore(<?= $data['id'] ?>)" title="Върни от архива"><i class="fas fa-undo"></i></button>
                                            <button class="btn-action btn-delete-perm" onclick="confirmDeletePerm(<?= $data['id'] ?>)" title="Изтрий завинаги"><i class="fas fa-trash-alt"></i></button>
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

    <div class="admin-modal-overlay" id="restoreConfirmModal">
        <div class="delete-confirm-box" style="border-top: 5px solid #2ecc71;">
            <div class="delete-icon" style="color: #2ecc71;"><i class="fas fa-undo-alt"></i></div>
            <h3>Възстановяване</h3>
            <p>Сигурни ли сте, че искате да върнете тази поръчка в активния списък? (Това е възможно само ако профилът на клиента все още съществува).</p>
            <div class="delete-buttons">
                <button class="btn-cancel-delete" onclick="closeRestoreModal()">Отказ</button>
                <button class="btn-confirm-delete" style="background: #2ecc71;" id="executeRestoreBtn">Да, възстанови</button>
            </div>
        </div>
    </div>

    <div class="admin-modal-overlay" id="deletePermConfirmModal">
        <div class="delete-confirm-box">
            <div class="delete-icon"><i class="fas fa-trash-alt"></i></div>
            <h3>Изтриване завинаги</h3>
            <p>Сигурни ли сте? Това действие е <strong>напълно необратимо</strong> и ще изтрие поръчката завинаги от базата данни!</p>
            <div class="delete-buttons">
                <button class="btn-cancel-delete" onclick="closeDeletePermModal()">Отказ</button>
                <button class="btn-confirm-delete" id="executeDeletePermBtn">Да, изтрий завинаги</button>
            </div>
        </div>
    </div>

    <?php foreach ($archived_orders as $arch): 
        $data = json_decode($arch['inquiry_data'], true);
    ?>
        <div class="admin-modal-overlay" id="adminModal_<?= $data['id'] ?>">
            <div class="admin-modal-box">
                <div class="admin-modal-header">
                    <h2>Архивирана Поръчка <span style="color:#aaa;">#<?= $data['id'] ?></span></h2>
                    <button class="close-admin-modal" onclick="closeOrderModal(<?= $data['id'] ?>)"><i class="fas fa-times"></i></button>
                </div>
                <div class="admin-modal-body">
                    <div class="admin-grid-2">
                        
                        <div class="admin-card">
                            <h3><i class="fas fa-user"></i> Клиент</h3>
                            <p><strong>Име:</strong> <?= htmlspecialchars($data['client_name']) ?></p>
                            <p><strong>Тел:</strong> <?= htmlspecialchars($data['client_phone']) ?></p>
                            <p><strong>Имейл:</strong> <?= htmlspecialchars($data['client_email']) ?></p>
                        </div>

                        <div class="admin-card">
                            <h3><i class="fas fa-truck"></i> Доставка & Плащане</h3>
                            <p><strong>Куриер:</strong> <?= htmlspecialchars($data['courier']) ?> (<?= $data['delivery_method'] === 'office' ? 'Офис' : 'Личен адрес' ?>)</p>
                            <p><strong>Метод:</strong> <?= htmlspecialchars($data['payment_method']) ?></p>
                            <p>
                                <strong><?= $data['delivery_method'] === 'office' ? 'Адрес за офис на куриер:' : 'Адрес на клиент:' ?></strong> 
                                <?= htmlspecialchars($data['city']) ?><?= $data['zip_code'] && $data['delivery_method'] !== 'office' ? ', ПК: '.$data['zip_code'] : '' ?><br>
                                <?= $data['delivery_method'] === 'office' ? htmlspecialchars($data['office_address']) : htmlspecialchars($data['personal_address']) ?>
                            </p>
                        </div>

                    </div>
                    
                    <?php if(!empty($data['customer_note'])): ?>
                        <div class="admin-note-card"><strong>Обща бележка:</strong><br><?= nl2br(htmlspecialchars($data['customer_note'])) ?></div>
                    <?php endif; ?>

                    <h3 class="admin-items-title">Артикули</h3>
                    <div class="admin-items-list">
                        <?php if(!empty($data['items'])): foreach ($data['items'] as $item): 
                            
                            $prod_name = $item['name'] ?? 'Изтрит продукт';
                            $prod_img = $item['image_main'] ?? 'default-placeholder.jpg';
                            
                            if (!isset($item['name'])) {
                                $stmt_p = $pdo->prepare("SELECT name, image_main FROM products WHERE id = ?");
                                $stmt_p->execute([$item['product_id']]);
                                $p = $stmt_p->fetch(PDO::FETCH_ASSOC);
                                if ($p) {
                                    $prod_name = $p['name'];
                                    $prod_img = $p['image_main'];
                                }
                            }

                            $materials = [];
                            if (!empty($item['materials'])) {
                                $materials = is_string($item['materials']) ? json_decode($item['materials'], true) : $item['materials'];
                            }
                        ?>
                            <div class="admin-item-row">
                                <div class="ai-img"><img src="../assets/img/products/<?= htmlspecialchars($prod_img) ?>" alt=""></div>
                                <div class="ai-info">
                                    <h4><?= htmlspecialchars($prod_name) ?> <span>(x<?= $item['quantity'] ?>)</span></h4>
                                    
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
                        <?php endforeach; endif; ?>
                    </div>

                    <div class="admin-total-footer" style="display: flex; justify-content: flex-end; align-items: flex-end; gap: 15px;">
                        <span>Общо:</span>
                        <div style="text-align: right;">
                            <strong><?= number_format($data['total_price'], 2) ?> €</strong>
                            <?php if($show_bgn): ?>
                                <div style="font-size: 1rem; color: #888; font-weight: 600; margin-top: 5px;">
                                    <?= number_format($data['total_price'] * 1.95583, 2) ?> лв.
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