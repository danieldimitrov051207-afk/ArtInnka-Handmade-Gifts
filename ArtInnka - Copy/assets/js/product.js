document.addEventListener("DOMContentLoaded", () => {
    
// ==========================================
    // 1. ГАЛЕРИЯ: Смяна, Inner Zoom и Lightbox
    // ==========================================
    const mainImgFrame = document.getElementById('zoomable-frame');
    const currentMainImg = document.getElementById('current-main-img');
    const lightbox = document.getElementById('imageLightbox');
    const lightboxImg = document.getElementById('lightboxImg');
    const openLightboxBtn = document.getElementById('openLightboxBtn');

    // Смяна на снимката при клик на малките
    window.updateMainImage = function(element) {
        if (currentMainImg) {
            currentMainImg.src = element.src;
            document.querySelectorAll('.side-img').forEach(img => img.classList.remove('active'));
            element.classList.add('active');
        }
    };

    if (mainImgFrame && currentMainImg) {
        // --- INNER ZOOM ЗА ДЕСКТОП (МИШКА) ---
        mainImgFrame.addEventListener('mousemove', function(e) {
            const rect = mainImgFrame.getBoundingClientRect();
            const x = ((e.clientX - rect.left) / rect.width) * 100;
            const y = ((e.clientY - rect.top) / rect.height) * 100;
            currentMainImg.style.transformOrigin = `${x}% ${y}%`;
        });

        mainImgFrame.addEventListener('mouseleave', function() {
            currentMainImg.style.transformOrigin = 'center center';
        });

        // --- INNER ZOOM ЗА МОБИЛЕН (ДОПИР С ПРЪСТ) ---
        mainImgFrame.addEventListener('touchstart', function(e) {
            const rect = mainImgFrame.getBoundingClientRect();
            const touch = e.touches[0];
            let x = ((touch.clientX - rect.left) / rect.width) * 100;
            let y = ((touch.clientY - rect.top) / rect.height) * 100;
            
            // ЗАЩИТА: Държи координатите строго от 0% до 100%
            x = Math.max(0, Math.min(100, x));
            y = Math.max(0, Math.min(100, y));

            currentMainImg.style.transformOrigin = `${x}% ${y}%`;
            currentMainImg.style.transform = 'scale(2.5)';
        }, { passive: true });

        mainImgFrame.addEventListener('touchmove', function(e) {
            e.preventDefault(); // Блокира скролирането на страницата!
            
            const rect = mainImgFrame.getBoundingClientRect();
            const touch = e.touches[0];
            let x = ((touch.clientX - rect.left) / rect.width) * 100;
            let y = ((touch.clientY - rect.top) / rect.height) * 100;
            
            // ЗАЩИТА: Не позволява на снимката да избяга извън рамката
            x = Math.max(0, Math.min(100, x));
            y = Math.max(0, Math.min(100, y));

            currentMainImg.style.transformOrigin = `${x}% ${y}%`;
            currentMainImg.style.transform = 'scale(2.5)';
        }, { passive: false });

        mainImgFrame.addEventListener('touchend', function() {
            currentMainImg.style.transformOrigin = 'center center';
            currentMainImg.style.transform = ''; 
        });

        // --- ОТВАРЯНЕ НА LIGHTBOX САМО ОТ БУТОНА ---
        if (lightbox && lightboxImg && openLightboxBtn) {
            openLightboxBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation(); // Спира клика да не обърка нещо друго
                lightboxImg.src = currentMainImg.src; 
                lightbox.style.display = 'flex'; 
                
                lightbox.style.opacity = '0';
                setTimeout(() => lightbox.style.opacity = '1', 10);
                lightbox.style.transition = 'opacity 0.3s ease';
            });

            // Затваряне на Lightbox
            const closeBtn = document.querySelector('.lightbox-close');
            if (closeBtn) closeBtn.addEventListener('click', () => { lightbox.style.display = 'none'; });
            lightbox.addEventListener('click', (e) => {
                if (e.target !== lightboxImg) lightbox.style.display = 'none';
            });
        }
    }
    // ==========================================
    // ПРОФЕСИОНАЛЕН INNER ZOOM (Следене на мишката)
    // ==========================================
    const frame = document.getElementById('zoomable-frame');
    const img = document.getElementById('current-main-img');

    if (frame && img) {
        frame.addEventListener('mousemove', function(e) {
            // Взимаме точните координати и размери на кутията
            const rect = frame.getBoundingClientRect();
            
            // Изчисляваме къде е мишката в проценти (от 0% до 100%)
            const x = ((e.clientX - rect.left) / rect.width) * 100;
            const y = ((e.clientY - rect.top) / rect.height) * 100;
            
            // Местим фокуса на зуума точно под курсора
            img.style.transformOrigin = `${x}% ${y}%`;
        });

        // Когато мишката излезе от снимката, връщаме фокуса в центъра
        frame.addEventListener('mouseleave', function() {
            img.style.transformOrigin = 'center center';
        });
    }
    // ==========================================
    // 3. НЕЗАВИСИМИ АКОРДЕОНИ
    // ==========================================
    const accordions = document.querySelectorAll('.acc-btn');
    accordions.forEach(btn => {
        btn.addEventListener('click', function() {
            const item = this.parentElement;
            
            // Превключваме (отваряме/затваряме) само този, на който сме цъкнали
            item.classList.toggle('active'); 
            
            // Сменяме иконката (стрелка нагоре/надолу)
            const icon = this.querySelector('i');
            if (icon) {
                icon.className = item.classList.contains('active') ? 'fas fa-chevron-up' : 'fas fa-chevron-down';
            }
        });
    });

    // ==========================================
    // 4. КОЛИЧЕСТВО (+ И - БУТОНИ)
    // ==========================================
    const btnMinus = document.getElementById('qty-minus');
    const btnPlus = document.getElementById('qty-plus');
    const qtyInput = document.getElementById('qty-input');
    
    if (btnMinus && btnPlus && qtyInput) {
        btnMinus.addEventListener('click', () => {
            let val = parseInt(qtyInput.value) || 1;
            if (val > 1) {
                qtyInput.value = val - 1;
            }
        });

        btnPlus.addEventListener('click', () => {
            let val = parseInt(qtyInput.value) || 1;
            if (val < 20) { // Лимит: 20 артикула от вид
                qtyInput.value = val + 1;
            }
        });
    }

