import { currentLanguage, localizedMessage, t, translationKeyForText } from './i18n.js';

let csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
let toastLanguageListenerAttached = false;

export function setCsrfToken(token) {
    csrfToken = token;
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta) meta.content = token;
}

export const formatIDR = (value) => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
}).format(Number(value || 0));

export const formatNumber = (value) => new Intl.NumberFormat('id-ID', {
    maximumFractionDigits: 0,
}).format(Number(value || 0));

export const escapeHTML = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
})[char]);

export async function api(url, options = {}) {
    const headers = new Headers(options.headers || {});
    if (options.body && !(options.body instanceof FormData)) {
        headers.set('Content-Type', 'application/json');
    }
    if (['POST', 'PUT', 'PATCH', 'DELETE'].includes((options.method || 'GET').toUpperCase())) {
        headers.set('X-CSRF-Token', csrfToken);
    }
    const response = await fetch(url, { credentials: 'same-origin', ...options, headers });
    const contentType = response.headers.get('content-type') || '';
    const result = contentType.includes('application/json') ? await response.json() : null;
    if (!response.ok) {
        throw new Error(localizedMessage(result?.error || `Request failed (${response.status}).`));
    }
    return result;
}

export function formatDate(value) {
    if (!value) return '—';
    const date = new Date(`${String(value).slice(0, 10)}T12:00:00`);
    return new Intl.DateTimeFormat(currentLanguage() === 'id' ? 'id-ID' : 'en-GB', {
        day: '2-digit', month: 'short', year: 'numeric',
    }).format(date);
}

export function transactionLabel(type) {
    return ({
        car_purchase: t('car_purchase'),
        car_expense: t('car_expense'),
        car_sale: t('car_sale'),
        capital_in: t('capital_in'),
        capital_out: t('capital_out'),
    })[type] || type;
}

export function notify(message, error = false) {
    const toast = document.querySelector('#toast');
    if (!toast) return;
    toast.textContent = message;
    toast.dataset.i18nKey = translationKeyForText(message);
    toast.classList.toggle('toast-error', error);
    toast.classList.add('toast-visible');
    if (!toastLanguageListenerAttached) {
        document.addEventListener('cfl:languagechange', () => {
            const key = toast.dataset.i18nKey;
            if (toast.classList.contains('toast-visible') && key) toast.textContent = t(key);
        });
        toastLanguageListenerAttached = true;
    }
    window.clearTimeout(notify.timeout);
    notify.timeout = window.setTimeout(() => toast.classList.remove('toast-visible'), 3500);
}
