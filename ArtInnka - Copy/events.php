<?php 
require_once 'includes/db_connect.php';
include 'includes/header.php'; 

$festivals = [
    [
        "class" => "flora", "name" => "Фестивал „Флора“", "city" => "Бургас",
        "date" => "01 Май - 10 Май", "end_date" => "2026-05-10", "confirmed" => false,
        "desc" => "Традиционното изложение за цветя и градинарство. Очакваме ви сред море от цветове и аромати, където ще представим нашите най-нови макраме творения и ангели с кристали.",
        "link" => "https://www.facebook.com/floraburgas/", "img" => "flora.jpg"
    ],
    [
        "class" => "ruse", "name" => "Уикенд туризъм", "city" => "Русе",
        "date" => "15 Май - 17 Май", "end_date" => "2026-05-17", "confirmed" => false,
        "desc" => "Туристическо изложение и фестивал на анимациите. Перфектното място за любителите на пътешествията, културата и автентичните ръчно изработени сувенири.",
        "link" => "https://www.facebook.com/weekendtourismruse/?locale=bg_BG", "img" => "ruse.jpg"
    ],
    [
        "class" => "kapana", "name" => "Капана Фест", "city" => "Пловдив",
        "date" => "29 Май - 01 Юни", "end_date" => "2026-06-01", "confirmed" => false,
        "desc" => "Най-популярният градски фестивал на изкуствата в сърцето на Пловдив. Музика, занаяти, усмивки и много бохемско настроение сред калдъръмените улички.",
        "link" => "https://kapana.eu/", "img" => "kapana.png"
    ],
    [
        "class" => "lyaskovets", "name" => "Петропавловски събор", "city" => "Лясковец",
        "date" => "21 Юни - 22 Юни", "end_date" => "2026-06-22", "confirmed" => false,
        "desc" => "Традиционен събор на народното творчество край Петропавловския манастир. Ще се потопим в българския дух, фолклор и автентичните занаяти.",
        "link" => "https://www.petropavlovskisabor.com/", "img" => "lyaskovec.jpg"
    ],
    [
        "class" => "oreshak", "name" => "Арт и джаз фест", "city" => "Орешак",
        "date" => "10 Юли - 13 Юли", "end_date" => "2026-07-13", "confirmed" => false,
        "desc" => "Уникално съчетание на джаз музика и традиционни изкуства в Националното изложение на художествените занаяти в близост до Троянския манастир.",
        "link" => "https://www.jazzandart.bg/", "img" => "oreshak.png"
    ],
    [
        "class" => "uzana", "name" => "Узана Поляна Фест", "city" => "Габрово",
        "date" => "18 Юли - 20 Юли", "end_date" => "2026-07-20", "confirmed" => false,
        "desc" => "Екологичен фестивал сред необятната природа на Стара планина. Събитие, посветено на зелените идеи, чистата храна и изкуството от естествени материали.",
        "link" => "https://uzanafest.gabrovo.bg/", "img" => "uzana.jpg"
    ],
    [
        "class" => "pomorie", "name" => "Фестивал на занаятите", "city" => "Поморие",
        "date" => "25 Юли - 30 Юли", "end_date" => "2026-07-30", "confirmed" => false,
        "desc" => "Лятно настроение и майстори от цял свят на едно място край морето. Заповядайте да разгледате нашите летни колекции макраме и енергийни пазители.",
        "link" => "https://www.facebook.com/folklorenfest/?locale=bg_BG", "img" => "pomorie.jpg"
    ],
    [
        "class" => "bansko", "name" => "Джаз Фест Банско", "city" => "Банско",
        "date" => "01 Август - 10 Август", "end_date" => "2026-08-10", "confirmed" => false,
        "desc" => "Десет дни магия, музика и изкуство под величествените върхове на Пирин. Ще бъдем част от арт-зоната на един от най-големите летни фестивали у нас.",
        "link" => "https://banskojazzfest.bg/", "img" => "bansko.png"
    ],
    [
        "class" => "tsarevo", "name" => "Фестивал на творческите занаяти и изкуство", "city" => "Царево",
        "date" => "12 Август - 22 Август", "end_date" => "2026-08-22", "confirmed" => false,
        "desc" => "Морски бриз и автентични занаяти в края на лятото. Дълго събитие, изпълнено с много ръчен труд, усмивки и срещи с прекрасни хора.",
        "link" => "https://www.facebook.com/festival.tsarevo/?locale=bg_BG", "img" => "tsarevo.jpg"
    ],
    [
        "class" => "troyan", "name" => "Българска слива", "city" => "Троян",
        "date" => "19 Септември - 22 Септември", "end_date" => "2026-09-22", "confirmed" => false,
        "desc" => "Празник на традицията, вкусовете и майсторлъка! Едно от най-емблематичните есенни събития, посветено на местните обичаи и занаяти.",
        "link" => "https://festivalnaslivata.com/", "img" => "troyan.jpg"
    ],
    [
        "class" => "sz", "name" => "Българско е", "city" => "Стара Загора",
        "date" => "05 Октомври - 08 Октомври", "end_date" => "2026-10-08", "confirmed" => false,
        "desc" => "Есенен празник на българския дух, култура и ръчен труд. Прекрасен завършек на фестивалния ни сезон за годината!",
        "link" => "https://www.facebook.com/bulgarskoe1/?locale=bg_BG", "img" => "sz.jpg"
    ]
];

