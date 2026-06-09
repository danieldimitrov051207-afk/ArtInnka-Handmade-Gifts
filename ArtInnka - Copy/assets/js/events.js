document.addEventListener('DOMContentLoaded', function() {
    const container = document.getElementById('timelineContainer');
    const timelineLine = document.getElementById('timelineLine');
    const movingDot = document.getElementById('movingDot');
    const startMarker = document.getElementById('startMarker');
    const endMarker = document.getElementById('endMarker');
    
    const upcomingCards = document.querySelectorAll('.upcoming-event');
    
    if (!container || !movingDot) return;

    // Глобална функция за цвят, за да си я ползваме навсякъде
    function getGradientColor(percent) {
        const c1 = [0, 139, 139];   // Тюркоаз (0%)
        const c2 = [147, 112, 219]; // Лилаво (50%)
        const c3 = [210, 105, 30];  // Оранжево (100%)
        let r, g, b;

        if (percent <= 0.5) {
            let p = percent * 2;
            r = Math.round(c1[0] + (c2[0] - c1[0]) * p);
            g = Math.round(c1[1] + (c2[1] - c1[1]) * p);
            b = Math.round(c1[2] + (c2[2] - c1[2]) * p);
        } else {
            let p = (percent - 0.5) * 2;
            r = Math.round(c2[0] + (c3[0] - c2[0]) * p);
            g = Math.round(c2[1] + (c3[1] - c2[1]) * p);
            b = Math.round(c2[2] + (c3[2] - c2[2]) * p);
        }
        return `rgb(${r}, ${g}, ${b})`;
    }

    let cachedStartY = 0;

    // Изчислява позицията на НАЧАЛО, настройва прекъснатата лента и нейния DYNAMIC цвят
    function computeLayout() {
        const scrollY = window.scrollY;
        const containerRect = container.getBoundingClientRect();
        const containerTop = scrollY + containerRect.top;
        const containerHeight = containerRect.height;

        if (upcomingCards.length > 0) {
            const firstUpcoming = upcomingCards[0];
            const pastCards = document.querySelectorAll('.event-card-past');
            
            // Намирамекъде трябва да е средата
            if (pastCards.length > 0) {
                const lastPast = pastCards[pastCards.length - 1];
                const pastBottom = scrollY + lastPast.getBoundingClientRect().bottom - containerTop;
                const upcomingTop = scrollY + firstUpcoming.getBoundingClientRect().top - containerTop;
                cachedStartY = (pastBottom + upcomingTop) / 2;
            } else {
                cachedStartY = (scrollY + firstUpcoming.getBoundingClientRect().top) - containerTop - 60;
            }
        } else {
            // Ако всичко е минало, лентата е "слязла" до КРАЙ
            cachedStartY = containerHeight; 
        }

        // Позиционираме "НАЧАЛО" и лентата
        if (startMarker) startMarker.style.top = cachedStartY + 'px';
        if (timelineLine) timelineLine.style.top = cachedStartY + 'px';

        // === МАГИЯТА ЗА ЦВЕТА НА ПРЕКЪСНАТАТА ЛЕНТА ===
        
        // 1. Намираме какъв процент от ОБЩАТА височина са минали
        let globalStartPercent = cachedStartY / containerHeight;
        if (globalStartPercent < 0) globalStartPercent = 0;
        if (globalStartPercent > 1) globalStartPercent = 1;

        // 2. Вземаме точния цвят за този глобален процент (за надписа "НАЧАЛО")
        let startColor = getGradientColor(globalStartPercent);
        if (startMarker) {
            startMarker.style.setProperty('--marker-color', startColor);
        }

        // 3. Генерираме инлайн DYNAMIC градиент за самата лента, който СТАРТИРА от този цвят
        // Лилавото е на 50% глобално, Оранжевото е на 100% глобално.
        // CSS градиентът трябва да си направи математиката relative спрямо прекъснатата дължина.
        let dynamicGradient;
        if (globalStartPercent < 0.5) {
            // Ако стартираме ПРЕДИ лилавото (напр. старт на 20%)
            // Градиент: Стартов Цвят (на 20%) -> Лилаво (на 50%) -> Оранжево (на 100%)
            dynamicGradient = `linear-gradient(to bottom, ${startColor} 0%, var(--color-secondary) ${((0.5 - globalStartPercent) / (1 - globalStartPercent)) * 100}%, var(--color-accent) 100%)`;
        } else {
            // Ако стартираме СЛЕД лилавото (напр. старт на 70%)
            // Градиент: Стартов Цвят (на 70%) -> Оранжево (на 100%)
            dynamicGradient = `linear-gradient(to bottom, ${startColor} 0%, var(--color-accent) 100%)`;
        }
        
        if (timelineLine) {
            timelineLine.style.background = dynamicGradient;
        }
    }

    // Движението и логиката при всяко скролване (Математиката за точката остава Глобална, за да прелива през цялото)
    function updateTimeline() {
        const scrollY = window.scrollY;
        const viewportCenter = scrollY + (window.innerHeight / 2); 
        
        const containerRect = container.getBoundingClientRect();
        const containerTop = scrollY + containerRect.top;
        const containerHeight = containerRect.height;

        let dotY = viewportCenter - containerTop;

        // Лимитираме движението да е само между НАЧАЛО и КРАЙ
        if (dotY < cachedStartY) dotY = cachedStartY;
        if (dotY > containerHeight) dotY = containerHeight;

        movingDot.style.top = `${dotY}px`;

        // Математиката за точката: Тя винаги следи ГЛОБАЛНИЯ прогрес, за да прелива правилно
        let percent = dotY / containerHeight;
        if (percent < 0) percent = 0;
        if (percent > 1) percent = 1;
        movingDot.style.setProperty('--dot-color', getGradientColor(percent));

        // Активация на картите при преминаване на точката
        let isInsideCard = false;
        upcomingCards.forEach(card => {
            const rect = card.getBoundingClientRect();
            const cardTop = scrollY + rect.top - containerTop;
            const cardBottom = scrollY + rect.bottom - containerTop;

            if (dotY >= cardTop - 30 && dotY <= cardBottom + 30) {
                card.classList.add('is-active');
                isInsideCard = true;
            } else {
                card.classList.remove('is-active');
            }
        });

        if (isInsideCard) {
            movingDot.classList.add('filled');
        } else {
            movingDot.classList.remove('filled');
        }

        // Активация на маркер НАЧАЛО
        if (startMarker) {
            if (dotY <= cachedStartY + 15) {
                startMarker.classList.add('is-active');
            } else {
                startMarker.classList.remove('is-active');
            }
        }

        // Активация на маркер КРАЙ
        if (endMarker) {
            if (dotY >= containerHeight - 15) {
                endMarker.classList.add('is-active');
            } else {
                endMarker.classList.remove('is-active');
            }
        }
    }

    // Слушатели за събития
    window.addEventListener('resize', () => {
        computeLayout();
        updateTimeline();
    });
    
    // Първоначално стартиране (с леко забавяне, за да се заредят снимките и да намерим средата)
    setTimeout(() => {
        computeLayout();
        updateTimeline();
    }, 150);
    
    window.addEventListener('scroll', updateTimeline);
});