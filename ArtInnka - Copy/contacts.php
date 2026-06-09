<?php 
require_once 'includes/db_connect.php'; 
include 'includes/header.php'; 
?>
<link rel="stylesheet" href="assets/css/pages/contacts.css?v=<?= time() ?>">

<div class="contacts-page">
    
    <div class="breadcrumbs-wrapper">
        <nav class="site-breadcrumbs">
            <a href="index.php"><i class="fas fa-home"></i> Начало</a>
            <i class="fas fa-chevron-right separator"></i>
            <span class="current">Контакти</span>
        </nav>
    </div>

    <div class="contacts-header text-center">
        <span class="subtitle">Имате въпроси?</span>
        <h1>Свържете се с нас</h1>
        <p>Ако имате въпрос относно нашите творения от макраме или желаете индивидуална поръчка, ние сме тук за Вас и ще отговорим с удоволствие!</p>
        <div class="header-line"></div>
    </div>

    <div class="contacts-wrapper">
        <div class="contacts-grid">
            
            <div class="contacts-form-section">
                <div class="form-card">
                    <h3>Изпратете запитване</h3>
                    <p class="form-desc">Попълнете формата по-долу и ние ще се свържем с Вас възможно най-скоро.</p>
                    
                    <form action="backend/action_contact.php" method="POST" class="modern-contact-form">
                        

                        <div class="input-row">
                            <div class="input-group">
                                <input type="text" id="name" name="name" placeholder="Вашите имена" required>
                            </div>
                            
                            <div class="input-group">
                                <input type="email" id="email" name="email" placeholder="Вашият имейл" required>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <input type="text" id="subject" name="subject" placeholder="Тема" required>
                        </div>
                        
                        <div class="input-group">
                            <textarea id="message" name="message" placeholder="Напишете Вашето съобщение тук..." required></textarea>
                        </div>
                        
                        <?php if(isset($_GET['msg'])): ?>
                            <?php if($_GET['msg'] == 'success'): ?>
                                <div class="contact-msg success"><i class="fas fa-check-circle"></i> Успешно изпратено! Следете имейла си, ще се свържем с Вас скоро. </div>
                            <?php elseif($_GET['msg'] == 'error'): ?>
                                <div class="contact-msg error"><i class="fas fa-exclamation-triangle"></i> Възникна грешка при изпращането.</div>
                            <?php elseif($_GET['msg'] == 'empty'): ?>
                                <div class="contact-msg error"><i class="fas fa-exclamation-triangle"></i> Моля, попълнете всички задължителни полета!</div>
                            <?php endif; ?>
                        <?php endif; ?>
                        <button type="submit" name="submit_contact" class="btn-send-modern">
                            Изпрати съобщение <i class="fas fa-paper-plane"></i> 
                        </button>
                    </form>
                </div>
            </div>

            <div class="contacts-info-section">
                
                <div class="info-card">
                    <div class="icon-circle">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <div class="info-text">
                        <h4>Локация</h4>
                        <p>гр. Варна, България</p>
                    </div>
                </div>
                
                <div class="info-card">
                    <div class="icon-circle">
                        <i class="fas fa-phone-alt"></i>
                    </div>
                    <div class="info-text">
                        <h4>Телефон</h4>
                        <p><a href="tel:+359888170900">0888 170 900</a></p>
                    </div>
                </div>
                
                <div class="info-card">
                    <div class="icon-circle">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="info-text">
                        <h4>Имейл</h4>
                        <p><a href="mailto:artinnka@abv.bg">artinnka@abv.bg</a></p>
                    </div>
                </div>

                <div class="socials-card">
                    <h4>Последвайте ни в мрежите</h4>
                    <p class="social-desc">Открийте нови творения и вдъхновения всеки ден!</p>

                    <div class="social-icons">
                        <a href="https://www.facebook.com/profile.php?id=61552872734369" target="_blank" class="social-btn facebook" title="Facebook">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="https://www.instagram.com/artinnkahandmade" target="_blank" class="social-btn instagram" title="Instagram">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="https://www.tiktok.com/@artinnka" target="_blank" class="social-btn tiktok" title="TikTok">
                            <i class="fab fa-tiktok"></i>
                        </a>
                    </div>
                </div>

            </div>

        </div>
    </div>

    <div class="map-section">
        <div class="map-wrapper">
            <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d93005.65992928509!2d27.844445851412035!3d43.204666993527236!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x40a4538baaf3d7a1%3A0x5727941c71a58b7c!2sVarna!5e0!3m2!1sen!2sbg!4v1710000000000!5m2!1sen!2sbg" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
        </div>
    </div>

</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const contactForm = document.querySelector('.modern-contact-form');
    
    if (contactForm) {
        contactForm.addEventListener('submit', function(e) {
            const submitBtn = contactForm.querySelector('.btn-send-modern');
            
            // Променяме текста и добавяме въртящата се иконка
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Обработване...';
            
            // Спираме бутона да не се цъка втори път
            submitBtn.style.pointerEvents = 'none';
            submitBtn.style.opacity = '0.8';
        });
    }
});
</script>
<?php include 'includes/footer.php'; ?>