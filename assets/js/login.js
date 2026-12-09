import { api, setCsrfToken } from './api.js';

const form = document.querySelector('#loginForm');
const errorBox = document.querySelector('#loginError');

form?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const button = form.querySelector('button[type="submit"]');
    errorBox.hidden = true;
    button.disabled = true;
    button.textContent = 'Signing in…';
    try {
        const result = await api('api/auth.php', {
            method: 'POST',
            body: JSON.stringify({
                action: 'login',
                username: form.elements.username.value.trim(),
                password: form.elements.password.value,
            }),
        });
        setCsrfToken(result.csrf_token);
        window.location.assign('dashboard.php');
    } catch (error) {
        errorBox.textContent = error.message;
        errorBox.hidden = false;
        button.disabled = false;
        button.innerHTML = 'Sign in <span aria-hidden="true">→</span>';
    }
});
