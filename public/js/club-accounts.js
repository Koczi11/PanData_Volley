(() => {
    function t(key, params, fallback) {
        return window.PanDataI18n ? window.PanDataI18n.t(key, params || null, fallback) : fallback;
    }

    const modal = document.getElementById('account-modal');
    if (!(modal instanceof HTMLElement)) {
        return;
    }

    const form = document.getElementById('account-form');
    const modalTitle = modal.querySelector('[data-modal-title]');
    const submitButton = modal.querySelector('[data-modal-submit]');
    const closeButtons = modal.querySelectorAll('[data-account-modal-close]');
    const openCreateButtons = document.querySelectorAll('[data-account-open-create]');
    const editButtons = document.querySelectorAll('[data-account-edit]');

    const csrfInput = modal.querySelector('[data-field-csrf]');
    const firstNameInput = modal.querySelector('[data-field-first-name]');
    const lastNameInput = modal.querySelector('[data-field-last-name]');
    const emailInput = modal.querySelector('[data-field-email]');
    const roleSelect = modal.querySelector('[data-field-role]');
    const localeSelect = modal.querySelector('[data-field-locale]');
    const passwordInput = modal.querySelector('[data-field-password]');
    const passwordLabel = modal.querySelector('[data-password-label]');
    const passwordHint = modal.querySelector('[data-password-hint]');
    const avatarInput = modal.querySelector('[data-account-avatar-input]');
    const avatarFilename = modal.querySelector('[data-account-avatar-filename]');
    const removeAvatarWrap = modal.querySelector('[data-remove-avatar-wrap]');
    const removeAvatarCheckbox = modal.querySelector('[data-field-remove-avatar]');

    const playerFieldsSection = modal.querySelector('[data-player-fields]');
    const positionSelect = modal.querySelector('[data-field-position]');
    const jerseyInput = modal.querySelector('[data-field-jersey]');
    const heightInput = modal.querySelector('[data-field-height]');
    const reachAttackInput = modal.querySelector('[data-field-reach-attack]');
    const reachBlockInput = modal.querySelector('[data-field-reach-block]');
    const dominantHandSelect = modal.querySelector('[data-field-dominant-hand]');
    const birthDateInput = modal.querySelector('[data-field-birth-date]');
    const playerStatusSelect = modal.querySelector('[data-field-player-status]');

    const createAction = modal.dataset.createAction || '/admin/accounts';
    const updateActionTemplate = modal.dataset.updateActionTemplate || '/admin/accounts/__ID__';
    const createCsrf = modal.dataset.createCsrf || '';
    const updateCsrf = modal.dataset.updateCsrf || '';
    const defaultAvatarHint = t('accounts.avatar_hint', null, 'JPG, PNG, WebP · max 2 MB');

    let lastTrigger = null;

    function syncPlayerFieldsVisibility() {
        const isPlayer = roleSelect instanceof HTMLSelectElement && roleSelect.value === 'player';
        if (playerFieldsSection instanceof HTMLElement) {
            playerFieldsSection.hidden = !isPlayer;
        }
        if (positionSelect instanceof HTMLSelectElement) {
            positionSelect.required = isPlayer;
        }
    }

    function clearValidationMarkers() {
        modal.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
        modal.querySelectorAll('[aria-invalid="true"]').forEach((el) => {
            el.removeAttribute('aria-invalid');
            el.removeAttribute('aria-describedby');
        });
        modal.querySelectorAll('.club-field__error').forEach((el) => el.remove());
    }

    function resetAvatarField() {
        if (avatarInput instanceof HTMLInputElement) {
            avatarInput.value = '';
        }
        if (avatarFilename) {
            avatarFilename.textContent = defaultAvatarHint;
        }
        if (removeAvatarCheckbox instanceof HTMLInputElement) {
            removeAvatarCheckbox.checked = false;
        }
    }

    function openModal(trigger = null) {
        if (trigger instanceof HTMLElement) {
            lastTrigger = trigger;
        }
        modal.hidden = false;
        document.body.classList.add('has-accounts-modal-open');
        if (firstNameInput instanceof HTMLInputElement) {
            firstNameInput.focus();
        }
    }

    function closeModal() {
        modal.hidden = true;
        document.body.classList.remove('has-accounts-modal-open');
        if (lastTrigger instanceof HTMLElement) {
            lastTrigger.focus();
            lastTrigger = null;
        }
    }

    function configureCreateMode() {
        clearValidationMarkers();
        resetAvatarField();

        if (form instanceof HTMLFormElement) {
            form.action = createAction;
        }
        if (csrfInput instanceof HTMLInputElement) {
            csrfInput.value = createCsrf;
        }
        if (modalTitle) {
            modalTitle.textContent = t('accounts.add_title', null, 'Add Account');
        }
        if (submitButton) {
            submitButton.textContent = t('accounts.submit_create', null, 'Create');
        }
        if (firstNameInput instanceof HTMLInputElement) {
            firstNameInput.value = '';
        }
        if (lastNameInput instanceof HTMLInputElement) {
            lastNameInput.value = '';
        }
        if (emailInput instanceof HTMLInputElement) {
            emailInput.value = '';
        }
        if (roleSelect instanceof HTMLSelectElement) {
            roleSelect.value = 'player';
        }
        if (localeSelect instanceof HTMLSelectElement) {
            localeSelect.value = 'en';
        }
        if (passwordInput instanceof HTMLInputElement) {
            passwordInput.value = '';
            passwordInput.required = true;
            passwordInput.placeholder = t('accounts.password_ph_create', null, 'Min. 8 chars with letters and numbers');
        }
        if (passwordLabel) {
            passwordLabel.textContent = t('accounts.password_temp', null, 'Temporary Password');
        }
        if (passwordHint) {
            passwordHint.textContent = t('accounts.password_hint_create', null, 'Minimum 8 characters containing at least one letter and one number.');
        }
        if (removeAvatarWrap instanceof HTMLElement) {
            removeAvatarWrap.hidden = true;
        }

        if (positionSelect instanceof HTMLSelectElement) {
            positionSelect.value = 'outside_hitter';
        }
        if (jerseyInput instanceof HTMLInputElement) {
            jerseyInput.value = '';
        }
        if (heightInput instanceof HTMLInputElement) {
            heightInput.value = '';
        }
        if (reachAttackInput instanceof HTMLInputElement) {
            reachAttackInput.value = '';
        }
        if (reachBlockInput instanceof HTMLInputElement) {
            reachBlockInput.value = '';
        }
        if (dominantHandSelect instanceof HTMLSelectElement) {
            dominantHandSelect.value = 'right';
        }
        if (birthDateInput instanceof HTMLInputElement) {
            birthDateInput.value = '';
        }
        if (playerStatusSelect instanceof HTMLSelectElement) {
            playerStatusSelect.value = 'active';
        }

        syncPlayerFieldsVisibility();
    }

    function configureEditMode(payload) {
        clearValidationMarkers();
        resetAvatarField();

        const userId = String(payload.id || '');
        if (form instanceof HTMLFormElement) {
            form.action = updateActionTemplate.replace('__ID__', encodeURIComponent(userId));
        }
        if (csrfInput instanceof HTMLInputElement) {
            csrfInput.value = updateCsrf;
        }
        if (modalTitle) {
            modalTitle.textContent = t('accounts.edit_title', null, 'Edit Account');
        }
        if (submitButton) {
            submitButton.textContent = t('accounts.submit_edit', null, 'Save Changes');
        }
        if (firstNameInput instanceof HTMLInputElement) {
            firstNameInput.value = payload.firstName || '';
        }
        if (lastNameInput instanceof HTMLInputElement) {
            lastNameInput.value = payload.lastName || '';
        }
        if (emailInput instanceof HTMLInputElement) {
            emailInput.value = payload.email || '';
        }
        if (roleSelect instanceof HTMLSelectElement) {
            roleSelect.value = payload.role || 'player';
        }
        if (localeSelect instanceof HTMLSelectElement) {
            localeSelect.value = payload.preferredLocale || 'en';
        }
        if (passwordInput instanceof HTMLInputElement) {
            passwordInput.value = '';
            passwordInput.required = false;
            passwordInput.placeholder = t('accounts.password_ph_edit', null, 'Leave blank to keep current password');
        }
        if (passwordLabel) {
            passwordLabel.textContent = t('accounts.password_new_opt', null, 'New Password (Optional)');
        }
        if (passwordHint) {
            passwordHint.textContent = t('accounts.password_hint_edit', null, 'Leave blank to keep existing password. Changing it revokes remembered sessions.');
        }
        if (removeAvatarWrap instanceof HTMLElement) {
            removeAvatarWrap.hidden = !payload.hasAvatar;
        }

        const profile = payload.profile || null;
        if (positionSelect instanceof HTMLSelectElement) {
            positionSelect.value = (profile && profile.position) ? profile.position : 'outside_hitter';
        }
        if (jerseyInput instanceof HTMLInputElement) {
            jerseyInput.value = (profile && profile.jerseyNumber) ? profile.jerseyNumber : '';
        }
        if (heightInput instanceof HTMLInputElement) {
            heightInput.value = (profile && profile.heightCm) ? profile.heightCm : '';
        }
        if (reachAttackInput instanceof HTMLInputElement) {
            reachAttackInput.value = (profile && profile.reachAttackCm) ? profile.reachAttackCm : '';
        }
        if (reachBlockInput instanceof HTMLInputElement) {
            reachBlockInput.value = (profile && profile.reachBlockCm) ? profile.reachBlockCm : '';
        }
        if (dominantHandSelect instanceof HTMLSelectElement) {
            dominantHandSelect.value = (profile && profile.dominantHand) ? profile.dominantHand : 'right';
        }
        if (birthDateInput instanceof HTMLInputElement) {
            birthDateInput.value = (profile && profile.birthDate) ? profile.birthDate : '';
        }
        if (playerStatusSelect instanceof HTMLSelectElement) {
            playerStatusSelect.value = (profile && profile.status) ? profile.status : 'active';
        }

        syncPlayerFieldsVisibility();
    }

    openCreateButtons.forEach((button) => {
        button.addEventListener('click', () => {
            configureCreateMode();
            openModal(button);
        });
    });

    editButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const rawJson = button.getAttribute('data-account-json');
            if (!rawJson) {
                return;
            }
            try {
                const payload = JSON.parse(rawJson);
                configureEditMode(payload);
                openModal(button);
            } catch {
                // Ignore malformed payload
            }
        });
    });

    closeButtons.forEach((button) => {
        button.addEventListener('click', closeModal);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.hidden) {
            event.preventDefault();
            closeModal();
        }
    });

    roleSelect?.addEventListener('change', syncPlayerFieldsVisibility);

    avatarInput?.addEventListener('change', () => {
        if (!(avatarInput instanceof HTMLInputElement) || !avatarFilename) {
            return;
        }
        const file = avatarInput.files && avatarInput.files.length > 0 ? avatarInput.files[0] : null;
        avatarFilename.textContent = file ? file.name : defaultAvatarHint;
    });

    syncPlayerFieldsVisibility();

    if (modal.dataset.openOnLoad === 'true') {
        openModal(null);
    }
})();
