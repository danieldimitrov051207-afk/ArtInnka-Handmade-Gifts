document.addEventListener("DOMContentLoaded", () => {
    
    const deliveryRadios = document.querySelectorAll('input[name="delivery_method"]');
    const courierRadios = document.querySelectorAll('input[name="courier"]');
    
    const zipWrap = document.getElementById('zip-wrap');
    const addressWrap = document.getElementById('address-wrap');
    const officeWrap = document.getElementById('office-wrap');
    const dynamicFieldsContainer = document.getElementById('dynamic-fields-container');
    const summaryCourierName = document.getElementById('summary-courier-name');

    function updateSummaryCourierText() {
        if(!summaryCourierName) return;
        
        const courierChecked = document.querySelector('input[name="courier"]:checked');
        const methodChecked = document.querySelector('input[name="delivery_method"]:checked');
        
        let htmlContent = "Изберете";
        
        if (methodChecked) {
            let methodText = methodChecked.value === 'office' ? 'до офис' : 'до адрес';
            if (courierChecked) {
                // Превеждаме го за клиента
                let cName = courierChecked.value === 'econt' ? 'Еконт' : 'Спиди';
                htmlContent = `<b style="font-style: italic;">${cName}</b> <i>(${methodText})</i>`;
            } else {
                htmlContent = `<i>${methodText === 'до офис' ? 'До офис' : 'До адрес'}</i>`;
            }
        }
        
        summaryCourierName.innerHTML = htmlContent;
    }

    courierRadios.forEach(radio => radio.addEventListener('change', updateSummaryCourierText));

    function toggleDeliveryFields() {
        const selectedMethod = document.querySelector('input[name="delivery_method"]:checked');
        
        if (!selectedMethod) {
            if(dynamicFieldsContainer) dynamicFieldsContainer.style.display = 'none';
            return;
        }
        
        if(dynamicFieldsContainer) dynamicFieldsContainer.style.display = 'grid'; 
        const selected = selectedMethod.value;
        
        if (selected === 'office') {
            if(officeWrap) officeWrap.style.display = 'flex';
            if(zipWrap) zipWrap.style.display = 'none';
            if(addressWrap) addressWrap.style.display = 'none';
            
            if(document.getElementById('city_input')) document.getElementById('city_input').setAttribute('required', 'true');
            if(document.getElementById('office_input')) document.getElementById('office_input').setAttribute('required', 'true');
            if(document.getElementById('zip_input')) document.getElementById('zip_input').removeAttribute('required');
            if(document.getElementById('address_input')) document.getElementById('address_input').removeAttribute('required');
        } else {
            if(officeWrap) officeWrap.style.display = 'none';
            if(zipWrap) zipWrap.style.display = 'flex';
            if(addressWrap) addressWrap.style.display = 'flex';
            
            if(document.getElementById('city_input')) document.getElementById('city_input').setAttribute('required', 'true');
            if(document.getElementById('office_input')) document.getElementById('office_input').removeAttribute('required');
            if(document.getElementById('zip_input')) document.getElementById('zip_input').setAttribute('required', 'true');
            if(document.getElementById('address_input')) document.getElementById('address_input').setAttribute('required', 'true');
        }
        updateSummaryCourierText();
    }

    deliveryRadios.forEach(radio => radio.addEventListener('change', toggleDeliveryFields));
    toggleDeliveryFields(); 

    function restoreFormData() {
        const savedData = sessionStorage.getItem('artinnka_checkout_draft');
        if (savedData) {
            try {
                const data = JSON.parse(savedData);
                const form = document.getElementById('checkoutForm');
                if(!form) return;
                
                Object.keys(data).forEach(key => {
                    const inputs = form.querySelectorAll(`[name="${key}"]`);
                    if (inputs.length === 0) return;
                    
                    const type = inputs[0].type;
                    if (type === 'radio') {
                        inputs.forEach(input => { if (input.value === data[key]) input.checked = true; });
                    } else if (type === 'checkbox') {
                        inputs[0].checked = (data[key] === 'true' || data[key] === 'on');
                    } else {
                        inputs[0].value = data[key];
                    }
                });

                toggleDeliveryFields(); 
            } catch(e) { console.error("Грешка при връщане на данните:", e); }
            
            sessionStorage.removeItem('artinnka_checkout_draft'); 
        }
    }
    restoreFormData();

    const orderDetailsModal = document.getElementById('orderDetailsModal');
    const openOrderDetailsBtn = document.getElementById('openOrderDetailsBtn');
    const closeOrderDetailsBtn = document.getElementById('closeOrderDetailsBtn');

    if (openOrderDetailsBtn && orderDetailsModal) {
        openOrderDetailsBtn.addEventListener('click', () => {
            orderDetailsModal.classList.add('show');
            setTimeout(() => {
                document.querySelectorAll('.note-text-wrapper').forEach(wrapper => {
                    const btn = wrapper.nextElementSibling;
                    if (wrapper.scrollHeight > wrapper.clientHeight) {
                        btn.style.display = 'inline-block';
                    }
                });
            }, 100);
        });
        closeOrderDetailsBtn.addEventListener('click', () => orderDetailsModal.classList.remove('show'));
        orderDetailsModal.addEventListener('click', (e) => { if (e.target === orderDetailsModal) orderDetailsModal.classList.remove('show'); });
    }

    document.querySelectorAll('.btn-expand-note').forEach(btn => {
        btn.addEventListener('click', function() {
            const wrapper = this.previousElementSibling;
            wrapper.classList.toggle('expanded');
            this.innerText = wrapper.classList.contains('expanded') ? 'Скрий съобщението' : 'Виж цялото съобщение';
        });
    });

    const checkoutForm = document.getElementById('checkoutForm');
    const msgBox = document.getElementById('checkout-message');
    const submitBtn = document.getElementById('submitOrderBtn');
    
    const guestModal = document.getElementById('guestWarningModal');
    const closeGuestBtn = document.getElementById('closeGuestWarningBtn');
    const openLoginBtn = document.getElementById('openLoginFromGuestBtn'); 

    if (closeGuestBtn) {
        closeGuestBtn.addEventListener('click', () => guestModal.classList.remove('show'));
        guestModal.addEventListener('click', (e) => { if (e.target === guestModal) guestModal.classList.remove('show'); });
    }

    if (openLoginBtn) {
        openLoginBtn.addEventListener('click', () => {
            guestModal.classList.remove('show');
            const headerAuthBtn = document.getElementById('openAuthModal');
            if (headerAuthBtn) { headerAuthBtn.click(); } else { window.location.href = 'index.php'; }
        });
    }

    function showLocalError(sectionId, message) {
        const alertDiv = document.getElementById(sectionId);
        if (alertDiv) {
            alertDiv.innerHTML = `<i class="fas fa-exclamation-triangle"></i> ${message}`;
            alertDiv.style.display = 'block'; 
            alertDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }

    if(checkoutForm) {
        checkoutForm.addEventListener('submit', function(e) {
            e.preventDefault();

            document.querySelectorAll('.alert-msg').forEach(el => el.style.display = 'none');

            const fnameInput = document.querySelector('input[name="first_name"]');
            const lnameInput = document.querySelector('input[name="last_name"]');
            const phoneInput = document.querySelector('input[name="phone"]');
            const emailInput = document.querySelector('input[name="email"]');
            
            const fname = fnameInput ? fnameInput.value.trim() : '';
            const lname = lnameInput ? lnameInput.value.trim() : '';
            const phone = phoneInput ? phoneInput.value.trim() : '';
            const email = emailInput ? emailInput.value.trim() : '';
            
            if(!fname || !lname || !phone || !email) {
                showLocalError('alert-section-1', 'Моля, попълнете всички задължителни полета за контакт.');
                return;
            }

            const method = document.querySelector('input[name="delivery_method"]:checked');
            if(!method) {
                showLocalError('alert-section-2', 'Моля, изберете къде да бъде доставена пратката.');
                return;
            }

            const courier = document.querySelector('input[name="courier"]:checked');
            if(!courier) {
                showLocalError('alert-section-3', 'Моля, изберете куриер.'); 
                return;
            }

            if (method) {
                const cityInput = document.querySelector('input[name="city"]');
                const city = cityInput ? cityInput.value.trim() : '';
                if(!city) { 
                    showLocalError('alert-section-4', 'Моля, въведете град.'); 
                    return; 
                }
                
                if (method.value === 'office') {
                    const officeInput = document.querySelector('input[name="office_address"]');
                    const office = officeInput ? officeInput.value.trim() : '';
                    if(!office) { 
                        showLocalError('alert-section-5', 'Моля, въведете име или адрес на офис.'); 
                        return; 
                    }
                } else {
                    const zipInput = document.querySelector('input[name="zip_code"]');
                    const zip = zipInput ? zipInput.value.trim() : '';
                    if(!zip) { 
                        showLocalError('alert-section-6', 'Моля, въведете пощенски код.'); 
                        return; 
                    }
                    
                    const addrInput = document.querySelector('textarea[name="full_address"]');
                    const addr = addrInput ? addrInput.value.trim() : '';
                    if(!addr) { 
                        showLocalError('alert-section-7', 'Моля, въведете точен адрес.'); 
                        return; 
                    }
                } 
            }

            const payment = document.querySelector('input[name="payment_method"]:checked');
            if(!payment) {
                showLocalError('alert-section-8', 'Моля, изберете начин на плащане.');
                return;
            }

            const terms = document.querySelector('input[name="agree_terms"]');
            if(terms && !terms.checked) {
                showLocalError('checkout-message', 'За да продължите, трябва да се съгласите с Общите условия и Политиката за поверителност.');
                return;
            }

            if (typeof IS_LOGGED_IN !== 'undefined' && !IS_LOGGED_IN) {
                const draftData = {};
                new FormData(this).forEach((value, key) => { draftData[key] = value; });
                draftData['agree_terms'] = terms && terms.checked ? 'true' : 'false';
                sessionStorage.setItem('artinnka_checkout_draft', JSON.stringify(draftData));

                guestModal.classList.add('show');
                return;
            }

            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ОБРАБОТВАНЕ...';
            submitBtn.disabled = true;

            const formData = new FormData(this);

            fetch(this.action, { method: 'POST', body: formData })
            .then(async res => {
                const text = await res.text();
                try {
                    return JSON.parse(text); 
                } catch(e) {
                    console.error("Грешка от сървъра (Raw):", text);
                    let cleanText = text.replace(/(<([^>]+)>)/ig, "").trim().substring(0, 100);
                    throw new Error(cleanText ? `Сървърна грешка: ${cleanText}` : 'Невалиден отговор от сървъра.');
                }
            })
            .then(data => {
                if (data.status === 'success') {
                    if(msgBox) {
                        msgBox.className = 'alert-msg alert-success';
                        msgBox.style.background = '#e8f5e9';
                        msgBox.style.color = '#2ecc71';
                        msgBox.style.border = '1px solid #c8e6c9';
                        msgBox.innerHTML = '<i class="fas fa-check-circle"></i> Успешно изпратено! Обработваме...';
                        msgBox.style.display = 'block';
                    }
                    
                    // Показваме модала БЕЗ редирект!
                    setTimeout(() => { 
                        const successModal = document.getElementById('successOrderModal');
                        if (successModal) {
                            successModal.classList.add('show');
                        }
                    }, 1200);

                } else {
                    showLocalError('checkout-message', data.message);
                    submitBtn.innerHTML = 'ИЗПРАТИ ПОРЪЧКАТА'; submitBtn.disabled = false;
                }
            })
            .catch(err => {
                console.error(err);
                showLocalError('checkout-message', err.message || 'Проблем с връзката. Опитайте пак.');
                submitBtn.innerHTML = 'ИЗПРАТИ ПОРЪЧКАТА'; submitBtn.disabled = false;
            });
        });
    }
});