// ==========================================
    // 6. ОТЗИВИ (С УМЕН ДЕБЪГГЕР)
    // ==========================================
    const revForm = document.getElementById('productReviewForm');
    if (revForm) {
        revForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            if (!this.querySelector('input[name="rating"]:checked')) { 
                alert('Моля, изберете оценка от звездичките!'); 
                return; 
            }
            
            const formData = new FormData(this);
            formData.append('action', 'add');
            
            const submitBtn = this.querySelector('.btn-submit-review');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            submitBtn.disabled = true;

            fetch('backend/action_reviews.php', {
                method: 'POST',
                body: formData
            })
            .then(async res => {
                // ВЗИМАМЕ ЧИСТИЯ ТЕКСТ ОТ СЪРВЪРА ПЪРВО
                const text = await res.text();
                try {
                    // Опитваме се да го превърнем в JSON
                    const data = JSON.parse(text);
                    return data;
                } catch (err) {
                    // Ако не е JSON (т.е. PHP е изплюло HTML грешка), я показваме в конзолата!
                    console.error("СЪРВЪРЪТ ВЪРНА ГРЕШКА (не е JSON):", text);
                    throw new Error("PHP хвърли грешка. Погледни конзолата!");
                }
            })
            .then(data => { 
                if (data.status === 'success') {
                    window.location.reload(); 
                } else { 
                    alert(data.message || "Грешка при запис"); 
                    submitBtn.innerHTML = originalText; 
                    submitBtn.disabled = false;
                } 
            })
            .catch(err => { 
                console.error("Грешка в JS:", err); 
                alert("Възникна грешка! Натисни F12 и виж червения текст в Console.");
                submitBtn.innerHTML = originalText; 
                submitBtn.disabled = false; 
            });
        });
    }

   // БУТОН: ПОКАЖИ ВСИЧКИ / СКРИЙ
    const showAllBtn = document.getElementById('showAllReviewsBtn');
    if (showAllBtn) {
        let isExpanded = false;
        
        showAllBtn.addEventListener('click', function() {
            isExpanded = !isExpanded;
            const allReviews = document.querySelectorAll('.review-item');
            const totalCount = allReviews.length;
            
            allReviews.forEach((card, index) => {
                if (index > 0) { // Пропускаме първия, той винаги се вижда
                    if (isExpanded) {
                        card.classList.remove('hidden-review');
                    } else {
                        card.classList.add('hidden-review');
                    }
                }
            });
            
            // Сменяме текста и иконката
            if (isExpanded) {
                this.innerHTML = 'Покажи по-малко <i class="fas fa-chevron-up"></i>';
            } else {
                this.innerHTML = `Прочети всички отзиви (${totalCount}) <i class="fas fa-chevron-down"></i>`;
            }
        });
    }
