document.addEventListener("DOMContentLoaded", () => {
    
    // 1. AJAX КОМУНИКАЦИЯ
    function updateCartItem(action, key, qty = 0, itemElement = null) {
        const formData = new FormData();
        formData.append('action', action);
        formData.append('cart_key', key);
        if (action === 'update') { formData.append('quantity', qty); }

        fetch('backend/action_cart.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                const headerCount = document.getElementById('header-cart-count');
                const headerEur = document.getElementById('header-cart-eur');
                const headerBgn = document.getElementById('header-cart-bgn');
                if (headerCount) headerCount.innerText = data.new_count;
                if (headerEur) headerEur.innerText = data.new_eur + ' €';
                if (headerBgn) headerBgn.innerText = data.new_bgn + ' лв.';

                const cartTotalEurMain = document.getElementById('cart-total-eur-main');
                const cartTotalBgnMain = document.getElementById('cart-total-bgn-main');
                if (cartTotalEurMain) cartTotalEurMain.innerText = data.new_eur + ' €';
                if (cartTotalBgnMain) cartTotalBgnMain.innerText = data.new_bgn + ' лв.';

                if (action === 'update') {
                    const itemTotalEurEl = document.getElementById(`item-total-eur-${key}`);
                    const itemTotalBgnEl = document.getElementById(`item-total-bgn-${key}`);
                    if (data.item_new_eur && itemTotalEurEl) itemTotalEurEl.innerText = data.item_new_eur + ' €';
                    if (data.item_new_bgn && itemTotalBgnEl) itemTotalBgnEl.innerText = data.item_new_bgn + ' лв.';
                }

                if (action === 'remove' && itemElement) {
                    itemElement.style.transition = "all 0.4s ease";
                    itemElement.style.opacity = '0';
                    itemElement.style.transform = 'scale(0.95) translateY(-10px)';
                    setTimeout(() => {
                        itemElement.remove();
                        if (data.is_empty) window.location.reload();
                    }, 400);
                }
            } else {
                alert("Грешка: " + data.message);
            }
        })
        .catch(err => console.error(err));
    }

    // 2. ДЕЛЕГАЦИЯ НА СЪБИТИЯ (Хваща всички кликове перфектно)
    document.addEventListener('click', function(e) {
        
        // --- ПЛЮС И МИНУС ---
        const btnPlus = e.target.closest('.btn-qty-plus');
        if (btnPlus) {
            const key = btnPlus.getAttribute('data-key');
            const input = btnPlus.previousElementSibling;
            let val = parseInt(input.value) + 1;
            if (val <= 20) { input.value = val; updateCartItem('update', key, val); }
            return;
        }

        const btnMinus = e.target.closest('.btn-qty-minus');
        if (btnMinus) {
            const key = btnMinus.getAttribute('data-key');
            const input = btnMinus.nextElementSibling;
            let val = parseInt(input.value) - 1;
            if (val >= 1) { input.value = val; updateCartItem('update', key, val); }
            return;
        }

        // --- МОДАЛ ЗА ТРИЕНЕ ---
        const btnRemove = e.target.closest('.btn-remove-item');
        if (btnRemove) {
            currentKeyToRemove = btnRemove.getAttribute('data-key');
            currentElementToRemove = btnRemove.closest('.cart-item-card');
            document.getElementById('removeCartItemModal').classList.add('show');
            return;
        }

        // --- МОДАЛ ЗА РЕДАКЦИЯ ---
        const btnEdit = e.target.closest('.btn-edit-cart-item');
        if (btnEdit) {
            currentKeyToEdit = btnEdit.getAttribute('data-key');
            const editModal = document.getElementById('editDetailsModal');
            editModal.classList.add('show');
            document.getElementById('editModalLoader').style.display = 'block';
            document.getElementById('editModalContent').style.display = 'none';

            const fd = new FormData();
            fd.append('action', 'get_edit_details');
            fd.append('cart_key', currentKeyToEdit);

            fetch('backend/action_cart.php', { method: 'POST', body: fd })
            .then(res => res.json())
            .then(data => {
                if(data.status === 'success') {
                    const editMatsContainer = document.getElementById('editMaterialsContainer');
                    const modalDivider = document.getElementById('editModalDivider'); // Хващаме линията
                    editMatsContainer.innerHTML = '';
                    
                    // Проверяваме дали изобщо ИМА материали
                    const hasMaterials = Object.keys(data.available_materials).length > 0;

                    if (hasMaterials) {
                        modalDivider.style.display = 'block'; // Показваме линията
                        for (const [groupName, options] of Object.entries(data.available_materials)) {
                            let html = `<div class="mat-group-container"><span class="mat-group-title">${groupName}</span><div class="mat-options-wrapper">`;
                            options.forEach(opt => {
                                const optName = opt.option_name;
                                const isSelected = data.selected_materials[groupName] === optName;
                                html += `
                                    <label class="mat-radio-label ${isSelected ? 'selected' : ''}">
                                        <input type="radio" name="edit_mat_${groupName}" value="${optName}" ${isSelected ? 'checked' : ''}>
                                        <span class="mat-text">${optName}</span>
                                    </label>
                                `;
                            });
                            html += `</div></div>`;
                            editMatsContainer.insertAdjacentHTML('beforeend', html);
                        }
                    } else {
                        // КРИЕМ ЛИНИЯТА, ако няма материали
                        modalDivider.style.display = 'none'; 
                    }

                    document.querySelectorAll('#editMaterialsContainer input[type="radio"]').forEach(radio => {
                        radio.addEventListener('change', function() {
                            document.querySelectorAll(`input[name="${this.name}"]`).forEach(r => r.closest('.mat-radio-label').classList.remove('selected'));
                            this.closest('.mat-radio-label').classList.add('selected');
                        });
                    });

                    document.getElementById('editNoteTextarea').value = data.note || '';
                    document.getElementById('editModalLoader').style.display = 'none';
                    document.getElementById('editModalContent').style.display = 'block';
                }
            });
            return;
        }
    });

    // 3. ЗАТВАРЯНЕ И ЗАПАЗВАНЕ
    const removeModal = document.getElementById('removeCartItemModal');
    let currentKeyToRemove = null, currentElementToRemove = null;
    
    document.getElementById('cancelRemoveItemBtn')?.addEventListener('click', () => removeModal.classList.remove('show'));
    document.getElementById('confirmRemoveItemBtn')?.addEventListener('click', () => {
        if (currentKeyToRemove && currentElementToRemove) updateCartItem('remove', currentKeyToRemove, 0, currentElementToRemove);
        removeModal.classList.remove('show');
    });

    let currentKeyToEdit = null;
    const closeEdit = () => { document.getElementById('editDetailsModal').classList.remove('show'); currentKeyToEdit = null; };
    
    document.getElementById('closeEditModalBtn')?.addEventListener('click', closeEdit);
    document.getElementById('cancelEditDetailsBtn')?.addEventListener('click', closeEdit);
    
    document.getElementById('saveEditDetailsBtn')?.addEventListener('click', function() {
        if (!currentKeyToEdit) return;
        const fd = new FormData();
        fd.append('action', 'update_details');
        fd.append('cart_key', currentKeyToEdit);
        fd.append('customer_note', document.getElementById('editNoteTextarea').value);
        
        document.querySelectorAll('#editMaterialsContainer input[type="radio"]:checked').forEach(radio => {
            const gName = radio.name.replace('edit_mat_', '');
            fd.append(`materials[${gName}]`, radio.value);
        });

        this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        this.style.pointerEvents = 'none';

        fetch('backend/action_cart.php', { method: 'POST', body: fd })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') { window.location.reload(); }
        });
    });

    document.querySelectorAll('.custom-modal-overlay').forEach(modal => {
        modal.addEventListener('click', (e) => { if (e.target === modal) modal.classList.remove('show'); });
    });
});