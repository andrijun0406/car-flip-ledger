import { api, notify } from './api.js';
import { t } from './i18n.js';

const modal = document.querySelector('#profileModal');
const profileForm = document.querySelector('#profileDetailsForm');
const passwordForm = document.querySelector('#passwordChangeForm');
const fileInput = document.querySelector('#profileAvatarInput');
const profileAvatar = document.querySelector('#profileAvatar');
const detailsMessage = document.querySelector('#profileDetailsMessage');
const passwordMessage = document.querySelector('#passwordMessage');
let profile = null;
let detailsMessageKey = '';
let passwordMessageKey = '';
let previewUrl = '';

function initials(name) {
    return String(name || '').trim().slice(0, 1).toLocaleUpperCase() || 'U';
}

function showMessage(element, key, error = false) {
    element.textContent = t(key);
    element.classList.toggle('message-error', error);
    element.hidden = false;
}

function showAvatar(element, path, fallback) {
    element.replaceChildren();
    element.classList.toggle('avatar-has-photo', Boolean(path));
    if (!path) {
        element.textContent = fallback;
        return;
    }
    const image = document.createElement('img');
    image.src = path;
    image.alt = '';
    image.addEventListener('error', () => {
        element.classList.remove('avatar-has-photo');
        element.replaceChildren(document.createTextNode(fallback));
    }, { once: true });
    element.append(image);
}

function renderAvatars(data) {
    const fallback = initials(data.display_name);
    const avatarPath = typeof data.avatar_path === 'string'
        && /^uploads\/avatars\/[a-f0-9]{32}\.(jpg|png|webp)$/.test(data.avatar_path)
        ? data.avatar_path
        : '';
    showAvatar(document.querySelector('#sidebarAvatar'), avatarPath, fallback);
    showAvatar(document.querySelector('#topbarAvatar'), avatarPath, fallback);
    showAvatar(profileAvatar, avatarPath, fallback);
}

async function loadProfile() {
    const result = await api('api/profile.php');
    profile = result.profile;
    profileForm.elements.bank_name.value = profile.bank_name || '';
    profileForm.elements.bank_account_number.value = profile.bank_account_number || '';
    profileForm.elements.bank_account_holder.value = profile.bank_account_holder || '';
    renderAvatars(profile);
}

document.querySelectorAll('[data-open-profile]').forEach((button) => {
    button.addEventListener('click', async () => {
        modal.showModal();
        try {
            await loadProfile();
        } catch (error) {
            notify(error.message, true);
        }
    });
});

document.querySelector('#closeProfileModal').addEventListener('click', () => modal.close());

fileInput.addEventListener('change', () => {
    const file = fileInput.files?.[0];
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    previewUrl = '';
    if (!file) {
        if (profile) renderAvatars(profile);
        return;
    }
    previewUrl = URL.createObjectURL(file);
    showAvatar(profileAvatar, previewUrl, initials(profile?.display_name));
});

profileForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    detailsMessage.hidden = true;
    const submit = profileForm.querySelector('button[type="submit"]');
    submit.disabled = true;
    const formData = new FormData(profileForm);
    formData.set('_action', 'save_profile');
    try {
        const result = await api('api/profile.php', { method: 'POST', body: formData });
        profile = result.profile;
        renderAvatars(profile);
        showMessage(detailsMessage, 'profile_saved');
        detailsMessageKey = 'profile_saved';
        notify(t('profile_saved'));
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = '';
        fileInput.value = '';
    } catch (error) {
        detailsMessage.textContent = error.message;
        detailsMessage.classList.add('message-error');
        detailsMessage.hidden = false;
        detailsMessageKey = '';
    } finally {
        submit.disabled = false;
    }
});

passwordForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    passwordMessage.hidden = true;
    const formData = new FormData(passwordForm);
    const submit = passwordForm.querySelector('button[type="submit"]');
    submit.disabled = true;
    try {
        await api('api/profile.php', {
            method: 'POST',
            body: JSON.stringify({
                _action: 'change_password',
                current_password: formData.get('current_password'),
                new_password: formData.get('new_password'),
                confirm_password: formData.get('confirm_password'),
            }),
        });
        passwordForm.reset();
        showMessage(passwordMessage, 'password_updated');
        passwordMessageKey = 'password_updated';
        notify(t('password_updated'));
    } catch (error) {
        passwordMessage.textContent = error.message;
        passwordMessage.classList.add('message-error');
        passwordMessage.hidden = false;
        passwordMessageKey = '';
    } finally {
        submit.disabled = false;
    }
});

document.addEventListener('cfl:languagechange', () => {
    if (detailsMessageKey) showMessage(detailsMessage, detailsMessageKey);
    if (passwordMessageKey) showMessage(passwordMessage, passwordMessageKey);
});

loadProfile().catch((error) => notify(error.message, true));

