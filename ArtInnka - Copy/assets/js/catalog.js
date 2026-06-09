// =====================================
// 0. АВТОМАТИЧНО ВЪЗСТАНОВЯВАНЕ НА ПРОГРЕСА (СМАРТ КАТАЛОГ)
// =====================================
const currentQuery = window.location.search;

// Ако в URL-а има филтри (напр. ?search=...&price=...), ги ЗАПАЗВАМЕ в паметта
if (currentQuery.length > 1) {
    sessionStorage.setItem('savedCatalogState', currentQuery);
} 
// Ако URL-ът е чист (потребителят е цъкнал просто "Каталог" от главното меню),
// ПРОВЕРЯВАМЕ дали имаме запазен прогрес. Ако да - автоматично го връщаме там!
else if (currentQuery === '' || currentQuery === '?') {
    const savedState = sessionStorage.getItem('savedCatalogState');
    if (savedState) {
        window.location.replace('catalog.php' + savedState);
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('filter-form');

    // 1. АВТОМАТИЧНО ИЗПРАЩАНЕ
    document.querySelectorAll('.auto-submit-select').forEach(el => {
        el.addEventListener('change', () => {
            document.getElementById('page-input').value = 1; 
            if(el.name) {
                let hiddenInput = document.querySelector('input[name="' + el.name + '"]');
                if(!hiddenInput) {
                    hiddenInput = document.createElement('input');
                    hiddenInput.type = 'hidden';
                    hiddenInput.name = el.name;
                    form.appendChild(hiddenInput);
                }
                hiddenInput.value = el.value;
            }
            form.submit();
        });
    });

    // 2. ЖЕЛЯЗНАТА ЛОГИКА ЗА МАРКИРАНЕ НА КАТЕГОРИИ 
    document.querySelectorAll('.hidden-cb').forEach(cb => {
        cb.addEventListener('change', function(e) {
            let isMain = this.classList.contains('main-cat-cb');
            let isSub = this.classList.contains('sub-cat-cb');
            let parentItem = this.closest('.cat-item');

            if (isMain && this.checked) {
                let subMenu = parentItem.querySelector('.sub-menu');
                if (subMenu) {
                    subMenu.querySelectorAll('.sub-cat-cb').forEach(subCb => subCb.checked = false);
                    if (subMenu.classList.contains('open')) {
                        subMenu.classList.remove('open');
                        let toggleBtn = parentItem.querySelector('.toggle-sub-btn');
                        if (toggleBtn) toggleBtn.classList.remove('open');
                        
                        let openMenus = JSON.parse(sessionStorage.getItem('openMenus') || '[]');
                        openMenus = openMenus.filter(id => id !== subMenu.id);
                        sessionStorage.setItem('openMenus', JSON.stringify(openMenus));
                    }
                }
            } 
            else if (isSub && this.checked) {
                let subMenu = this.closest('.sub-menu');
                let mainParentItem = subMenu.closest('.cat-item');
                let mainCb = mainParentItem.querySelector('.main-cat-cb');

                if (mainCb) mainCb.checked = false;

                let allSubs = Array.from(subMenu.querySelectorAll('.sub-cat-cb'));
                let allChecked = allSubs.every(sub => sub.checked);

                if (allChecked) {
                    allSubs.forEach(sub => sub.checked = false);
                    if (mainCb) mainCb.checked = true;
                }
                
                let subMenuId = subMenu.id;
                let openMenus = JSON.parse(sessionStorage.getItem('openMenus') || '[]');
                if (!openMenus.includes(subMenuId)) {
                    openMenus.push(subMenuId);
                    sessionStorage.setItem('openMenus', JSON.stringify(openMenus));
                }
            }

            document.getElementById('page-input').value = 1; 
            form.submit();
        });
    });

    // 3. СЛАЙДЪР ЦЕНА 
    const rangeMin = document.getElementById('range-min');
    const rangeMax = document.getElementById('range-max');
    const inputMin = document.getElementById('input-min');
    const inputMax = document.getElementById('input-max');
    const track = document.getElementById('slider-track');

    function syncSliderToInputs() {
        if(!rangeMin || !rangeMax) return;
        let minVal = parseInt(rangeMin.value, 10);
        let maxVal = parseInt(rangeMax.value, 10);
        let absoluteMax = parseInt(rangeMax.max, 10) || 100;

        if(minVal > maxVal) { let tmp = minVal; minVal = maxVal; maxVal = tmp; rangeMin.value = minVal; rangeMax.value = maxVal; }
        if(inputMin) inputMin.value = minVal;
        if(inputMax) inputMax.value = maxVal;

        if(track) { track.style.left = (minVal / absoluteMax * 100) + "%"; track.style.width = ((maxVal - minVal) / absoluteMax * 100) + "%"; }
    }

    function syncInputsToSlider() {
        if(!inputMin || !inputMax) return;
        let minVal = parseInt(inputMin.value, 10) || 0;
        let maxVal = parseInt(inputMax.value, 10) || parseInt(rangeMax.max, 10);
        let absoluteMax = parseInt(rangeMax.max, 10) || 100;

        if(minVal < 0) minVal = 0;
        if(maxVal > absoluteMax) maxVal = absoluteMax;
        if(minVal > maxVal) minVal = maxVal;

        rangeMin.value = minVal; rangeMax.value = maxVal;
        inputMin.value = minVal; inputMax.value = maxVal;
        syncSliderToInputs();
    }

    if(rangeMin && rangeMax && inputMin && inputMax) {
        syncSliderToInputs(); 
        rangeMin.addEventListener('input', syncSliderToInputs);
        rangeMax.addEventListener('input', syncSliderToInputs);
        rangeMin.addEventListener('change', () => { document.getElementById('page-input').value = 1; form.submit(); });
        rangeMax.addEventListener('change', () => { document.getElementById('page-input').value = 1; form.submit(); });

        if(inputMin) inputMin.addEventListener('change', () => { syncInputsToSlider(); document.getElementById('page-input').value = 1; form.submit(); });
        if(inputMax) inputMax.addEventListener('change', () => { syncInputsToSlider(); document.getElementById('page-input').value = 1; form.submit(); });
    }

    // 4. ТЪРСАЧКА
    window.applySearch = function(val) {
        document.querySelector('input[name="search"]').value = val;
        document.getElementById('page-input').value = 1;
        form.submit();
    };

    window.changeParam = function(param, val) {
        let input = document.querySelector(`input[name="${param}"]`) || Object.assign(document.createElement('input'), {type:'hidden', name:param});
        if(!input.parentElement) form.appendChild(input);
        input.value = val;
        document.getElementById('page-input').value = 1;
        form.submit();
    };

    window.goToPage = function(pageNum) {
        document.getElementById('page-input').value = pageNum;
        form.submit();
    };

    // 5. ИЗЧИСТВАНЕ НА ФИЛТРИ
    window.clearFilter = function(type, val = '') {
        if (type === 'all') {
            sessionStorage.removeItem('savedCatalogState');
            sessionStorage.removeItem('openMenus'); 

            let searchInput = document.querySelector('input[name="search"]');
            if (searchInput) searchInput.value = '';
            
            document.querySelectorAll('.hidden-cb').forEach(cb => cb.checked = false);
            
            if(rangeMin) { rangeMin.value = 0; syncSliderToInputs(); }
            if(rangeMax) { rangeMax.value = rangeMax.max; syncSliderToInputs(); }
            
            let hiddenSort = document.querySelector('input[name="sort"]');
            if (hiddenSort) hiddenSort.value = 'newest';
            
        } else if (type === 'search') {
            document.querySelector('input[name="search"]').value = '';
        } else if (type === 'price') {
            if(rangeMin) rangeMin.value = 0; 
            if(rangeMax) rangeMax.value = rangeMax.max;
        } else if (type === 'cat') {
            document.querySelectorAll(`input[value="${val}"]`).forEach(cb => cb.checked = false);
        }
        document.getElementById('page-input').value = 1;
        form.submit();
    };

    // ==========================================
    // 6. МОДАЛ БЪРЗ ПРЕГЛЕД (СЪС ЗВЕЗДИ И ЗУУМ)
    // ==========================================
    const modal = document.getElementById('quickview-modal');
    const qvImg = document.getElementById('qv-img-target');
    const qvZoomFrame = document.getElementById('qv-zoom-frame'); // Рамката за зуум
    
    document.querySelectorAll('.quickview-trigger').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault(); 
            qvImg.src = this.dataset.img;
            document.getElementById('qv-title-target').textContent = this.dataset.name;
            document.getElementById('qv-cat-target').textContent = this.dataset.cat;
            document.getElementById('qv-eur-target').textContent = this.dataset.eur + ' €';
            
            const bgnTarget = document.getElementById('qv-bgn-target');
            if(bgnTarget) bgnTarget.textContent = this.dataset.bgn + ' лв.';
            
            const descTarget = document.getElementById('qv-desc-target');
            if(descTarget) descTarget.textContent = this.dataset.desc;

            document.getElementById('qv-link-target').href = 'product.php?id=' + this.dataset.id;
            
            // ЗВЕЗДИ И РЕВЮТА ОТ БАЗАТА ДАННИ
            const rating = parseFloat(this.dataset.rating) || 0;
            const reviewCount = parseInt(this.dataset.reviews) || 0;
            
            const starsInner = document.getElementById('qv-stars-inner');
            const reviewsCountText = document.getElementById('qv-reviews-count');
            
            if(starsInner) starsInner.style.width = `${(rating / 5) * 100}%`;
            if(reviewsCountText) reviewsCountText.textContent = `(${reviewCount} отзива)`;

            // Ресетваме зуума при ново отваряне
            qvImg.style.transformOrigin = 'center center';
            qvImg.style.transform = '';

            modal.classList.add('active');
            
            // Заключваме скрола на цялата страница
            document.body.style.overflow = 'hidden';
        });
    });

    // --- ЗУУМ ЛОГИКА ЗА БЪРЗИЯ ПРЕГЛЕД ---
    if (qvZoomFrame && qvImg) {
        // За Десктоп (Мишка)
        qvZoomFrame.addEventListener('mousemove', function(e) {
            const rect = qvZoomFrame.getBoundingClientRect();
            const x = ((e.clientX - rect.left) / rect.width) * 100;
            const y = ((e.clientY - rect.top) / rect.height) * 100;
            
            qvImg.style.transformOrigin = `${x}% ${y}%`;
            qvImg.style.transform = 'scale(2.5)';
        });

        qvZoomFrame.addEventListener('mouseleave', function() {
            qvImg.style.transformOrigin = 'center center';
            qvImg.style.transform = '';
        });

        // За Мобилен (Пръст)
        qvZoomFrame.addEventListener('touchstart', function(e) {
            const rect = qvZoomFrame.getBoundingClientRect();
            const touch = e.touches[0];
            let x = ((touch.clientX - rect.left) / rect.width) * 100;
            let y = ((touch.clientY - rect.top) / rect.height) * 100;
            
            x = Math.max(0, Math.min(100, x));
            y = Math.max(0, Math.min(100, y));

            qvImg.style.transformOrigin = `${x}% ${y}%`;
            qvImg.style.transform = 'scale(2.5)';
        }, { passive: true });

        qvZoomFrame.addEventListener('touchmove', function(e) {
            e.preventDefault(); // Спира скрола на модала
            
            const rect = qvZoomFrame.getBoundingClientRect();
            const touch = e.touches[0];
            let x = ((touch.clientX - rect.left) / rect.width) * 100;
            let y = ((touch.clientY - rect.top) / rect.height) * 100;
            
            x = Math.max(0, Math.min(100, x));
            y = Math.max(0, Math.min(100, y));

            qvImg.style.transformOrigin = `${x}% ${y}%`;
            qvImg.style.transform = 'scale(2.5)';
        }, { passive: false });

        qvZoomFrame.addEventListener('touchend', function() {
            qvImg.style.transformOrigin = 'center center';
            qvImg.style.transform = ''; 
        });
    }

    window.closeQuickView = () => {
        modal.classList.remove('active');
        document.body.style.overflow = 'auto'; // Отключваме скрола на сайта
    };
    
    const closeBtn = document.querySelector('.modal-close');
    if(closeBtn) closeBtn.addEventListener('click', closeQuickView);
    window.addEventListener('click', (e) => { if (e.target === modal) closeQuickView(); });
});