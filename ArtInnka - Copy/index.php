<?php 
require_once 'includes/db_connect.php';
include 'includes/header.php'; 
?>
<link rel="stylesheet" href="assets/css/pages/home.css?v=<?= time(); ?>">

<?php
// ==========================================
// 1. ДАННИ ЗА ГОЛЕМИЯ СЛАЙДЪР (13 Слайда - Камъни)
// ==========================================
$hero_slides = [
    [
        'title' => 'Ангели с Енергийни Сърца',
        'sub' => 'Магия и Закрила',
        'desc' => 'Ръчно изработени ангели пазители, съчетаващи изящно макраме със силата на естествените енергийни кристали.',
        'img' => 'assets/img/layout/banner-stones1.jpg', 
        'link_btn1_text' => 'Виж повече',
        'link_btn1_url' => 'stones.php',
        'link_btn2_text' => 'Разгледай в Каталога',
        'link_btn2_url' => 'catalog.php?cats[]=angels-stones'
    ],
    [
        'title' => 'Розов Кварц', 'sub' => 'Камък на любовта',
        'desc' => 'Носи щастие, радост и спокойствие. Облекчава стреса и лекува сърцето.',
        'img' => 'assets/img/layout/rose-quartz1.jpg', 'url' => 'stones.php#rose-quartz'
    ],
    [
        'title' => 'Аметист', 'sub' => 'Камък на душата',
        'desc' => 'Зарежда с благородство и любов. Избавя от безсъние и развива интуицията.',
        'img' => 'assets/img/layout/amethyst1.jpg', 'url' => 'stones.php#amethyst'
    ],
    [
        'title' => 'Лазурит', 'sub' => 'Искреност и чистота',
        'desc' => 'Дарява чудодейни сили и успокоява. Работи за намиране на по-добра работа.',
        'img' => 'assets/img/layout/lapis-lazuli1.jpg', 'url' => 'stones.php#lapis-lazuli'
    ],
    [
        'title' => 'Авантюрин', 'sub' => 'Здраве и независимост',
        'desc' => 'Стимулира хармонията и подтиква към приключения. Носи силна лечебна енергия.',
        'img' => 'assets/img/layout/aventurine1.jpg', 'url' => 'stones.php#aventurine'
    ],
    [
        'title' => 'Тюркоаз', 'sub' => 'Камък на щастието',
        'desc' => 'Дава женска енергия, благополучие, дълголетие и щастие в семейството.',
        'img' => 'assets/img/layout/turquoise1.jpg', 'url' => 'stones.php#turquoise'
    ],
    [
        'title' => 'Бял Тюркоаз', 'sub' => 'Вътрешен мир',
        'desc' => 'Носи любов и доброта. Пази човека, когато е далеч от дома.',
        'img' => 'assets/img/layout/white-turquoise1.jpg', 'url' => 'stones.php#white-turquoise'
    ],
    [
        'title' => 'Цитрин', 'sub' => 'Кристал на изобилието',
        'desc' => 'Привлича богатство и успех. Повишава личната мотивация и защитава аурата.',
        'img' => 'assets/img/layout/citrine1.jpg', 'url' => 'stones.php#citrine'
    ],
    [
        'title' => 'Тигрово Око', 'sub' => 'Камък на късмета',
        'desc' => 'Дава вътрешна сила, бори негативни сили и разсейва страховете.',
        'img' => 'assets/img/layout/tiger-eye1.jpg', 'url' => 'stones.php#tiger-eye'
    ],
    [
        'title' => 'Карнеол', 'sub' => 'Самоусъвършенстване',
        'desc' => 'Камък за енергия и вярност. Отговаря за имунната система и концентрацията.',
        'img' => 'assets/img/layout/carnelian1.jpg', 'url' => 'stones.php#carnelian'
    ],
    [
        'title' => 'Червен Яспис', 'sub' => 'Смелост и мъдрост',
        'desc' => 'Дава енергия на физическото тяло и пази любовта.',
        'img' => 'assets/img/layout/red-jasper1.jpg', 'url' => 'stones.php#red-jasper'
    ],
    [
        'title' => 'Ахат', 'sub' => 'Смелост и увереност',
        'desc' => 'Повишава енергията и предпазва от стрес. Облекчава мускулно напрежение.',
        'img' => 'assets/img/layout/agate1.jpg', 'url' => 'stones.php#agate'
    ],
    [
        'title' => 'Родонит', 'sub' => 'Носител на любовта',
        'desc' => 'Балансира емоциите и дава душевен мир. Помага при шок и травма.',
        'img' => 'assets/img/layout/rhodonite1.jpg', 'url' => 'stones.php#rhodonite'
    ]
];

