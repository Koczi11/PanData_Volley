const passwordToggle = document.querySelector('[data-password-toggle]');
const passwordCancel = document.querySelector('[data-password-cancel]');
const passwordPanel = document.getElementById('profile-password-panel');
const currentPasswordInput = document.getElementById('current-password');

function setPasswordPanelOpen(isOpen) {
    if (!passwordPanel || !passwordToggle) {
        return;
    }

    passwordPanel.hidden = !isOpen;
    passwordToggle.setAttribute('aria-expanded', String(isOpen));

    if (isOpen && currentPasswordInput instanceof HTMLInputElement) {
        currentPasswordInput.focus();
    }
}

passwordToggle?.addEventListener('click', () => {
    const isCurrentlyOpen = passwordPanel ? !passwordPanel.hidden : false;
    setPasswordPanelOpen(!isCurrentlyOpen);
});

passwordCancel?.addEventListener('click', () => {
    setPasswordPanelOpen(false);
    passwordToggle?.focus();
});

const avatarInput = document.querySelector('[data-avatar-input]');
const avatarFilename = document.querySelector('[data-avatar-filename]');
const avatarSubmit = document.querySelector('[data-avatar-submit]');

avatarInput?.addEventListener('change', () => {
    if (!(avatarInput instanceof HTMLInputElement)) {
        return;
    }

    const file = avatarInput.files && avatarInput.files.length > 0 ? avatarInput.files[0] : null;
    if (avatarFilename) {
        const hint = window.PanDataI18n ? window.PanDataI18n.t('accounts.avatar_hint', null, 'JPG, PNG, WebP · max 2 MB') : 'JPG, PNG, WebP · max 2 MB';
        avatarFilename.textContent = file ? file.name : hint;
    }
    avatarSubmit?.classList.toggle('is-ready', Boolean(file));
});

const themeButtons = document.querySelectorAll('[data-theme-choice]');
const navbarThemeToggle = document.querySelector('.theme-toggle');

function getActiveTheme() {
    return document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light';
}

function syncThemeChoiceButtons() {
    const activeTheme = getActiveTheme();

    themeButtons.forEach((button) => {
        const isActive = button.getAttribute('data-theme-choice') === activeTheme;
        button.classList.toggle('is-active', isActive);
        button.setAttribute('aria-pressed', String(isActive));
    });

    if (navbarThemeToggle) {
        const isDark = activeTheme === 'dark';
        const i18n = window.PanDataI18n;
        const label = isDark
            ? (i18n ? i18n.t('theme.enable_light', null, 'Enable light mode') : 'Enable light mode')
            : (i18n ? i18n.t('theme.enable_dark', null, 'Enable dark mode') : 'Enable dark mode');
        navbarThemeToggle.setAttribute('aria-pressed', String(isDark));
        navbarThemeToggle.setAttribute('aria-label', label);
    }
}

themeButtons.forEach((button) => {
    button.addEventListener('click', () => {
        const choice = button.getAttribute('data-theme-choice');
        if (choice !== 'light' && choice !== 'dark') {
            return;
        }

        document.documentElement.dataset.theme = choice;
        try {
            localStorage.setItem('theme', choice);
        } catch (error) {
            // Theme still applies for the active document.
        }

        syncThemeChoiceButtons();
    });
});

if (typeof MutationObserver !== 'undefined') {
    const observer = new MutationObserver(() => {
        syncThemeChoiceButtons();
    });
    observer.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['data-theme'],
    });
}

syncThemeChoiceButtons();
