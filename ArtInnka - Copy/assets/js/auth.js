// ==========================================
// GOOGLE LOGIN (Най-отгоре във файла!)
// ==========================================
window.handleGoogleLogin = async function(response) {
    console.log("УРА! ОТГОВОР ОТ GOOGLE ПОЛУЧЕН:", response); // <--- Това ще ни покаже дали Google работи
    const token = response.credential;
    let messageBox = document.getElementById('authMessage');

    try {
        const formData = new FormData();
        formData.append('credential', token);

        if(messageBox) {
            messageBox.style.display = 'block';
            messageBox.className = 'auth-message';
            messageBox.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Свързване с Google...';
        }

        const res = await fetch('backend/google_login.php', { method: 'POST', body: formData });
        const data = await res.json();
        
        console.log("ОТГОВОР ОТ СЪРВЪРА:", data); // <--- Това ще ни покаже какво връща PHP файла

        if(messageBox) {
            messageBox.className = 'auth-message ' + (data.success ? 'success' : 'error');
            messageBox.innerHTML = data.message;
        } else {
            if(!data.success) alert("Грешка: " + data.message);
        }

        if (data.success) {
            setTimeout(() => window.location.reload(), 1000);
        }
    } catch (error) {
        console.error("ГРЕШКА ПРИ ИЗПРАЩАНЕ КЪМ PHP:", error);
        if(messageBox) {
            messageBox.style.display = 'block';
            messageBox.className = 'auth-message error';
            messageBox.innerHTML = "Възникна грешка при връзката с Google.";
        }
    }
};

