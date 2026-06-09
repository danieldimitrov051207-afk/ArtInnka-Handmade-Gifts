<?php
require_once 'includes/db_connect.php';
include 'includes/header.php';
?>
<link rel="stylesheet" href="assets/css/pages/stones.css?v=<?= time() ?>">

<?php
// ==========================================
// 1. МАСИВИ С ИНФОРМАЦИЯ И СПЕЦИФИЧНИ ЦВЕТОВЕ
// ==========================================
$zodiacs = [
    'Овен' => 'Аметист, Бял тюркоаз, карнеол, червен яспис, розов кварц, авантюрин, тюркоаз',
    'Телец' => 'Лазурит, розов кварц, Бял тюркоаз, родонит, цитрин, тигрово око, тюркоаз, авантюрин',
    'Близнаци' => 'Бял тюркоаз, Цитрин, авантюрин, тюркоаз, родонит, ахат',
    'Рак' => 'Аметист, карнеол, Бял тюркоаз, лазурит, авантюрин',
    'Лъв' => 'Цитрин, ахат, авантюрин, Бял тюркоаз, карнеол',
    'Дева' => 'Лазурит, Бял тюркоаз, аметист, цитрин, карнеол, авантюрин',
    'Везни' => 'Розов кварц, аметист, авантюрин, Бял тюркоаз, лазурит, родонит',
    'Скорпион' => 'Червен яспис, тюркоаз, лазурит, цитрин, Бял тюркоаз, карнеол',
    'Стрелец' => 'Тюркоаз, лазурит, Бял тюркоаз, розов кварц, аметист, авантюрин',
    'Козирог' => 'Тигрово око, червен яспис, Бял тюркоаз, лазурит, ахат',
    'Водолей' => 'Лазурит, тюркоаз, аметист, Бял тюркоаз, червен яспис',
    'Риби' => 'Аметист, Бял тюркоаз, тюркоаз, лазурит, ахат'
];

