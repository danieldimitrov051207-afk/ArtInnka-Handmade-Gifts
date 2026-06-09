// Смяна на статус
document.querySelectorAll('.status-select').forEach(select => {
    select.addEventListener('change', function() {
        const orderId = this.getAttribute('data-order-id');
        const newStatus = this.value;
        const row = document.getElementById('orderRow_' + orderId);
        
        const colors = { 'completed': '#2ecc71', 'shipping': '#3498db', 'cancelled': '#e74c3c', 'in_discussion': '#9b59b6', 'pending': '#f39c12' };
        this.style.borderLeft = `4px solid ${colors[newStatus]}`;

        if (newStatus === 'cancelled') row.classList.add('row-cancelled');
        else row.classList.remove('row-cancelled');

        const formData = new FormData();
        formData.append('action', 'update_status');
        formData.append('order_id', orderId);
        formData.append('status', newStatus);

        fetch('ajax_orders.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if(data.success) showToast('Статусът е обновен!');
            else alert('ГРЕШКА В БАЗАТА ДАННИ:\n\n' + data.error);
        });
    });
});

// Архивиране
let orderToArchive = null;
function confirmArchive(orderId) { orderToArchive = orderId; document.getElementById('archiveConfirmModal').classList.add('show'); }
function closeArchiveModal() { orderToArchive = null; document.getElementById('archiveConfirmModal').classList.remove('show'); }

const execArchiveBtn = document.getElementById('executeArchiveBtn');
if (execArchiveBtn) {
    execArchiveBtn.addEventListener('click', function() {
        if(!orderToArchive) return;
        const formData = new FormData();
        formData.append('action', 'archive');
        formData.append('order_id', orderToArchive);

        fetch('ajax_orders.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if(data.success) {
                document.getElementById('orderRow_' + orderToArchive).remove();
                showToast('Поръчката е преместена в архива!');
                closeArchiveModal();
            } else alert('Грешка: ' + data.error);
        });
    });
}

// Възстановяване от архив
let orderToRestore = null;
function confirmRestore(orderId) { orderToRestore = orderId; document.getElementById('restoreConfirmModal').classList.add('show'); }
function closeRestoreModal() { orderToRestore = null; document.getElementById('restoreConfirmModal').classList.remove('show'); }

const execRestoreBtn = document.getElementById('executeRestoreBtn');
if (execRestoreBtn) {
    execRestoreBtn.addEventListener('click', function() {
        if(!orderToRestore) return;
        const formData = new FormData();
        formData.append('action', 'restore');
        formData.append('order_id', orderToRestore);

        fetch('ajax_orders.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if(data.success) {
                document.getElementById('archRow_' + orderToRestore).remove();
                showToast('Поръчката е възстановена успешно!');
                closeRestoreModal();
            } else alert('Грешка: ' + data.error);
        });
    });
}

// Изтриване ЗАВИНАГИ (от Архива)
let orderToDeletePerm = null;
function confirmDeletePerm(orderId) { orderToDeletePerm = orderId; document.getElementById('deletePermConfirmModal').classList.add('show'); }
function closeDeletePermModal() { orderToDeletePerm = null; document.getElementById('deletePermConfirmModal').classList.remove('show'); }

const execDeletePermBtn = document.getElementById('executeDeletePermBtn');
if (execDeletePermBtn) {
    execDeletePermBtn.addEventListener('click', function() {
        if(!orderToDeletePerm) return;
        const formData = new FormData();
        formData.append('action', 'delete_permanent');
        formData.append('order_id', orderToDeletePerm);

        fetch('ajax_orders.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if(data.success) {
                document.getElementById('archRow_' + orderToDeletePerm).remove();
                showToast('Поръчката е изтрита завинаги!');
                closeDeletePermModal();
            } else alert('Грешка: ' + data.error);
        });
    });
}

function openOrderModal(id) { document.getElementById('adminModal_'+id).classList.add('show'); }
function closeOrderModal(id) { document.getElementById('adminModal_'+id).classList.remove('show'); }

function showToast(msg) { 
    const t = document.getElementById('toast'); 
    t.innerText = msg; 
    t.classList.add('show'); 
    setTimeout(() => t.classList.remove('show'), 3000); 
}