// ==========================================
    // ИЗТРИВАНЕ НА ОТЗИВ (С КЪСТЪМ МОДАЛ)
    // ==========================================
    const deleteModal = document.getElementById('deleteReviewModal');
    const cancelBtn = document.getElementById('cancelDeleteReview');
    const confirmBtn = document.getElementById('confirmDeleteReview');
    
    let reviewIdToDelete = null;
    let reviewElementToDelete = null;

    if (deleteModal) {
        // 1. Отваряне на модала при клик на кошчето
        document.querySelectorAll('.btn-delete-review').forEach(btn => {
            btn.addEventListener('click', function() {
                reviewIdToDelete = this.getAttribute('data-id');
                // Намираме цялата кутия на отзива (class="review-item" според новия дизайн)
                reviewElementToDelete = this.closest('.review-item') || this.closest('.review-card'); 
                
                deleteModal.classList.add('show');
            });
        });

        // 2. Затваряне при "Отказ"
        if(cancelBtn) {
            cancelBtn.addEventListener('click', () => {
                deleteModal.classList.remove('show');
                reviewIdToDelete = null;
                reviewElementToDelete = null;
            });
        }

        // Затваряне при клик извън бялата кутия
        deleteModal.addEventListener('click', (e) => {
            if (e.target === deleteModal) {
                deleteModal.classList.remove('show');
            }
        });

        // 3. Потвърждение и изпращане към сървъра
        if(confirmBtn) {
            confirmBtn.addEventListener('click', () => {
                if (!reviewIdToDelete) return;

                const originalText = confirmBtn.innerHTML;
                confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                confirmBtn.disabled = true;

                const formData = new FormData();
                formData.append('action', 'delete');
                formData.append('review_id', reviewIdToDelete);

                // ВНИМАНИЕ: Тук е правилният линк към файла (със 's' накрая!)
                fetch('backend/action_reviews.php', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        // Анимация за изчезване на отзива
                        if (reviewElementToDelete) {
                            reviewElementToDelete.style.transition = 'all 0.4s ease';
                            reviewElementToDelete.style.opacity = '0';
                            reviewElementToDelete.style.transform = 'scale(0.95)';
                            
                            setTimeout(() => {
                                reviewElementToDelete.remove();
                            }, 400);
                        }
                        
                        // Затваряме модала
                        deleteModal.classList.remove('show');
                        confirmBtn.innerHTML = originalText;
                        confirmBtn.disabled = false;
                    } else {
                        alert(data.message || 'Грешка при изтриване. Нямате права.');
                        confirmBtn.innerHTML = originalText;
                        confirmBtn.disabled = false;
                        deleteModal.classList.remove('show');
                    }
                })
                .catch(err => {
                    console.error('Грешка при изтриване:', err);
                    alert('Сървърна грешка. Моля, опитайте отново.');
                    confirmBtn.innerHTML = originalText;
                    confirmBtn.disabled = false;
                });
            });
        }
    }
    // ==========================================
    // РЕДАКТИРАНЕ НА ОТЗИВ (С КЪСТЪМ МОДАЛ)
    // ==========================================
    const editModal = document.getElementById('editReviewModal');
    const closeEditBtn = document.getElementById('closeEditModal');
    const editForm = document.getElementById('editReviewForm');

    if (editModal && editForm) {
        // Отваряне и попълване на данните
        document.querySelectorAll('.btn-edit-review').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const rating = this.getAttribute('data-rating');
                const comment = this.getAttribute('data-comment');

                document.getElementById('edit_review_id').value = id;
                document.getElementById('edit_review_comment').value = comment;
                
                // Маркираме правилната звезда
                const starRadio = document.getElementById('es' + rating);
                if(starRadio) starRadio.checked = true;

                editModal.classList.add('show');
            });
        });

        // Затваряне
        const closeEdit = () => editModal.classList.remove('show');
        if(closeEditBtn) closeEditBtn.addEventListener('click', closeEdit);
        editModal.addEventListener('click', e => { if(e.target === editModal) closeEdit(); });

        // Изпращане на заявката за запазване
        editForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const submitBtn = this.querySelector('button[type="submit"]');
            const origText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ЗАПАЗВАНЕ...';
            submitBtn.disabled = true;

            const formData = new FormData(this);
            formData.append('action', 'edit');

            fetch('backend/action_reviews.php', {
                method: 'POST', body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    window.location.reload(); // Презареждаме, за да видим промяната веднага
                } else {
                    alert(data.message || 'Грешка при редакция.');
                    submitBtn.innerHTML = origText; submitBtn.disabled = false;
                }
            })
            .catch(err => {
                console.error('Грешка:', err);
                alert('Сървърна грешка. Моля, опитайте отново.');
                submitBtn.innerHTML = origText; submitBtn.disabled = false;
            });
        });
    }