$stones = [
    [
        'id' => 'rose-quartz', 'name' => 'Розов кварц',
        'desc' => 'Камък на любовта, носи щастие, радост и спокойствие. Поставен до леглото освобождава от негативни емоции докато спите, облекчава стреса и безпокойството, увеличава творческите възможности. Помага при бременност и за плодовитост. Лекува сърцето.',
        'zodiac' => 'Телец, Овен, Везни, Стрелец', 'chakra' => 'Четвърта чакра - Сърдечна',
        'img' => 'assets/img/layout/rose-quartz.jpg', 'color' => '#ee7ab0' 
    ],
    [
        'id' => 'amethyst', 'name' => 'Аметист',
        'desc' => 'Камък на душата, зарежда с благородство, любов, укрепва паметта и нервната система. Помага при безплодие и простуди. Блокира пороците, балансира всички чакри. Поставен до възглавницата ще ви избави от безсъние, развива интуицията.',
        'zodiac' => 'Овен, Риби, Рак, Дева, Везни, Водолей, Стрелец', 'chakra' => 'Седма чакра - Върха на главата',
        'img' => 'assets/img/layout/amethyst.jpg', 'color' => '#ba6ed1' 
    ],
    [
        'id' => 'lapis-lazuli', 'name' => 'Лазурит',
        'desc' => 'Камък на искреността и чистотата, помага за осъзнаването. Дарява енергия и чудодейни сили. Помага при проблеми с щитовидна жлеза, треска, проблеми с очи, уши, кожа, действа като успокоително средство. Работи за намиране на по-добра работа.',
        'zodiac' => 'Телец, Везни, Рак, Дева, Риби, Водолей, Козирог, Скорпион, Стрелец', 'chakra' => 'Пета чакра (Гърлена) и Трето око',
        'img' => 'assets/img/layout/lapis-lazuli.jpg', 'color' => '#1c7ab9' 
    ],
    [
        'id' => 'aventurine', 'name' => 'Авантюрин',
        'desc' => 'Камък за здраве и независимост. Стимулира хармонията, баланса и подтиква към приключения. Успокоява тревожност и страхове, носи силна лечебна енергия, въздейства върху хипофизата и очите, помага при мигрена.',
        'zodiac' => 'Овен, Рак, Стрелец, Лъв, Дева, Телец, Близнаци, Везни, Водолей', 'chakra' => 'Шеста и Седма чакра',
        'img' => 'assets/img/layout/aventurine.jpg', 'color' => '#1ec463' 
    ],
    [
        'id' => 'turquoise', 'name' => 'Тюркоаз',
        'desc' => 'Камък на щастието, подобрява комуникацията. Дава женска енергия, при главоболие, отговаря за дихателната система, работи за емоционален баланс, регенерация на клетките. Дава благополучие, защита, дълголетие и щастие.',
        'zodiac' => 'Стрелец, Риби, Скорпион, Водолей, Овен, Телец, Близнаци', 'chakra' => 'Пета чакра - Гърлена',
        'img' => 'assets/img/layout/turquoise.jpg', 'color' => '#12b392' 
    ],
    [
        'id' => 'white-turquoise', 'name' => 'Бял тюркоаз',
        'desc' => 'Носи щастие, любов, доброта, вътрешен мир, самочувствие. Помага при кожни проблеми, стабилизира работата на вътрешните органи. Помага срещу нещастия, пази човек далеч от дома.',
        'zodiac' => 'Работи при всички зодии', 'chakra' => 'Седма чакра, балансира всички чакри',
        'img' => 'assets/img/layout/white-turquoise.jpg', 'color' => '#9dabac' 
    ],
    [
        'id' => 'citrine', 'name' => 'Цитрин',
        'desc' => 'Кристал на изобилието, привлича богатство на всички нива. Работи за успех в бизнеса и образованието, развива интелектуалните възможности. Помага при язва, проблеми с храносмилането, за детокс. Защитава аурата.',
        'zodiac' => 'Близнаци, Лъв, Дева, Телец, Скорпион', 'chakra' => 'Трета чакра',
        'img' => 'assets/img/layout/citrine.jpg', 'color' => '#e9c120' 
    ],
    [
        'id' => 'tiger-eye', 'name' => 'Тигрово око',
        'desc' => 'Камък на късмета. Разбулва истината във всяка ситуация. Балансира емоциите, носи ясни прозрения, помага на храносмилателната система. Бори негативни сили, носи защита и разсейва страхове.',
        'zodiac' => 'Везни, Телец, Козирог, Водолей, Лъв', 'chakra' => 'Трета чакра',
        'img' => 'assets/img/layout/tiger-eye.jpg', 'color' => '#773f19' 
    ],
    [
        'id' => 'carnelian', 'name' => 'Карнеол',
        'desc' => 'Камък за самоусъвършенстване, за енергия и за вярност, против завист и гняв. Отговаря за имунната система, женски камък. Против възпалителни заболявания, главоболия, пази нервната система.',
        'zodiac' => 'Овен, Рак, Лъв, Дева, Скорпион', 'chakra' => 'Първа чакра',
        'img' => 'assets/img/layout/carnelian.jpg', 'color' => '#e65022' 
    ],
    [
        'id' => 'red-jasper', 'name' => 'Червен яспис',
        'desc' => 'За смелост, мъдрост и решителност. Дава енергия на физическото тяло и хармонизира астралното. Пази и стимулира любовта. Помага на работата на жлъчка, черен дроб, при стомашно-чревни проблеми.',
        'zodiac' => 'Скорпион, Водолей, Козирог, Овен', 'chakra' => 'Втора чакра',
        'img' => 'assets/img/layout/red-jasper.jpg', 'color' => '#ec2719' 
    ],
    [
        'id' => 'agate', 'name' => 'Ахат',
        'desc' => 'Камък, който повишава енергията, предпазва от стрес и негативизъм. Повишава смелостта и увереността. Облекчава главоболие и мускулно напрежение. Бори страховете, като повишава самочувствието.',
        'zodiac' => 'Действа на всички зодии', 'chakra' => 'Сърдечна чакра',
        'img' => 'assets/img/layout/agate.jpg', 'color' => '#a15f40' 
    ],
    [
        'id' => 'rhodonite', 'name' => 'Родонит',
        'desc' => 'Носител на любовта, балансира емоциите, подрежда мислите. Помага при шок и травма. Контролира нрава и успокоява. Съдейства при детска ревност. Дава емоционално изцеление и душевен мир.',
        'zodiac' => 'Телец, Овен, Стрелец, Везни, Близнаци, Рак', 'chakra' => 'Сърдечна чакра',
        'img' => 'assets/img/layout/rhodonite.jpg', 'color' => '#be3a68' 
    ]
];

