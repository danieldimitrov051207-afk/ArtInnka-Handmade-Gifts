document.addEventListener('DOMContentLoaded', function() {
    const slides = document.querySelectorAll('.hero-slide');
    const prevBtn = document.querySelector('.slider-arrow.prev');
    const nextBtn = document.querySelector('.slider-arrow.next');
    const sliderContainer = document.querySelector('.hero-slider-container'); // Взимаме целия контейнер
    
    let currentSlide = 0;
    const totalSlides = slides.length;

    if (totalSlides === 0) return;

    // Функция за показване на слайд
    function showSlide(index) {
        // Махаме active от всички
        slides.forEach(slide => slide.classList.remove('active'));
        
        // Изчисляваме правилния индекс
        currentSlide = (index + totalSlides) % totalSlides;
        
        // Слагаме active на новия
        slides[currentSlide].classList.add('active');
    }

    // Бутони (ако са видими на десктоп)
    if(nextBtn) {
        nextBtn.addEventListener('click', () => showSlide(currentSlide + 1));
    }
    if(prevBtn) {
        prevBtn.addEventListener('click', () => showSlide(currentSlide - 1));
    }

    // --- ЛОГИКА ЗА ПЛЪЗГАНЕ (SWIPE) ЗА МОБИЛНИ УСТРОЙСТВА ---
    let touchStartX = 0;
    let touchEndX = 0;

    if (sliderContainer) {
        // Засичаме къде потребителят поставя пръста си
        sliderContainer.addEventListener('touchstart', e => {
            touchStartX = e.changedTouches[0].screenX;
        }, {passive: true});

        // Засичаме къде вдига пръста си
        sliderContainer.addEventListener('touchend', e => {
            touchEndX = e.changedTouches[0].screenX;
            handleSwipe();
        }, {passive: true});
    }

    function handleSwipe() {
        const swipeThreshold = 50; // Минимално разстояние за отчитане на плъзгане
        if (touchEndX < touchStartX - swipeThreshold) {
            showSlide(currentSlide + 1); // Плъзгане наляво -> следващ слайд
        }
        if (touchEndX > touchStartX + swipeThreshold) {
            showSlide(currentSlide - 1); // Плъзгане надясно -> предишен слайд
        }
    }

    // Автоматично въртене
    let slideInterval = setInterval(() => {
        showSlide(currentSlide + 1);
    }, 7500);

    // Пауза на автоматичното въртене при докосване (опционално, за по-добро преживяване)
    if (sliderContainer) {
        sliderContainer.addEventListener('touchstart', () => clearInterval(slideInterval), {passive: true});
        sliderContainer.addEventListener('touchend', () => {
            slideInterval = setInterval(() => { showSlide(currentSlide + 1); }, 7500);
        }, {passive: true});
    }
});