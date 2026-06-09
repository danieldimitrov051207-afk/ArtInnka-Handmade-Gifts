</main>
<footer class="site-footer">
    <div class="footer-container">
        
        <div class="footer-col">
            <div class="footer-logo">
                <img src="assets/img/logo1.jpg" alt="ArtInnka Logo">
            </div>
            <p class="brand-desc">
                Ръчно изработени подаръци с душа и сърце. Създаваме уникални изделия от макраме и естествени материали.
            </p>
        </div>

        <div class="footer-col">
            <h3>Последвайте ни</h3>
            <div class="social-links-list">
                <a href="https://www.facebook.com/profile.php?id=61552872734369" target="_blank" class="social-item">
                    <i class="fab fa-facebook-f"></i>
                    <span>ArtInnka Handmade</span>
                </a>
                <a href="https://www.instagram.com/artinnkahandmade" target="_blank" class="social-item">
                    <i class="fab fa-instagram"></i>
                    <span>@artinnkahandmade</span>
                </a>
                <a href="https://www.tiktok.com/@artinnka" target="_blank" class="social-item">
                    <i class="fab fa-tiktok"></i>
                    <span>@artinnka</span>
                </a>
            </div>
        </div>
        <div class="footer-col">
            <h3>Контакти</h3>
            <ul class="footer-links">
                <li><a href="contacts.php">Свържете се с нас</a></li>
            </ul>
            <div class="contact-item">
                <i class="fas fa-map-marker-alt"></i>
                <span>гр. Варна, България</span>
            </div>
            <div class="contact-item">
                <i class="fas fa-envelope"></i>
                <span>artinnka@abv.bg</span>
            </div>
            <div class="contact-item">
                <i class="fas fa-phone"></i>
                <span>0888 170 900</span>
            </div>
        </div>

        <div class="footer-col">
            <h3>Информация</h3>
            <ul class="footer-links">
                <li><a href="about.php">За нас и творенията</a></li>
                <li><a href="events.php">Събития и Фестивали</a></li>
                <li><a href="policy.php">Политика за поверителност</a></li>
                <li><a href="terms.php">Общи условия</a></li>
                <li><a href="terms.php#section-3">Как да поръчам</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h3>Колекции</h3>
            <ul class="footer-links">
                <li><a href="stones.php">Ангели с енергийни сърца</a></li>
                <li><a href="stones.php#stones-section">Естествени камъни</a></li>
                <li><a href="stones.php#fairies-section">Самодиви с билки</a></li>
            </ul>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="container">
            <p>&copy; <?php echo date("Y"); ?> ArtInnka. Всички права запазени.</p>
            <p class="designer-credit">Дизайн и разработка: Даниел Димитров</p>
        </div>
    </div>
</footer>

<script src="assets/js/main.js?v=<?= time(); ?>"></script>
<script src="assets/js/auth.js?v=<?= time(); ?>"></script>

<?php $current_page = basename($_SERVER['PHP_SELF']); ?>
<?php if ($current_page === 'catalog.php'): ?>
    <script src="assets/js/catalog.js?v=<?= time(); ?>"></script>
<?php elseif ($current_page === 'product.php'): ?>
    <script src="assets/js/product.js?v=<?= time(); ?>"></script>
<?php elseif ($current_page === 'cart.php'): ?>
    <script src="assets/js/cart.js?v=<?= time(); ?>"></script>
<?php endif; ?>

<script>
    if (window.history.replaceState) {
        const currentUrl = window.location.href;
        if (currentUrl.includes('?msg=')) {
            const cleanUrl = currentUrl.split('?msg=')[0];
            window.history.replaceState(null, document.title, cleanUrl);
        }
    }
</script>

<div id="cookieOverlay" class="cookie-overlay"></div>

<div id="cookieConsentBanner" class="cookie-banner">
    <div class="cookie-content">
        <div class="cookie-icon"><i class="fas fa-cookie-bite"></i></div>
        <div class="cookie-text">
            <h4>Вашата поверителност е важна за нас</h4>
            <p>Използваме само <strong>строго необходими бисквитки</strong>, за да осигурим правилното функциониране на електронния магазин (като запазване на количката и сигурен вход). Имате пълното право да разгледате нашите <a href="terms.php" class="orange-link">Общи условия</a> и <a href="policy.php" class="orange-link">Политика за поверителност</a>, преди да дадете своето съгласие.</p>
        </div>
    </div>
    <div class="cookie-actions">
        <button id="acceptCookiesBtn" class="btn-accept-cookies">Разбрах и приемам</button>
        <button id="openCookieSettingsBtn" class="btn-cookie-settings"><i class="fas fa-sliders-h"></i> Детайли и настройки</button>
    </div>