$fairies = [
    [
        'id' => 'fairy-protector', 'name' => 'Самодива ЗАЩИТНИЦА',
        'desc' => 'С билки за здраве и силен имунитет. Предпазва дома и близките.', 'herbs' => 'Плод шипка, мащерка, маточина',
        'img' => 'assets/img/layout/fairy-protector.jpg', 'color' => '#e74c3c' 
    ],
    [
        'id' => 'fairy-smart', 'name' => 'Самодива УМНИЦА',
        'desc' => 'С билки за памет, концентрация, подпомагане на умствената дейност.', 'herbs' => 'Розмарин, мента, листа глог',
        'img' => 'assets/img/layout/fairy-smart.jpg', 'color' => '#3498db'
    ],
    [
        'id' => 'fairy-radiant', 'name' => 'Самодива ЛЪЧЕЗАРНА',
        'desc' => 'С билки за успокоение, подобряване на съня, намаляване на стреса.', 'herbs' => 'Лавандула, лайка, маточина',
        'img' => 'assets/img/layout/fairy-radiant.jpg', 'color' => '#9b59b6'
    ],
    [
        'id' => 'fairy-beauty', 'name' => 'Самодива ХУБАВИЦА',
        'desc' => 'С билки за красота, сияйна кожа, здрава коса, цялостен детокс.', 'herbs' => 'Зелен чай, листа коприва, мента',
        'img' => 'assets/img/layout/fairy-beauty.jpg', 'color' => '#2ecc71'
    ],
    [
        'id' => 'fairy-wild', 'name' => 'Самодива ЛУДЕТИНА',
        'desc' => 'Създадена специално с билки за поддържане на женското здраве.', 'herbs' => 'Бял равнец, невен, листа смокиня',
        'img' => 'assets/img/layout/fairy-wild.jpg', 'color' => '#D2691E'
    ]
];
?>

<div class="stones-hero" style="background-image: url('assets/img/layout/banner-stones.jpg');">
    <div class="stones-hero-overlay"></div> 
    
    <div class="container relative-z text-center">
        <h1 class="stones-main-title">Енциклопедия на вдъхновението</h1>
        <p class="stones-sub-title">Открий тайната сила на природата</p>
    </div>
</div>
<div class="breadcrumbs-wrapper">
    <nav class="site-breadcrumbs">
        <a href="index.php"><i class="fas fa-home"></i> Начало</a>
        <i class="fas fa-chevron-right separator"></i>
        <span class="current">Енергийни сърца и самодиви с билки</span>
    </nav>