// ==========================================
// 2. ДАННИ ЗА КАТЕГОРИИ (Новите категории)
// ==========================================
$featured_collections = [
    [
        'title' => 'Плетени Пана',
        'desc' => 'Преобразете всяка стена с бохемски уют. Ръчно изработени декорации, които вдъхват топлина и характер на вашия дом.',
        'img' => 'assets/img/products/IMG_20260327_133350.jpg', // Смени с точната снимка, ако е друга
        'link' => 'catalog.php?search=&cats%5B%5D=wall-panels',
        'btn_text' => 'Разгледай'
    ],
    [
        'title' => 'За Всяка Професия',
        'desc' => 'Търсите оригинален и личен подарък? Изненадайте любимия учител, лекар или творец с тематичен макраме сувенир.',
        'img' => 'assets/img/products/IMG_20260327_104524.jpg', // Увери се, че имаш такава снимка
        'link' => 'catalog.php?search=&cats%5B%5D=professions',
        'btn_text' => 'Разгледай'
    ],
    [
        'title' => 'Горски Феи',
        'desc' => 'Нежни и ефирни създания, вплетени с магия. Подарете усмивка и приказно настроение с нашите ръчно изработени феи.',
        'img' => 'assets/img/products/IMG_20260327_105859.jpg', // Увери се, че имаш такава снимка
        'link' => 'catalog.php?search=&cats%5B%5D=fairies',
        'btn_text' => 'Разгледай'
    ]
];

// ==========================================
// 3. ДАННИ ЗА МАЛКИЯ СЛАЙДЪР (Самодиви)
// ==========================================
$fairy_slides = [
    [
        'title' => 'Самодиви с Билки',
        'sub' => 'Лечебна Сила',
        'desc' => 'Ръчно изработени самодиви, пълни с уханни и лечебни билки, събрани от природата за вашето здраве и уют.',
        'img' => 'assets/img/layout/fairies-banner.png', 
        'link_btn1_text' => 'Виж повече',
        'link_btn1_url' => 'stones.php#fairies-section',
        'link_btn2_text' => 'Разгледай в Каталога',
        'link_btn2_url' => 'catalog.php?cats[]=samodivi'
    ],
    [
        'title' => 'Самодива ЗАЩИТНИЦА',
        'sub' => 'Здраве и имунитет',
        'desc' => 'С плод шипка, мащерка и маточина. Предпазва дома и близките.',
        'img' => 'assets/img/layout/fairy-protector1.png',
        'url' => 'stones.php#fairy-protector'
    ],
    [
        'title' => 'Самодива УМНИЦА',
        'sub' => 'Памет и концентрация',
        'desc' => 'С розмарин, мента и листа глог. Подпомага умствената дейност.',
        'img' => 'assets/img/layout/fairy-smart1.png',
        'url' => 'stones.php#fairy-smart'
    ],
    [
        'title' => 'Самодива ЛЪЧЕЗАРНА',
        'sub' => 'Успокоение и сън',
        'desc' => 'С лавандула, лайка и маточина. Намалява ежедневния стрес.',
        'img' => 'assets/img/layout/fairy-radiant1.png',
        'url' => 'stones.php#fairy-radiant'
    ],
    [
        'title' => 'Самодива ХУБАВИЦА',
        'sub' => 'Красота и детокс',
        'desc' => 'Със зелен чай, листа коприва и мента. За сияйна кожа и здрава коса.',
        'img' => 'assets/img/layout/fairy-beauty1.png',
        'url' => 'stones.php#fairy-beauty'
    ],
    [
        'title' => 'Самодива ЛУДЕТИНА',
        'sub' => 'Женско здраве',
        'desc' => 'С бял равнец, невен и листа смокиня. Поддържа хормоналния баланс.',
        'img' => 'assets/img/layout/fairy-wild1.png',
        'url' => 'stones.php#fairy-wild'
    ]
];
?>

