document.addEventListener('DOMContentLoaded', () => {
    const sections = document.querySelectorAll('.legal-section');
    const navLinks = document.querySelectorAll('.legal-sidebar ul li a');
    const sidebar = document.querySelector('.legal-sidebar'); // Взимаме самото странично меню
    
    let isClickScrolling = false; 

    // 1. ПРИ КЛИКАНЕ НА ЛИНК
    navLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            isClickScrolling = true;
            
            navLinks.forEach(nav => nav.classList.remove('active'));
            link.classList.add('active');

            // Автоматично центрираме линка в менюто дори при клик
            sidebar.scrollTo({
                top: link.offsetTop - (sidebar.clientHeight / 2) + (link.clientHeight / 2),
                behavior: 'smooth'
            });

            setTimeout(() => {
                isClickScrolling = false;
            }, 800);
        });
    });

    // 2. НАСТРОЙКИ ЗА ЗАСИЧАНЕ
    const observerOptions = {
        root: null,
        rootMargin: '-130px 0px -70% 0px', 
        threshold: 0
    };

    // 3. НАБЛЮДАТЕЛЯТ
    const observer = new IntersectionObserver((entries) => {
        if (isClickScrolling) return; 

        entries.forEach(entry => {
            if (entry.isIntersecting) {
                navLinks.forEach(link => link.classList.remove('active'));
                
                const id = entry.target.getAttribute('id');
                const activeLink = document.querySelector(`.legal-sidebar ul li a[href="#${id}"]`);
                
                if (activeLink) {
                    activeLink.classList.add('active');

                    // ЗЛАТНАТА МАГИЯ: Автоматично скролване на страничното меню!
                    // Пресмятаме точно къде да скролне, за да е активният линк в центъра
                    sidebar.scrollTo({
                        top: activeLink.offsetTop - (sidebar.clientHeight / 2) + (activeLink.clientHeight / 2),
                        behavior: 'smooth'
                    });
                }
            }
        });
    }, observerOptions);

    // Закачаме наблюдателя за секциите
    sections.forEach(section => {
        observer.observe(section);
    });
});