</div>
<div class="stones-page-wrapper">
    <div class="container max-w-1500 page-layout">
        
        <main class="main-content">
            <aside class="right-sidebar">
                <nav class="sticky-tabs-nav">
                    <ul>
                        <li>
                            <a href="#zodiac-section" class="tab-link">
                                <div class="icon-wrap"><i class="fas fa-star"></i></div>
                                <span class="vertical-text">Зодии</span>
                            </a>
                        </li>
                        <li>
                            <a href="#stones-section" class="tab-link">
                                <div class="icon-wrap"><i class="fas fa-gem"></i></div>
                                <span class="vertical-text">Камъни</span>
                            </a>
                        </li>
                        <li>
                            <a href="#fairies-section" class="tab-link">
                                <div class="icon-wrap"><i class="fas fa-leaf"></i></div>
                                <span class="vertical-text">Самодиви</span>
                            </a>
                        </li>
                    </ul>
                </nav>
            </aside>
            
            <!-- Опаковаме Зодиите -->
            <div class="observe-section" id="zodiac-section">
                <div class="stones-section-title">
                    <h2>Кой камък е за моята зодия?</h2>
                    <div class="title-line" style="background: var(--color-primary);"></div>
                </div>
                
                <div class="zodiac-grid">
                    <?php foreach($zodiacs as $sign => $stonesList): ?>
                        <div class="zodiac-card">
                            <h3><?= $sign ?></h3>
                            <p><?= $stonesList ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <hr class="stones-divider">

            <!-- Опаковаме Камъните -->
            <div class="observe-section" id="stones-section">
                <div class="stones-section-title">
                    <h2>Магията на Енергийните Камъни</h2>
                    <div class="title-line" style="background: var(--color-secondary);"></div>
                </div>

                <div class="marquee-container stones-marquee">
                    <div class="marquee-track">
                        <?php foreach($stones as $s): ?>
                            <a href="#<?= $s['id'] ?>" class="nav-card" style="--item-color: <?= $s['color'] ?>" draggable="false">
                                <div class="nav-img-box"><img src="<?= $s['img'] ?>" alt="<?= $s['name'] ?>" onerror="this.style.opacity='0'" draggable="false"></div>
                                <span><?= $s['name'] ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="stones-list-container">
                    <?php foreach($stones as $stone): ?>
                        <div class="stones-row" id="<?= $stone['id'] ?>" style="--accent: <?= $stone['color'] ?>">
                            <div class="stones-image">
                                <div class="glow-effect"></div>
                                <img src="<?= $stone['img'] ?>" alt="<?= $stone['name'] ?>" onerror="this.style.opacity='0'">
                            </div>
                            <div class="stones-text">
                                <h3 class="item-title"><?= $stone['name'] ?></h3>
                                <p class="item-desc"><?= $stone['desc'] ?></p>
                                
                                <div class="item-props">
                                    <div class="prop-box">
                                        <i class="fas fa-star"></i>
                                        <div>
                                            <strong>Зодии:</strong>
                                            <span><?= $stone['zodiac'] ?></span>
                                        </div>
                                    </div>
                                    <div class="prop-box">
                                        <i class="fas fa-om"></i>
                                        <div>
                                            <strong>Чакра:</strong>
                                            <span><?= $stone['chakra'] ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <hr class="stones-divider">

            <!-- Опаковаме Самодивите -->
            <div class="observe-section" id="fairies-section">
                <div class="stones-section-title">
                    <h2>Самодиви с Лечебни Билки</h2>
                    <div class="title-line" style="background: var(--color-accent);"></div>
                </div>

                <div class="marquee-container fairies-marquee">
                    <div class="marquee-track fairy-track">
                        <?php foreach($fairies as $f): ?>
                            <a href="#<?= $f['id'] ?>" class="nav-card fairy-nav-card" style="--item-color: <?= $f['color'] ?>" draggable="false">
                                <div class="nav-img-box"><img src="<?= $f['img'] ?>" alt="<?= $f['name'] ?>" onerror="this.style.opacity='0'" draggable="false"></div>
                                <span><?= $f['name'] ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="fairies-list-container">
                    <?php foreach($fairies as $fairy): ?>
                        <div class="stones-row fairy-row" id="<?= $fairy['id'] ?>" style="--accent: <?= $fairy['color'] ?>">
                            <div class="stones-image">
                                <div class="glow-effect"></div>
                                <img src="<?= $fairy['img'] ?>" alt="<?= $fairy['name'] ?>" onerror="this.style.opacity='0'">
                            </div>
                            <div class="stones-text">
                                <h3 class="item-title"><?= $fairy['name'] ?></h3>
                                <p class="item-desc"><?= $fairy['desc'] ?></p>
                                
                                <div class="item-props">
                                    <div class="prop-box">
                                        <i class="fas fa-leaf"></i>
                                        <div>
                                            <strong>Съдържа билки:</strong>
                                            <span><?= $fairy['herbs'] ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

        </main>
    </div>
