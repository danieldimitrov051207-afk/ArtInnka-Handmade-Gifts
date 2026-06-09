document.addEventListener('DOMContentLoaded', () => {
    const sections = document.querySelectorAll('.policy-section');
    const navLinks = document.querySelectorAll('.policy-sidebar ul li a');
    const sidebar = document.querySelector('.policy-sidebar');
    
    let isClickScrolling = false; 

    // 1. ПРИ КЛИКАНЕ НА ЛИНК
    navLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            isClickScrolling = true;
            
            navLinks.forEach(nav => nav.classList.remove('active'));
            link.classList.add('active');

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
                const activeLink = document.querySelector(`.policy-sidebar ul li a[href="#${id}"]`);
                
                if (activeLink) {
                    activeLink.classList.add('active');

                    sidebar.scrollTo({
                        top: activeLink.offsetTop - (sidebar.clientHeight / 2) + (activeLink.clientHeight / 2),
                        behavior: 'smooth'
                    });
                }
            }
        });
    }, observerOptions);

    sections.forEach(section => {
        observer.observe(section);
    });
});