// Чак ТУК започва старият ти код:
document.addEventListener('DOMContentLoaded', () => {
// ... останалият код надолу ...
    // ==========================================
    // 1. МОДАЛИ И ЗАТВАРЯНЕ
    // ==========================================
    const overlays = document.querySelectorAll('.auth-modal-overlay, .delete-modal-overlay');
    const closeBtns = document.querySelectorAll('.close-auth-modal, .close-delete-modal, .btn-cancel');

    const closeAllModals = () => { overlays.forEach(m => m.classList.remove('active')); };

    closeBtns.forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const targetId = btn.getAttribute('data-close');
            if(targetId) {
                const targetModal = document.getElementById(targetId);
                if(targetModal) targetModal.classList.remove('active');
            } else {
                const closestModal = btn.closest('.auth-modal-overlay, .delete-modal-overlay');
                if(closestModal) closestModal.classList.remove('active');
            }
        });
    });

    window.addEventListener('click', (e) => {
        if (e.target.classList.contains('auth-modal-overlay') || e.target.classList.contains('delete-modal-overlay')) {
            e.target.classList.remove('active');
        }
    });

    // ==========================================
    // 2. ОКО ЗА ПАРОЛАТА
    // ==========================================
    const togglePasswordIcons = document.querySelectorAll('.toggle-password');
    togglePasswordIcons.forEach(icon => {
        icon.addEventListener('click', function() {
            const targetId = this.getAttribute('data-target');
            const input = document.getElementById(targetId);
            if (input) {
                if (input.type === 'password') {
                    input.type = 'text';
                    this.classList.replace('fa-eye', 'fa-eye-slash');
                } else {
                    input.type = 'password';
                    this.classList.replace('fa-eye-slash', 'fa-eye');
                }
            }
        });
    });

    // ==========================================
    // 3. ЛОГИКА ЗА НЕЛОГНАТИ
    // ==========================================
    const openAuthBtn = document.getElementById('openAuthModal');
    const authModal = document.getElementById('authModal');
    const forgotPassModal = document.getElementById('forgotPassModal');
    const openForgotPassBtn = document.getElementById('openForgotPassModal');
    const backToLoginBtn = document.getElementById('backToLogin');

    if (openAuthBtn && authModal) {
        openAuthBtn.addEventListener('click', (e) => { e.preventDefault(); closeAllModals(); authModal.classList.add('active'); });
    }
    if (openForgotPassBtn && forgotPassModal) {
        openForgotPassBtn.addEventListener('click', (e) => { e.preventDefault(); closeAllModals(); forgotPassModal.classList.add('active'); });
    }
    if (backToLoginBtn && authModal) {
        backToLoginBtn.addEventListener('click', (e) => { e.preventDefault(); closeAllModals(); authModal.classList.add('active'); });
    }

    const authTabs = document.querySelectorAll('.auth-tab');
    const authForms = document.querySelectorAll('.auth-form');
    authTabs.forEach(tab => {
        tab.addEventListener('click', () => {
            authTabs.forEach(t => t.classList.remove('active'));
            authForms.forEach(f => f.classList.remove('active'));
            tab.classList.add('active');
            const targetForm = document.getElementById(tab.getAttribute('data-target'));
            if(targetForm) targetForm.classList.add('active');
        });
    });

    // ==========================================
    // 4. ЛОГИКА ЗА ЛОГНАТИ (Моят профил)
    // ==========================================
    const profileDropdownBtn = document.getElementById('profileDropdownBtn');
    const profileDropdown = document.getElementById('profileDropdown');
    const openProfileModalBtn = document.getElementById('openProfileModal');
    const profileModal = document.getElementById('profileModal');
    const deleteModal = document.getElementById('deleteModal');
    const triggerDeleteModalBtn = document.getElementById('triggerDeleteModalBtn');

    if (profileDropdownBtn && profileDropdown) {
        profileDropdownBtn.addEventListener('click', (e) => {
            e.preventDefault(); e.stopPropagation();
            profileDropdown.classList.toggle('active');
            profileDropdownBtn.classList.toggle('is-active');
        });
        window.addEventListener('click', (e) => {
            if (!profileDropdown.contains(e.target) && !profileDropdownBtn.contains(e.target)) {
                profileDropdown.classList.remove('active'); profileDropdownBtn.classList.remove('is-active');
            }
        });
    }

    if (openProfileModalBtn && profileModal) {
        openProfileModalBtn.addEventListener('click', (e) => {
            e.preventDefault();
            if(profileDropdown) { profileDropdown.classList.remove('active'); profileDropdownBtn.classList.remove('is-active'); }
            closeAllModals();
            profileModal.classList.add('active');
        });
    }

    if (triggerDeleteModalBtn && deleteModal) {
        triggerDeleteModalBtn.addEventListener('click', (e) => {
            e.preventDefault();
            if(profileModal) profileModal.classList.remove('active');
            deleteModal.classList.add('active');
        });
    }

    const profTabs = document.querySelectorAll('.profile-tab');
    const profForms = document.querySelectorAll('.prof-form');
    const profileMessage = document.getElementById('profileMessage');

    profTabs.forEach(tab => {
        tab.addEventListener('click', () => {
            profTabs.forEach(t => t.classList.remove('active'));
            profForms.forEach(f => f.classList.remove('active'));
            tab.classList.add('active');
            const targetForm = document.getElementById(tab.getAttribute('data-target'));
            if(targetForm) targetForm.classList.add('active');
            if(profileMessage) profileMessage.style.display = 'none'; 
        });
    });

    // ==========================================
    // 5. БЕЗОПАСНА ВАЛИДАЦИЯ ЗА ПАРОЛА
    // ==========================================
    function isPasswordValid(pwd) {
        const hasMinLength = pwd.length >= 8;
        const hasNum = /[0-9]/.test(pwd); // Проверява за цифра
        const hasSym = /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(pwd); // Проверява за символ
        return hasMinLength && (hasNum || hasSym);
    }

    // ==========================================
    // 6. ПРОВЕРКА И ПОТВЪРЖДЕНИЕ ЗА ПАРОЛАТА
    // ==========================================
    const triggerPassConfirmBtn = document.getElementById('triggerPassConfirmBtn');
    const confirmPassModal = document.getElementById('confirmPassModal');
    const passForm = document.getElementById('prof-password');

    if (triggerPassConfirmBtn && confirmPassModal && passForm) {
        triggerPassConfirmBtn.addEventListener('click', () => {
            const passInput = passForm.querySelector('[name="new_password"]');
            const passConfInput = passForm.querySelector('[name="confirm_password"]');
            
            if (passInput && passConfInput) {
                const pass = passInput.value;
                const passConf = passConfInput.value;
                
                // СТОП! Ако паролата е слаба, спираме кода и НЕ показваме модала!
                if (!isPasswordValid(pass)) {
                    if(profileMessage) { 
                        profileMessage.style.display = 'block'; 
                        profileMessage.className = 'auth-message error'; 
                        profileMessage.innerHTML = "Паролата трябва да е поне 8 знака и да съдържа цифра или символ!"; 
                    }
                    return; // ВРЪЩА НАЗАД, МОДАЛЪТ НЕ СЕ ОТВАРЯ!
                }
                if (pass !== passConf) {
                    if(profileMessage) { 
                        profileMessage.style.display = 'block'; 
                        profileMessage.className = 'auth-message error'; 
                        profileMessage.innerHTML = "Паролите не съвпадат!"; 
                    }
                    return; // ВРЪЩА НАЗАД!
                }
                
                // АКО ВСИЧКО Е ТОЧНО - СКРИВАМЕ ГРЕШКИТЕ И ПОКАЗВАМЕ МОДАЛА
                if(profileMessage) profileMessage.style.display = 'none';
                confirmPassModal.classList.add('active');
            }
        });
    }

    // ==========================================
    // 7. УМНО AJAX ИЗПРАЩАНЕ ЗА ВСИЧКИ ФОРМИ
    // ==========================================
    async function handleAjaxSubmit(e, url, messageBoxId, isFormEvent = true) {
        if(isFormEvent) e.preventDefault();
        
        let form = isFormEvent ? e.target : document.getElementById('prof-password');
        if(!form) return; 
        
        const messageBox = document.getElementById(messageBoxId);
        const submitBtn = isFormEvent ? form.querySelector('.auth-submit') : document.getElementById('triggerPassConfirmBtn');
        const btnText = submitBtn ? submitBtn.querySelector('.btn-text') : null;
        const loader = submitBtn ? submitBtn.querySelector('.loader') : null;

        if (form.id === 'registerForm' || form.id === 'prof-password' || form.id === 'resetPassForm') {
            const passInput = form.querySelector('input[name="reg_password"], input[name="new_password"], #rpPass1');
            const confInput = form.querySelector('input[name="reg_password_confirm"], input[name="confirm_password"], #rpPass2');
            
            if (passInput && confInput) {
                if (!isPasswordValid(passInput.value)) {
                    if(messageBox) { messageBox.style.display = 'block'; messageBox.className = 'auth-message error'; messageBox.innerHTML = "Паролата трябва да е поне 8 знака и да съдържа цифра или специален символ!"; }
                    return;
                }
                if (passInput.value !== confInput.value) {
                    if(messageBox) { messageBox.style.display = 'block'; messageBox.className = 'auth-message error'; messageBox.innerHTML = "Паролите не съвпадат!"; }
                    return;
                }
            }
        }

        if(btnText) btnText.style.display = 'none';
        if(loader) loader.style.display = 'inline-block';
        if(submitBtn) submitBtn.disabled = true;

        // Взимаме данните от формата
        const formData = new FormData(form);

        // ⚠️ НИНДЖА ТРИК СРЕЩУ GOOGLE CHROME ⚠️
        // Изчистваме паролите от екрана, за да не се включи "Password Checkup" екрана
        const passInputs = form.querySelectorAll('input[type="password"]');
        const oldPasswords = [];
        passInputs.forEach(input => {
            oldPasswords.push(input.value);
            input.value = ''; // Правим го празно за браузъра
        });

        try {
            const response = await fetch(url, { method: 'POST', body: formData });
            const rawText = await response.text(); 
            
            let data;
            try { data = JSON.parse(rawText); } 
            catch (err) {
                console.error("Сървърна грешка: ", rawText);
                if(messageBox) { messageBox.style.display = 'block'; messageBox.className = 'auth-message error'; messageBox.innerHTML = "Сървърна грешка. Опитайте отново."; }
                // Връщаме паролите обратно, ако има грешка
                passInputs.forEach((input, i) => input.value = oldPasswords[i]);
                return;
            }

            if(messageBox) {
                messageBox.style.display = 'block';
                messageBox.className = 'auth-message ' + (data.success ? 'success' : 'error');
                messageBox.innerHTML = data.message;
            }

            if (data.success) {
                // Затваряме нашите модали, преди презареждането (за всеки случай)
                document.querySelectorAll('.auth-modal-overlay, .delete-modal-overlay').forEach(m => m.classList.remove('active'));
                
                if (form.id === 'forgotPassForm') {
                    form.reset(); 
                } else if (form.id === 'prof-password') {
                    form.reset();
                    setTimeout(() => { window.location.href = 'backend/logout.php'; }, 1500);
                } else if (form.id === 'resetPassForm') {
                    form.reset();
                    setTimeout(() => { window.location.href = 'index.php'; }, 1500);
                } else {
                    setTimeout(() => { window.location.reload(); }, 1000);
                }
            } else {
                // Връщаме паролите обратно, ако сървърът е върнал грешка (напр. "Грешен имейл")
                passInputs.forEach((input, i) => input.value = oldPasswords[i]);
            }
        } catch (error) {
            console.error(error);
            if(messageBox) { messageBox.style.display = 'block'; messageBox.className = 'auth-message error'; messageBox.innerHTML = "Грешка при връзката."; }
            passInputs.forEach((input, i) => input.value = oldPasswords[i]);
        } finally {
            if(btnText) btnText.style.display = 'inline-block';
            if(loader) loader.style.display = 'none';
            if(submitBtn) submitBtn.disabled = false;
        }
    }

    // ==========================================
    // 8. ЗАКАЧАНЕ НА СЪБИТИЯ
    // ==========================================
    const registerForm = document.getElementById('registerForm');
    if (registerForm) registerForm.addEventListener('submit', (e) => handleAjaxSubmit(e, 'backend/register.php', 'authMessage'));

    const loginForm = document.getElementById('loginForm');
    if (loginForm) loginForm.addEventListener('submit', (e) => handleAjaxSubmit(e, 'backend/login.php', 'authMessage'));

    const forgotPassForm = document.getElementById('forgotPassForm');
    if (forgotPassForm) forgotPassForm.addEventListener('submit', (e) => handleAjaxSubmit(e, 'backend/forgot_password.php', 'forgotMessage'));

    const resetPassForm = document.getElementById('resetPassForm');
    if (resetPassForm) resetPassForm.addEventListener('submit', (e) => handleAjaxSubmit(e, 'backend/reset_password.php', 'resetMessage'));

    const profUsernameForm = document.getElementById('prof-username');
    if (profUsernameForm) profUsernameForm.addEventListener('submit', (e) => handleAjaxSubmit(e, 'backend/update_profile.php', 'profileMessage'));

    const profEmailForm = document.getElementById('prof-email');
    if (profEmailForm) profEmailForm.addEventListener('submit', (e) => handleAjaxSubmit(e, 'backend/update_profile.php', 'profileMessage'));

    const actualSubmitPassBtn = document.getElementById('actualSubmitPassBtn');
    if (actualSubmitPassBtn) {
        actualSubmitPassBtn.addEventListener('click', (e) => {
            const confirmPassModal = document.getElementById('confirmPassModal');
            if(confirmPassModal) confirmPassModal.classList.remove('active'); 
            handleAjaxSubmit(e, 'backend/update_profile.php', 'profileMessage', false); 
        });
    }
});