</div>

<script>
window.addEventListener('load', function() {
    
    // =========================================
    // 1. АКТИВНО МЕНЮ (СУПЕР ВЕРСИЯТА С INTERSECTION OBSERVER)
    // =========================================
    const navLinks = document.querySelectorAll('.tab-link');
    let isClickScrolling = false;

    // Спираме Observer-а временно, докато страницата плавно скролва след клик
    navLinks.forEach(link => {
        link.addEventListener('click', () => {
            isClickScrolling = true;
            navLinks.forEach(nav => nav.classList.remove('active'));
            link.classList.add('active');
            setTimeout(() => { isClickScrolling = false; }, 800);
        });
    });

    const observerOptions = {
        root: null,
        rootMargin: '-130px 0px -70% 0px', // Точно като в terms.js!
        threshold: 0
    };

    const observer = new IntersectionObserver((entries) => {
        if (isClickScrolling) return;

        entries.forEach(entry => {
            if (entry.isIntersecting) {
                navLinks.forEach(link => link.classList.remove('active'));
                const id = entry.target.getAttribute('id');
                const activeLink = document.querySelector(`.tab-link[href="#${id}"]`);
                if (activeLink) {
                    activeLink.classList.add('active');
                }
            }
        });
    }, observerOptions);

    // Наблюдаваме ЦЕЛИТЕ секции, а не само заглавията им
    document.querySelectorAll('.observe-section').forEach(sec => {
        observer.observe(sec);
    });

    // Изчистване на менюто, ако сме най-отгоре на банера
    window.addEventListener('scroll', () => {
        if (window.scrollY < 200) {
            navLinks.forEach(link => link.classList.remove('active'));
        }
    });


    // =========================================
    // 2. БЕЗКРАЙНИ БАНЕРИ (ТОП ВЕРСИЯТА ОТ ПРЕДИШНИЯ ПЪТ)
    // =========================================
    const marquees = document.querySelectorAll('.marquee-container');
    
    marquees.forEach(container => {
        const track = container.querySelector('.marquee-track');
        const itemsHTML = track.innerHTML;
        
        // Разножаваме ги 5 пъти
        track.innerHTML = itemsHTML.repeat(5);

        let isDown = false;
        let isDragging = false;
        let startX = 0;
        let currentX = 0;
        
        const speed = container.classList.contains('fairies-marquee') ? 0.4 : 0.8;
        const halfWidth = track.scrollWidth / 2;

        function animate() {
            if (!isDown) {
                currentX -= speed;
            }
            if (currentX > 0) {
                currentX -= halfWidth;
            } else if (currentX <= -halfWidth) {
                currentX += halfWidth;
            }
            track.style.transform = `translateX(${currentX}px)`;
            requestAnimationFrame(animate);
        }
        requestAnimationFrame(animate);

        container.addEventListener('mousedown', (e) => {
            isDown = true; isDragging = false;
            container.style.cursor = 'grabbing';
            startX = e.pageX - currentX;
        });
        window.addEventListener('mouseup', () => { 
            isDown = false; container.style.cursor = 'grab'; 
        });
        container.addEventListener('mousemove', (e) => {
            if (!isDown) return;
            e.preventDefault();
            const newX = e.pageX - startX;
            if (Math.abs(newX - currentX) > 5) isDragging = true;
            currentX = newX;
        });

        container.addEventListener('touchstart', (e) => {
            isDown = true; isDragging = false;
            startX = e.touches[0].pageX - currentX;
        }, {passive: true});
        window.addEventListener('touchend', () => { isDown = false; });
        container.addEventListener('touchmove', (e) => {
            if (!isDown) return;
            const newX = e.touches[0].pageX - startX;
            if (Math.abs(newX - currentX) > 5) isDragging = true;
            currentX = newX;
        }, {passive: true});

        container.querySelectorAll('a').forEach(link => {
            link.addEventListener('dragstart', e => e.preventDefault());
            link.addEventListener('click', e => {
                if (isDragging) {
                    e.preventDefault();
                    e.stopPropagation();
                }
            });
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?>