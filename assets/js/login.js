import { api, setCsrfToken } from './api.js';
import { t, translationKeyForText } from './i18n.js';

const form = document.querySelector('#loginForm');
const errorBox = document.querySelector('#loginError');
const submitButton = form?.querySelector('button[type="submit"]');
let loginErrorKey = '';

document.querySelectorAll('.showcase-card img').forEach((image) => {
    image.addEventListener('error', () => {
        const fallback = image.dataset.fallback;
        if (fallback && image.getAttribute('src') !== fallback) image.src = fallback;
    }, { once: true });
    const photo = image.dataset.photo;
    if (photo) image.src = photo;
});

form?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const usernameInput = form.elements.username;
    const passwordInput = form.elements.password;
    if (!usernameInput || !passwordInput) return;
    if (errorBox) {
        errorBox.hidden = true;
        errorBox.textContent = '';
        loginErrorKey = '';
    }
    if (submitButton) {
        submitButton.disabled = true;
        submitButton.querySelector('[data-i18n]')?.replaceChildren(t('sign_in_pending'));
    }
    try {
        const result = await api('api/auth.php', {
            method: 'POST',
            body: JSON.stringify({
                action: 'login',
                username: usernameInput.value.trim(),
                password: passwordInput.value,
            }),
        });
        if (typeof result.csrf_token === 'string') setCsrfToken(result.csrf_token);
        window.location.assign('dashboard.php');
    } catch (error) {
        if (errorBox) {
            errorBox.textContent = error.message;
            errorBox.hidden = false;
            loginErrorKey = translationKeyForText(error.message);
        }
        passwordInput.focus();
        if (submitButton) {
            submitButton.disabled = false;
            submitButton.innerHTML = `<span data-i18n="sign_in">${t('sign_in')}</span> <span aria-hidden="true">→</span>`;
        }
    }
});

document.addEventListener('cfl:languagechange', () => {
    if (!submitButton) return;
    submitButton.querySelector('[data-i18n]')?.replaceChildren(t(submitButton.disabled ? 'sign_in_pending' : 'sign_in'));
    if (errorBox && !errorBox.hidden && loginErrorKey) errorBox.textContent = t(loginErrorKey);
});
