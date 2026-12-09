import { api, setCsrfToken } from './api.js';

const form = document.querySelector('#loginForm');
const errorBox = document.querySelector('#loginError');

form?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const button = form.querySelector('button[type="submit"]');
    const usernameInput = form.elements.username;
    const passwordInput = form.elements.password;
    if (!usernameInput || !passwordInput) return;
    if (errorBox) {
        errorBox.hidden = true;
        errorBox.textContent = '';
    }
    if (button) {
        button.disabled = true;
        button.textContent = 'Signing in…';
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
        }
        passwordInput.focus();
        if (button) {
            button.disabled = false;
            button.innerHTML = 'Sign in <span aria-hidden="true">→</span>';
        }
    }
});