<section class="hero-slider-container">
    <?php foreach ($hero_slides as $index => $slide): ?>
        <div class="hero-slide <?= $index === 0 ? 'active' : '' ?>" style="background-image: url('<?= $slide['img'] ?>');">
            <div class="container slide-content-wrapper">
                <div class="slide-content">
                    <span class="slide-subtitle"><?= $slide['sub'] ?></span>
                    <h2><?= $slide['title'] ?></h2>
                    <p><?= $slide['desc'] ?></p>
                    <div class="slide-buttons">
                        <?php if($index === 0): ?>
                            <a href="<?= $slide['link_btn1_url'] ?>" class="btn-hero btn-hero-outline"><?= $slide['link_btn1_text'] ?></a>
                            <a href="<?= $slide['link_btn2_url'] ?>" class="btn-hero btn-hero-primary"><?= $slide['link_btn2_text'] ?></a>
                        <?php else: ?>
                            <a href="<?= $slide['url'] ?>" class="btn-hero btn-hero-primary"><i class="fas fa-gem" style="margin-right: 5px;"></i>Виж повече за този камък</a>
                            <a href="stones.php#zodiac-section" class="btn-hero btn-hero-outline"><i class="fas fa-star" style="margin-right: 5px;"></i> Подходящ ли е за моята зодия?</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    <div class="slider-arrow prev" onclick="moveSlide(-1)"><i class="fas fa-chevron-left"></i></div>
    <div class="slider-arrow next" onclick="moveSlide(1)"><i class="fas fa-chevron-right"></i></div>
</section>

<section class="featured-section">
    <div class="container">
        <div class="section-header">
            <h2>Открий своето вдъхновение</h2>
            <p>Перфектните подаръци за вас, вашите близки и приятели</p>
        </div>

        <div class="collections-grid">
            <?php foreach ($featured_collections as $col): ?>
                <div class="collection-card" style="background-image: url('<?= $col['img'] ?>');">
                    <div class="collection-overlay"></div>
                    <div class="collection-content">
                        <h3><?= $col['title'] ?></h3>
                        <p><?= $col['desc'] ?></p>
                        <a href="<?= $col['link'] ?>" class="btn-collection"><?= $col['btn_text'] ?> <i class="fas fa-arrow-right"></i></a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="fairy-slider-section">
    <div class="section-header">
        <h2 style="color: var(--color-secondary);">Магията на билките</h2>
        <p>Запознай се с нашите 5 лечебни самодиви</p>
    </div>
    
    <div class="fairy-slider-container" id="fairySlider">
        <?php foreach ($fairy_slides as $index => $slide): ?>
           <div class="fairy-slide <?= $index === 0 ? 'active' : '' ?>" style="background-image: url('<?= $slide['img'] ?>');">
                <div class="fairy-slide-overlay"></div>
                <div class="fairy-slide-content">
                    <span class="fairy-slide-subtitle"><?= $slide['sub'] ?></span>
                    <h3><?= $slide['title'] ?></h3>
                    <p><?= $slide['desc'] ?></p>
                    <div class="slide-buttons" style="justify-content: flex-start;">
                        <?php if($index === 0): ?>
                            <a href="<?= $slide['link_btn1_url'] ?>" class="btn-hero btn-hero-outline"><?= $slide['link_btn1_text'] ?></a>
                            <a href="<?= $slide['link_btn2_url'] ?>" class="btn-fairy-primary"><?= $slide['link_btn2_text'] ?></a>
                        <?php else: ?>
                            <a href="<?= $slide['url'] ?>" class="btn-fairy-primary">Виж състава</a>
                        <?php endif; ?>
                    </div>
                </div>
           </div>
        <?php endforeach; ?>
        <div class="slider-arrow prev fairy-prev" onclick="moveFairySlide(-1)"><i class="fas fa-chevron-left"></i></div>
        <div class="slider-arrow next fairy-next" onclick="moveFairySlide(1)"><i class="fas fa-chevron-right"></i></div>
    </div>
