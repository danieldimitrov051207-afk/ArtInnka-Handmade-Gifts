document.addEventListener('DOMContentLoaded', () => {
    
    // --- Мобилно Меню Логика ---
    const menuToggle = document.getElementById('mobile-menu');
    const navMenu = document.querySelector('.nav-menu');

    if (menuToggle && navMenu) {
        menuToggle.addEventListener('click', () => {
            navMenu.classList.toggle('active');
            
            // Анимация на хамбургера (по желание може да добавим CSS клас за въртене)
            menuToggle.classList.toggle('is-active');
        });
    }

    // --- Обновяване на Количката (Placeholder) ---
    // Тази функция ще се вика, когато добавим логиката в cart.js
    // За сега просто показваме, че JS работи
    updateCartDisplay();
});

function updateCartDisplay() {
    // Тук по-късно ще четем от LocalStorage
    // Засега оставяме 0.00, както е в HTML-а
    console.log("Cart initialized.");
}