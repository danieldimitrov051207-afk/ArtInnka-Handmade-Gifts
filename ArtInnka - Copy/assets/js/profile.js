document.addEventListener("DOMContentLoaded", () => {
    // Отваряне на модал за конкретна поръчка
    const viewButtons = document.querySelectorAll('.btn-view-order');
    viewButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const orderId = this.getAttribute('data-order-id');
            const modal = document.getElementById('orderModal_' + orderId);
            if (modal) {
                modal.classList.add('show');
                
                // Изчакваме CSS транзицията да свърши, за да сме сигурни в изчислението на височината
                setTimeout(() => {
                    modal.querySelectorAll('.note-text').forEach(textEl => {
                        const wrapper = textEl.closest('.cart-customer-note');
                        const expandBtn = wrapper.querySelector('.btn-expand-note');
                        
                        if (expandBtn) {
                            // Ако реалната височина е по-голяма от видимата (с 2px толеранс), показваме бутона
                            if (textEl.scrollHeight > textEl.clientHeight + 2) {
                                expandBtn.style.display = 'inline-block';
                            }
                        }
                    });
                }, 350);
            }
        });
    });

    // Бутон за разгъване на бележката
    document.querySelectorAll('.btn-expand-note').forEach(btn => {
        btn.addEventListener('click', function() {
            const textEl = this.previousElementSibling;
            
            if (textEl.classList.contains('text-clamp')) {
                textEl.classList.remove('text-clamp');
                this.innerText = 'Скрий съобщението';
            } else {
                textEl.classList.add('text-clamp');
                this.innerText = 'Виж цялото съобщение';
            }
        });
    });

    // Затваряне от хиксчето
    const closeButtons = document.querySelectorAll('.close-order-modal');
    closeButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const modal = this.closest('.custom-modal-overlay');
            if (modal) {
                modal.classList.remove('show');
            }
        });
    });

    // Затваряне при клик извън кутията
    const overlays = document.querySelectorAll('.order-modal-overlay');
    overlays.forEach(overlay => {
        overlay.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.remove('show');
            }
        });
    });
});