</div>

<div id="cookieSettingsModal" class="cookie-settings-modal">
    <h3>Управление на съгласието</h3>
    <p>Нашият сайт не използва проследяващи или маркетингови бисквитки. По-долу можете да видите какви данни запазваме локално във Вашия браузър.</p>
    
    <div class="cookie-preference-item">
        <div class="cookie-preference-info">
            <h5>Задължителни (Системни) бисквитки</h5>
            <p>Необходими за поддръжка на Вашата сесия и сигурност. Без тях сайтът няма да функционира.</p><br>
            <p>Научете повече за <a href="policy.php#section-5" class="orange-link" id="linkToPolicy">Бисквитките</a>.</p>
        </div>
        <div class="cookie-toggle"><i class="fas fa-lock"></i> Включени</div>
    </div>

    <p style="font-size: 0.85rem; color: #888; margin-top: -10px;"><em>*Ако отмените съгласието си, бисквитките ще бъдат премахнати, страницата ще се презареди и банерът ще се покаже отново при следващо действие.</em></p>

    <div class="cookie-settings-actions">
        <button id="closeCookieSettingsBtn" class="btn-close-settings">Отказ</button>
        <button id="deleteCookiesBtn" class="btn-delete-cookies"><i class="fas fa-trash-alt"></i> Отмени съгласието</button>
    </div>
</div>

<?php 
$is_legal_page = ($current_page === 'terms.php' || $current_page === 'policy.php') ? 'true' : 'false';
?>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const banner = document.getElementById('cookieConsentBanner');
        const overlay = document.getElementById('cookieOverlay');
        const acceptBtn = document.getElementById('acceptCookiesBtn');
        const settingsModal = document.getElementById('cookieSettingsModal');
        const openSettingsBtn = document.getElementById('openCookieSettingsBtn');
        const closeSettingsBtn = document.getElementById('closeCookieSettingsBtn');
        const deleteCookiesBtn = document.getElementById('deleteCookiesBtn');
        
        const isLegalPage = <?= $is_legal_page ?>;

        if (!document.cookie.split('; ').find(row => row.startsWith('artinnka_cookie_consent='))) {
            setTimeout(() => {
                banner.classList.add('show'); 
                if (!isLegalPage) {
                    overlay.classList.add('show');         
                    document.body.classList.add('cookie-locked'); 
                }
            }, 500); 
        }

        if(acceptBtn) {
            acceptBtn.addEventListener('click', function() {
                const d = new Date();
                d.setTime(d.getTime() + (365 * 24 * 60 * 60 * 1000));
                document.cookie = "artinnka_cookie_consent=accepted; expires=" + d.toUTCString() + "; path=/; SameSite=Lax";
                window.location.reload();
            });
        }

        if(openSettingsBtn) {
            openSettingsBtn.addEventListener('click', function() {
                settingsModal.classList.add('show');
                overlay.classList.add('show');
            });
        }

        if(closeSettingsBtn) {
            closeSettingsBtn.addEventListener('click', function() {
                settingsModal.classList.remove('show');
                if (isLegalPage && banner.classList.contains('show')) overlay.classList.remove('show');
            });
        }

        const linkToPolicy = document.getElementById('linkToPolicy');
        if (linkToPolicy) {
            linkToPolicy.addEventListener('click', function() {
                settingsModal.classList.remove('show');
                if (isLegalPage && banner.classList.contains('show')) overlay.classList.remove('show');
            });
        }

        if(deleteCookiesBtn) {
            deleteCookiesBtn.addEventListener('click', function() {
                document.cookie = "artinnka_cookie_consent=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
                window.location.reload(); 
            });
        }

        window.openCookieSettings = function(e) {
            if(e) e.preventDefault();
            settingsModal.classList.add('show');
            overlay.classList.add('show');
        };
    });
</script>

</body> 
</html>