// ==========================================
    // 5. ДОБАВЯНЕ В ТОРБИЧКАТА (С ПАМЕТ ПРИ F5 И ПРАВИЛНО ПРОЗОРЧЕ)
    // ==========================================
    const cartForm = document.getElementById('addToCartForm');
    const pIdInput = document.querySelector('input[name="product_id"]');
    const pId = pIdInput ? pIdInput.value : '0'; // Взимаме ID-то на продукта за паметта
    const noteArea = document.getElementById('customer_note');

    // Възстановяваме бележката, ако клиентът е натиснал F5
    if (noteArea) {
        const savedNote = sessionStorage.getItem('draft_note_' + pId);
        if (savedNote) noteArea.value = savedNote;
        
        // Записваме бележката в паметта при всяко натискане на клавиш
        noteArea.addEventListener('input', function() {
            sessionStorage.setItem('draft_note_' + pId, this.value);
        });
    }

    if (cartForm) {
        cartForm.addEventListener('submit', function(e) {
            e.preventDefault(); 
            
            const errorDiv = document.getElementById('cart-validation-msg');
            if (errorDiv) errorDiv.style.display = 'none';

            const requiredGroups = document.querySelectorAll('.material-group-section').length;
            const checkedRadios = document.querySelectorAll('.custom-radio-label input[type="radio"]:checked');
            const selectedMats = checkedRadios.length;
            const hasNote = noteArea && noteArea.value.trim() !== '';

            // ВАЛИДАЦИЯ
            if (requiredGroups > 0) {
                if (selectedMats === 0 && !hasNote) {
                    if(errorDiv) { errorDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> Моля, отправете запитване или изберете материали по ваш вкус и напишете Вашето изискване, ако имате такова!'; errorDiv.style.display = 'block'; }
                    if (noteArea) noteArea.focus();
                    return; 
                }
                if (selectedMats > 0 && selectedMats < requiredGroups) {
                    if(errorDiv) { errorDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> Моля, изберете опция за всички материали!'; errorDiv.style.display = 'block'; }
                    const matModal = document.getElementById('materialsModal');
                    if (matModal) { matModal.style.display = 'flex'; setTimeout(() => matModal.classList.add('show'), 10); document.body.style.overflow = 'hidden'; }
                    return; 
                }
            } else {
                if (!hasNote) {
                    if(errorDiv) { errorDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> Моля, отправете запитване!'; errorDiv.style.display = 'block'; }
                    if (noteArea) noteArea.focus();
                    return; 
                }
            }

            const formData = new FormData(this);
            formData.append('action', 'add');
            
            // Пращаме материалите към сървъра
            checkedRadios.forEach(r => {
                formData.append(`materials[${r.getAttribute('data-group')}]`, r.value);
            });
            
            const submitBtn = this.querySelector('.btn-add-cart');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ЗАРЕЖДАНЕ...';
            submitBtn.disabled = true;

            fetch('backend/action_cart.php', { method: 'POST', body: formData })
            .then(res => { if (!res.ok) throw new Error("Грешка сървър"); return res.json(); })
            .then(data => {
                submitBtn.innerHTML = originalText; submitBtn.disabled = false;
                if (data.status === 'success') {
                    const cnt = document.getElementById('header-cart-count');
                    const eur = document.getElementById('header-cart-eur');
                    const bgn = document.getElementById('header-cart-bgn');
                    if (cnt) cnt.innerText = data.new_count;
                    if (eur) eur.innerText = data.new_eur + ' €';
                    if (bgn) bgn.innerText = data.new_bgn + ' лв.';

                    // КРАСИВОТО ПРОЗОРЧЕ (САМО ПОПЪЛВАМЕ ДАННИТЕ)
                    const alertBox = document.getElementById('quick-cart-alert');
                    if (alertBox && data.alert_info) {
                        
                        // ЗАЩИТА СРЕЩУ СЧУПЕНИ СНИМКИ (Ако няма снимка, слагаме default)
                        const imgSrc = data.alert_info.image ? 'assets/img/products/' + data.alert_info.image : 'assets/img/default-placeholder.jpg';
                        document.getElementById('alert-product-img').src = imgSrc;
                        
                        document.getElementById('alert-product-name').innerText = data.alert_info.name;
                        document.getElementById('alert-product-price').innerText = data.alert_info.price + ' €';

                        // Показваме или крием значката за бройка (ако е > 1)
                        const qtyBadge = document.getElementById('alert-qty-badge');
                        const qtyAdded = formData.get('quantity') || 1;
                        if (qtyAdded > 1) {
                            qtyBadge.innerText = 'x' + qtyAdded;
                            qtyBadge.style.display = 'flex';
                        } else {
                            qtyBadge.style.display = 'none';
                        }

                        // Показваме прозореца с анимация
                        alertBox.classList.add('show');
                        setTimeout(() => { alertBox.classList.remove('show'); }, 6000);
                    }
                    
                    // ИЗЧИСТВАМЕ ПОЛЕТАТА И ПАМЕТТА
                    if (noteArea) noteArea.value = ''; 
                    document.querySelectorAll('.custom-radio-label input[type="radio"]').forEach(r => r.checked = false);
                    sessionStorage.removeItem('draft_note_' + pId);
                    sessionStorage.removeItem('draft_mats_' + pId);
                    if(typeof window.renderSelectedMaterials === 'function') window.renderSelectedMaterials(); 
                } else {
                    if(errorDiv) { errorDiv.innerHTML = `<i class="fas fa-exclamation-triangle"></i> ${data.message}`; errorDiv.style.display = 'block'; }
                }
            })
            .catch(err => { 
                console.error(err); submitBtn.innerHTML = originalText; submitBtn.disabled = false; 
                if(errorDiv) { errorDiv.innerHTML = '<i class="fas fa-wifi"></i> Проблем със сървъра. Опитайте отново.'; errorDiv.style.display = 'block'; }
            });
        });
    }

    // ==========================================
    // 7. МОДАЛ ЗА МАТЕРИАЛИ И ГЕНЕРИРАНЕ НА ТАГОВЕ
    // ==========================================
    const matModal = document.getElementById('materialsModal');
    const openMatBtn = document.getElementById('openMaterialsModal');
    const closeMatBtn = document.getElementById('closeMaterialsModal');
    const confirmMatBtn = document.getElementById('confirmMaterialsBtn');

    window.renderSelectedMaterials = function() {
        const selectedRadios = document.querySelectorAll('.custom-radio-label input[type="radio"]:checked');
        const container = document.getElementById('selected-materials-container');
        const hiddenContainer = document.getElementById('hidden-materials-inputs');

        if(!container || !hiddenContainer) return;

        container.innerHTML = ''; hiddenContainer.innerHTML = '';

        if (selectedRadios.length > 0) {
            let sels = [];
            let checkedIds = []; // Пазим ID-тата за паметта

            selectedRadios.forEach(r => {
                const group = r.getAttribute('data-group');
                const val = r.value;
                sels.push(val);
                checkedIds.push(r.id);

                const tag = document.createElement('div');
                tag.className = 'material-tag';
                tag.innerHTML = `<span>${group}: <strong>${val}</strong></span> <i class="fas fa-times remove-mat" data-radio="${r.id}"></i>`;
                container.appendChild(tag);

                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = `materials[${group}]`;
                hidden.value = val;
                hiddenContainer.appendChild(hidden);
            });

            // ЗАПИСВАМЕ ИЗБРАНИТЕ МАТЕРИАЛИ В ПАМЕТТА ПРИ F5
            sessionStorage.setItem('draft_mats_' + pId, JSON.stringify(checkedIds));

            if(selectedRadios.length > 1) {
                 const clearBtn = document.createElement('button');
                 clearBtn.type = 'button'; 
                 clearBtn.className = 'clear-all-mats'; 
                 clearBtn.innerText = 'Изчисти всички';
                 clearBtn.onclick = () => {
                     document.querySelectorAll('.custom-radio-label input[type="radio"]').forEach(rad => rad.checked = false);
                     window.renderSelectedMaterials();
                 };
                 container.appendChild(clearBtn);
            }
            if (openMatBtn) {
                openMatBtn.innerHTML = `<i class="fas fa-check-circle"></i> ИЗБРАНИ: `;
                openMatBtn.style.background = 'var(--color-primary)'; openMatBtn.style.color = '#fff';
            }
        } else {
            // АКО ВСИЧКО Е ИЗЧИСТЕНО, МАХАМЕ ОТ ПАМЕТТА
            sessionStorage.removeItem('draft_mats_' + pId);

            if (openMatBtn) {
                openMatBtn.innerHTML = '<i class="fas fa-magic"></i> ИЗБЕРИ СВОИТЕ МАТЕРИАЛИ И ЦВЕТОВЕ';
                openMatBtn.style.background = ''; openMatBtn.style.color = '';
            }
        }
    };

    if (matModal && openMatBtn) {
        const closeModal = () => {
            matModal.classList.remove('show');
            setTimeout(() => { matModal.style.display = 'none'; document.body.style.overflow = 'auto'; }, 300);
        };

        openMatBtn.addEventListener('click', () => { 
            matModal.style.display = 'flex'; setTimeout(() => matModal.classList.add('show'), 10); 
            document.body.style.overflow = 'hidden'; 
        });
        
        if (closeMatBtn) closeMatBtn.addEventListener('click', closeModal);
        matModal.addEventListener('click', (e) => { if (e.target === matModal) closeModal(); });

        document.querySelectorAll('.mat-acc-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const item = this.parentElement; item.classList.toggle('active');
                const icon = this.querySelector('i');
                if (icon) icon.className = item.classList.contains('active') ? 'fas fa-chevron-up' : 'fas fa-chevron-down';
            });
        });

        if (confirmMatBtn) {
            confirmMatBtn.addEventListener('click', () => {
                window.renderSelectedMaterials();
                closeModal();
            });
        }

        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('remove-mat')) {
                const radioId = e.target.getAttribute('data-radio');
                const radio = document.getElementById(radioId);
                if (radio) radio.checked = false; 
                window.renderSelectedMaterials(); 
            }
        });

        // ВЪЗСТАНОВЯВАНЕ НА МАТЕРИАЛИТЕ ПРИ F5
        const savedMats = sessionStorage.getItem('draft_mats_' + pId);
        if (savedMats) {
            try {
                JSON.parse(savedMats).forEach(id => {
                    const r = document.getElementById(id);
                    if(r) r.checked = true;
                });
                // Изчакваме малко, за да се зареди HTML-ът, и рисуваме таговете
                setTimeout(window.renderSelectedMaterials, 100);
            } catch(e) {}
        }
    }
});