// PHP Функция за цвят (Остава за статичните елементи вътре в картите)
function getGradientColor($index, $total) {
    $c1 = [0, 139, 139];   // Тюркоаз
    $c2 = [147, 112, 219];  // Лилаво
    $c3 = [210, 105, 30];    // Оранжево

    if ($total <= 1) return "rgb({$c1[0]}, {$c1[1]}, {$c1[2]})";
    $percent = $index / ($total - 1); 

    if ($percent <= 0.5) {
        $p = $percent * 2; 
        $r = round($c1[0] + ($c2[0] - $c1[0]) * $p);
        $g = round($c1[1] + ($c2[1] - $c1[1]) * $p);
        $b = round($c1[2] + ($c2[2] - $c1[2]) * $p);
    } else {
        $p = ($percent - 0.5) * 2; 
        $r = round($c2[0] + ($c3[0] - $c2[0]) * $p);
        $g = round($c2[1] + ($c3[1] - $c2[1]) * $p);
        $b = round($c2[2] + ($c3[2] - $c2[2]) * $p);
    }
    return "rgb($r, $g, $b)";
}

$currentTimestamp = time();
$totalEvents = count($festivals);
?>

<link rel="stylesheet" href="assets/css/pages/events.css?v=<?= time(); ?>">

<div class="events-hero" style="background-image: url('assets/img/layout/shtand.jpg');">

    <div class="events-hero-overlay"></div> 
    <div class="container relative-z text-center">
        <h1 class="events-main-title">ФЕСТИВАЛИ   <br>   БАЗАРИ   <br>   ИЗЛОЖЕНИЯ   <br>   СЪБОРИ</h1>
        <p class="events-sub-title">Разгледайте събитията, на които можете да открийте ArtInnka на живо през 2026 година</p>
    </div>
</div>

<main class="events-page">
    <div class="container">
           <div class="breadcrumbs-wrapper">
    <nav class="site-breadcrumbs">
        <a href="index.php"><i class="fas fa-home"></i> Начало</a>
        <i class="fas fa-chevron-right separator"></i>
        <span class="current">Събития</span>
    </nav>
</div>  
        <div class="events-intro text-center">
            <h2>Календар на пътешествията</h2>
            <p>През 2026 г. ArtInnka ще пътува из цяла България! Разгледайте календара със събития по-долу. Елате и ще имате възможност да разгледате щанда на <strong>ArtInnka Handmade Gifts</strong>, да видите уникални ръчно изработени подаръци да се запознаем лично, да усетите енергията на материалите и да изберете персонално творение на живо както за Вас, така и за Вашите близки.</p>
        </div>

        <div class="timeline-container" id="timelineContainer">
            <div class="timeline-line" id="timelineLine"></div>
            
            <div class="timeline-marker start-marker" id="startMarker"><i class="fas fa-play"></i> НАЧАЛО</div>
            <div class="timeline-marker end-marker" id="endMarker"><i class="fas fa-flag-checkered"></i> КРАЙ</div>

            <div class="moving-dot" id="movingDot"></div>

            <?php foreach ($festivals as $index => $event): 
                $isPast = (strtotime($event['end_date']) < $currentTimestamp);
                
                $timeStatus = $isPast ? "Отминало" : "Предстоящо";
                $timeClass = $isPast ? "status-past" : "status-upcoming";
                $timeIcon = $isPast ? "fas fa-history" : "far fa-clock";

                $confStatus = $event['confirmed'] ? "Потвърдено" : "Непотвърдено";
                $confClass = $event['confirmed'] ? "status-conf" : "status-unconf";
                $confIcon = $event['confirmed'] ? "fas fa-check-circle" : "fas fa-info-circle";
                
                $cardThemeColor = getGradientColor($index, $totalEvents);
            ?>
            
            <div class="event-card <?= $isPast ? 'event-card-past' : 'upcoming-event'; ?>" style="--card-theme: <?= $cardThemeColor ?>;">
                
                <div class="event-top">
                    <div class="event-heading">
                        <h3><?= $event['name']; ?></h3>
                        
                        <div class="event-meta">
                            <div class="e-item"><i class="fas fa-map-marker-alt"></i> <span><?= $event['city']; ?></span></div>
                            <div class="e-item"><i class="far fa-calendar-alt"></i> <span><?= $event['date']; ?></span></div>
                        </div>
                        
                        <div class="status-wrapper">
                            <div class="status-badge <?= $timeClass; ?>"><i class="<?= $timeIcon; ?>"></i> <?= $timeStatus; ?></div>
                            <?php if (!$isPast): ?>
                                <div class="status-badge <?= $confClass; ?>"><i class="<?= $confIcon; ?>"></i> <?= $confStatus; ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="event-logo-wrap logo-<?= $event['class']; ?>">
                        <img src="assets/img/events/<?= $event['img']; ?>" alt="Лого на <?= $event['name']; ?>" onerror="this.onerror=null; this.src='assets/img/materials/packaging.jpg';">
                    </div>
                </div>

                <div class="event-bottom">
                    <p><?= $event['desc']; ?></p>
                    <a href="<?= $event['link']; ?>" target="_blank" class="btn btn-outline">
                        Виж повече за събитието <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>

        </div>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
<script src="assets/js/events.js?v=<?= time(); ?>"></script>