</section>

<section class="process-section">
    <div class="container">
        <div class="section-header">
            <h2>Как работим?</h2>
            <p>Лично отношение във всяка стъпка</p>
        </div>
        
        <div class="process-wrapper">
            <div class="process-grid">
                <div class="process-step">
                    <div class="step-number">01</div>
                    <div class="icon-box"><i class="fas fa-comment-dots"></i></div>
                    <h3>Запитване</h3>
                    <p>Харесайте си модел и ни пишете. Уточняваме цветове и детайли.</p>
                </div>
                <div class="process-step">
                    <div class="step-number">02</div>
                    <div class="icon-box"><i class="fas fa-clipboard-check"></i></div>
                    <h3>Уточняване</h3>
                    <p>Потвърждаваме поръчката, материалите и срока за изпълнение.</p>
                </div>
                <div class="process-step">
                    <div class="step-number">03</div>
                    <div class="icon-box"><i class="fas fa-hands-holding-circle"></i></div>
                    <h3>Изработка</h3>
                    <p>Влагаме любов и старание във всеки възел, специално за Вас.</p>
                </div>
                <div class="process-step">
                    <div class="step-number">04</div>
                    <div class="icon-box"><i class="fas fa-shipping-fast"></i></div>
                    <h3>Доставка</h3>
                    <p>Изпращаме по Еконт/Speedy с опция "Преглед" преди плащане.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section style="padding:100px 0; margin-bottom:40px; background: #fbf9ff;">
    <div class="container" style="display:flex; flex-wrap:wrap; gap:60px; align-items:center;">
        <div style="flex:1; min-width:300px;">
            <h2 style="font-family:var(--font-heading); color:var(--color-primary); font-size:3rem; margin-bottom:20px;">ArtInnka</h2>
            <p style="font-size:1.15rem; color:#555; margin-bottom:30px; line-height:1.8;">
                Добре дошли в моя свят на възли и енергия! ArtInnka е място, където естествените материали срещат душата, за да създадат нещо истински специално за Вас и Вашия дом или за Вашите близки.
            </p>
            <a href="about.php" class="btn btn-primary" style="padding: 15px 40px; font-size: 1rem; border-radius: 50px;">За мен и изкуството</a>
        </div>
        <div style="flex:1; min-width:53%; height:66%; background:#D2691E; border-radius:30px; display:flex; align-items:center; justify-content:center; overflow:hidden; box-shadow: 0 20px 50px rgba(0,0,0,0.1);">
             <img src="assets/img/about.jpg" style="width:53%; height:66%; object-fit:cover;" onerror="this.style.display='none'">
        </div>
    </div>
</section>

<script src="assets/js/home-slider.js?v=<?= time() ?>"></script>
<script>
    // ЛОГИКА ЗА САМОДИВИТЕ + SWIPE
    let currentFairySlide = 0;
    const fairySlides = document.querySelectorAll('#fairySlider .fairy-slide');
    const fairyContainer = document.getElementById('fairySlider');

    function moveFairySlide(direction) {
        if(fairySlides.length === 0) return;
        fairySlides[currentFairySlide].classList.remove('active');
        currentFairySlide = (currentFairySlide + direction + fairySlides.length) % fairySlides.length;
        fairySlides[currentFairySlide].classList.add('active');
    }

    // Touch (Swipe) за мобилни устройства
    let fTouchStartX = 0;
    let fTouchEndX = 0;

    if (fairyContainer) {
        fairyContainer.addEventListener('touchstart', e => {
            fTouchStartX = e.changedTouches[0].screenX;
        }, {passive: true});

        fairyContainer.addEventListener('touchend', e => {
            fTouchEndX = e.changedTouches[0].screenX;
            let swipeDist = fTouchStartX - fTouchEndX;
            if (swipeDist > 50) moveFairySlide(1); // Плъзгане наляво -> следващ
            else if (swipeDist < -50) moveFairySlide(-1); // Плъзгане надясно -> предишен
        }, {passive: true});
    }

    setInterval(() => { moveFairySlide(1); }, 6000);
</script>

<?php include 'includes/footer.php'; ?>