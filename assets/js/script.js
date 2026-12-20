const menuToggle = document.querySelector('.menu-toggle');
const mainNav = document.querySelector('.main-nav');

if (menuToggle && mainNav) {
    menuToggle.addEventListener('click', () => {
        const isOpen = menuToggle.getAttribute('aria-expanded') === 'true';
        menuToggle.setAttribute('aria-expanded', String(!isOpen));
        menuToggle.setAttribute('aria-label', isOpen ? 'Open navigation' : 'Close navigation');
        mainNav.classList.toggle('is-open', !isOpen);
    });

    mainNav.addEventListener('click', (event) => {
        if (event.target.closest('a')) {
            menuToggle.setAttribute('aria-expanded', 'false');
            menuToggle.setAttribute('aria-label', 'Open navigation');
            mainNav.classList.remove('is-open');
        }
    });
}

const contactForm = document.querySelector('.contact-form');
if (contactForm) {
    contactForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const form = event.currentTarget;
        const submitButton = form.querySelector('button[type="submit"]');
        const statusEl = document.getElementById('contact-result');

        if (!submitButton || !statusEl) {
            form.submit();
            return;
        }

        statusEl.textContent = 'Sending…';
        submitButton.disabled = true;

        try {
            const recaptchaSiteKey = form.dataset.recaptchaSiteKey;
            const formData = new FormData(form);
            if (recaptchaSiteKey) {
                if (!window.grecaptcha) {
                    throw new Error('reCAPTCHA did not load.');
                }

                const token = await new Promise((resolve, reject) => {
                    window.grecaptcha.ready(() => {
                        window.grecaptcha
                            .execute(recaptchaSiteKey, {
                                action: form.dataset.recaptchaAction || 'contact'
                            })
                            .then(resolve, reject);
                    });
                });
                formData.set('recaptcha_token', token);
            }

            const response = await fetch(form.action, {
                method: 'POST',
                body: formData
            });
            statusEl.textContent = await response.text();
            if (response.ok) {
                form.reset();
            }
        } catch (error) {
            console.error(error);
            statusEl.textContent = 'An error occurred while sending your message. Please refresh and try again.';
        } finally {
            submitButton.disabled = false;
        }
    });
}

const year = document.querySelector('#year');
if (year) {
    year.textContent = new Date().getFullYear();
}

const planSelect = document.querySelector('#plan');
const requestedPlan = new URLSearchParams(window.location.search).get('plan');
if (planSelect && requestedPlan) {
    const matchingOption = Array.from(planSelect.options).find(
        (option) => option.value.toLowerCase() === requestedPlan.toLowerCase()
    );
    if (matchingOption) {
        planSelect.value = matchingOption.value;
    }
}
