<?php 
require_once 'includes/db_connect.php';
include 'includes/header.php'; 
?>
<link rel="stylesheet" href="assets/css/pages/about.css?v=<?= time(); ?>">

<div class="about-hero" style="background-image: url('assets/img/layout/layout.jpg');">
    <div class="about-hero-overlay"></div> 
    <div class="container relative-z text-center">
        <h1 class="about-main-title">Научи повече за <br>ArtInnka Handmade Gifts</h1>
        <p class="about-sub-title">Изкуството да подаряваш емоция, вплетена във възли</p>
    </div>
</div>

<main class="about-page">
    
    <section class="quote-section">
        <div class="container">
            <div class="quote-box">
                <i class="fas fa-quote-left quote-icon"></i>
                <blockquote>
                    "Това, което ръцете създават с любов и търпение, сърцето помни завинаги. Ръчният труд не е просто работа, той е парченце от душата, оставено за някой друг."
                </blockquote>
                <div class="quote-author">— Инна Димитрова</div>
            </div>
        </div>
    </section>
<div class="breadcrumbs-wrapper">
    <nav class="site-breadcrumbs">
        <a href="index.php"><i class="fas fa-home"></i> Начало</a>
        <i class="fas fa-chevron-right separator"></i>
        <span class="current">За нас</span>
    </nav>
</div>
    <section class="about-part">
    <div class="container" style="margin-top: 80px;">
        <div class="section-divider">
            <span class="divider-line"></span>
            <h2>За Мен и Артинка</h2>
            <span class="divider-line"></span>
        </div>

            <div class="about-row">
                <div class="about-image-wrap">
                    <img src="assets/img/about.jpg" alt="Инна Димитрова - Създател" onerror="this.onerror=null; this.src='assets/img/layout/about.jpg';">
                </div>
                <div class="about-text-wrap">
                    <span class="badge">Творецът</span>
                    <h3>Здравейте, аз съм Инна</h3>
                    <p>Добре дошли в моя свят на възли, естествени материали и положителна енергия. <strong>ArtInnka Handmade Gifts</strong> не е просто бранд, а истинско отражение на моята душа и безкрайната ми любов към древното изкуство на вплитането.</p>
                    <p>Вярвам, че в днешния забързан свят, където всичко се произвежда масово и бездушно, истинският лукс се крие в нещата, докоснати от човешка ръка. Затова създадох това пространство – за да споделям с вас предмети, които не само украсяват дома, но и носят топлина, закрила и уют.</p>
                </div>
            </div>

            <div class="about-row reverse">
                <div class="cert-image-wrap cert-wrap">
                    <img src="assets/img/layout/certificate.jpg" alt="Свидетелство за Калфа" onerror="this.onerror=null; this.src='assets/img/layout/about.jpg';" class="cert-image">
                    <div class="cert-seal"><i class="fas fa-award"></i></div>
                </div>
                <div class="about-text-wrap">
                    <span class="badge badge-purple">Легитимност и Майсторство</span>
                    <h3>Сертифициран Занаятчия</h3>
                    <p>За мен изработката на подаръци не е просто временно хоби, а истинско призвание, подплатено с много учене, труд и уважение към традициите. Аз съм горд и квалифициран занаятчия, притежаващ официално <strong>Свидетелство за Калфа</strong>.</p>
                    
                    <div class="legal-card">
                        <i class="fas fa-file-signature"></i>
                        <div>
                            <h4>Регистрирана Дейност</h4>
                            <p>Работя напълно легитимно като физическо лице (с издаден БУЛСТАТ). Това гарантира на моите клиенти абсолютна сигурност, прозрачност и коректност при всяка една поръчка.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="about-part bg-light">
    <div class="container" style="margin-top: 80px;">
        <div class="section-divider">
            <span class="divider-line"></span>
            <h2>За Уникалните Подаръци</h2>
            <span class="divider-line"></span>
        </div>

            <div class="materials-about-row">
                <div class="materials-about-image-wrap">
                    <img src="assets/img/layout/macrame-art.jpg" alt="Изкуството на макрамето" onerror="this.onerror=null; this.src='assets/img/layout/about.jpg';">
                </div>
                <div class="about-text-wrap">
                    <span class="badge">Техниката</span>
                    <h3>Танцът на ръцете</h3>
                    <p>Всичко, което виждате в ArtInnka, е <strong>100% ръчно плетено макраме</strong>. При мен няма да намерите машинно произведени детайли, скрити лепила или конвейерна работа. Използвам единствено ръцете си, за да връзвам хиляди сложни възли.</p>
                    <p>Макрамето е изкуство на медитацията и търпението. Независимо дали създавам изящен ангел-пазител, горска самодива или масивно бохемско пано за стена, всяка нишка се преплита с позитивна мисъл.</p>
                    
                    <div class="craft-stats">
                        <div class="c-stat">
                            <i class="fas fa-hand-holding-heart"></i>
                            <strong>100%</strong>
                            <span>Ръчен труд</span>
                        </div>
                        <div class="c-stat">
                            <i class="fas fa-infinity"></i>
                            <span>Уникалност</span>
                        </div>
                        <div class="c-stat">
                            <i class="fas fa-leaf"></i>
                            <strong>0%</strong>
                            <span>Машини</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="materials-about-row reverse">
                <div class="materials-about-image-wrap">
                    <img src="assets/img/layout/natural-materials.jpg" alt="Естествени материали" onerror="this.onerror=null; this.src='assets/img/layout/about.jpg';">
                </div>
                <div class="about-text-wrap">
                    <span class="badge badge-purple">Материалите</span>
                    <h3>Силата на Природата</h3>
                    <p>Вярвам, че предметите, с които се обграждаме, трябва да носят чиста и неподправена енергия. Затова работя изключително и само с първокачествени естествени материали – вълнена прежда, дървесни елементи и други природни материали. Но истинската магия се крие в детайлите:</p>
                    
                    <div class="ingredients-grid">
                        <div class="ing-card">
                            <div class="ing-icon" style="color: var(--color-secondary); background: rgba(147,112,219,0.1);"><i class="far fa-gem"></i></div>
                            <h4>Енергийни сърца</h4>
                            <p>Розов кварц, аметист, тюркоаз... – всеки камък се пречиства и зарежда, преди да стане част от ангела.</p>
                        </div>
                        <div class="ing-card1">
                            <div class="ing-icon" style="color: var(--color-accent); background: rgba(210,105,30,0.1);"><i class="fab fa-pagelines"></i></div>
                            <h4>Лечебни Билки</h4>
                            <p>Маточина, лавандула, шипка... – грижливо събрани и вплетени в сърцето на горските самодиви за здраве.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="materials-about-row">
                <div class="materials-about-image-wrap">
                    <img src="assets/img/layout/packaging.jpg" alt="Красива опаковка" onerror="this.onerror=null; this.src='assets/img/layout/about.jpg';">
                </div>
                <div class="about-text-wrap">
                    <span class="badge badge-orange">Преживяването</span>
                    <h3>Подарък, готов да зарадва</h3>
                    <p>Ръчната изработка не приключва с последния завързан възел. За мен е изключително важно усещането, което ще изпитате, когато отворите пратката си.</p>
                    <p>Всяко творение на ArtInnka пристига при вас <strong>старателно и красиво опаковано</strong>. Използвам екологични кутии, нежна тишу хартия, панделки и лични послания. Получавате не просто предмет, а завършен, луксозен подарък – независимо дали е за любим човек, или заслужен жест към самите вас.</p>
                </div>
            </div>

        </div>
    </section>

</main>
<?php include 'includes/footer.php'; ?>