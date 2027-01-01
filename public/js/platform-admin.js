function tr(key, fallback) {
    return window.PanDataI18n ? window.PanDataI18n.t(key, null, fallback) : fallback;
}

function showPlatformToast(message, isError = false) {
    const existing = document.querySelector('[data-platform-toast]');
    if (existing) {
        existing.remove();
    }

    const toast = document.createElement('div');
    toast.setAttribute('role', isError ? 'alert' : 'status');
    toast.setAttribute('aria-live', 'polite');
    toast.setAttribute('data-platform-toast', '');
    toast.className = `platform-toast ${isError ? 'platform-toast--error' : 'platform-toast--success'}`;
    toast.textContent = message;
    document.body.appendChild(toast);

    window.setTimeout(() => {
        if (toast.isConnected) {
            toast.remove();
        }
    }, 4500);
}

function transliterateSlug(value) {
    const map = {
        ą: 'a', ć: 'c', ę: 'e', ł: 'l', ń: 'n', ó: 'o', ś: 's', ź: 'z', ż: 'z',
        Ą: 'a', Ć: 'c', Ę: 'e', Ł: 'l', Ń: 'n', Ó: 'o', Ś: 's', Ź: 'z', Ż: 'z',
    };

    const transliterated = value.replace(/[ąćęłńóśźżĄĆĘŁŃÓŚŹŻ]/g, (ch) => map[ch] ?? ch);
    return transliterated
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

function updateClubKpiCounters(wasActive, isNowActive) {
    if (wasActive === isNowActive) {
        return;
    }

    const activeEl = document.querySelector('[data-kpi-active-clubs]');
    const inactiveEl = document.querySelector('[data-kpi-inactive-clubs]');
    if (!activeEl || !inactiveEl) {
        return;
    }

    const activeCount = Number.parseInt(activeEl.textContent ?? '0', 10);
    const inactiveCount = Number.parseInt(inactiveEl.textContent ?? '0', 10);
    if (Number.isNaN(activeCount) || Number.isNaN(inactiveCount)) {
        return;
    }

    if (isNowActive) {
        activeEl.textContent = String(activeCount + 1);
        inactiveEl.textContent = String(Math.max(0, inactiveCount - 1));
    } else {
        activeEl.textContent = String(Math.max(0, activeCount - 1));
        inactiveEl.textContent = String(inactiveCount + 1);
    }
}

async function postPlatformToggle(url, csrfToken) {
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-Token': csrfToken,
        },
    });

    const data = await response.json().catch(() => null);
    if (!response.ok) {
        const errMessage = data?.error?.message ?? `Request failed with HTTP ${response.status}.`;
        throw new Error(errMessage);
    }

    return data;
}

document.querySelectorAll('[data-toggle-club]').forEach((button) => {
    button.addEventListener('click', async () => {
        const clubId = button.getAttribute('data-club-id');
        const csrfToken = button.getAttribute('data-csrf-token') ?? '';
        const wasActive = button.getAttribute('data-active') === '1';
        if (!clubId) {
            return;
        }

        button.disabled = true;
        try {
            const payload = await postPlatformToggle(`/api/platform/clubs/${clubId}/toggle`, csrfToken);
            const isNowActive = Boolean(payload?.club?.isActive);
            const isDetailButton = button.textContent?.includes('Club') ?? false;

            button.setAttribute('data-active', isNowActive ? '1' : '0');
            button.textContent = isNowActive
                ? tr(isDetailButton ? 'platform.deactivate_club' : 'platform.deactivate', isDetailButton ? 'Deactivate Club' : 'Deactivate')
                : tr(isDetailButton ? 'platform.activate_club' : 'platform.activate', isDetailButton ? 'Activate Club' : 'Activate');
            button.classList.toggle('platform-btn--danger-outline', isNowActive);
            button.classList.toggle('platform-btn--success-outline', !isNowActive);

            document.querySelectorAll(`[data-club-status-badge="${clubId}"]`).forEach((badge) => {
                badge.textContent = isNowActive ? tr('platform.active', 'Active') : tr('platform.inactive', 'Inactive');
                badge.classList.toggle('platform-badge--success', isNowActive);
                badge.classList.toggle('platform-badge--muted', !isNowActive);
            });

            updateClubKpiCounters(wasActive, isNowActive);
            showPlatformToast(payload?.message ?? tr('platform.club_updated', 'Club status updated.'));
        } catch (error) {
            showPlatformToast(error instanceof Error ? error.message : tr('platform.toggle_failed', 'Unable to toggle club status.'), true);
        } finally {
            button.disabled = false;
        }
    });
});

document.querySelectorAll('[data-toggle-user]').forEach((button) => {
    button.addEventListener('click', async () => {
        const userId = button.getAttribute('data-user-id');
        const csrfToken = button.getAttribute('data-csrf-token') ?? '';
        if (!userId) {
            return;
        }

        button.disabled = true;
        try {
            const payload = await postPlatformToggle(`/api/platform/users/${userId}/toggle`, csrfToken);
            const isNowActive = Boolean(payload?.user?.isActive);

            button.setAttribute('data-active', isNowActive ? '1' : '0');
            button.textContent = isNowActive ? tr('platform.deactivate', 'Deactivate') : tr('platform.activate', 'Activate');
            button.classList.toggle('platform-btn--danger-outline', isNowActive);
            button.classList.toggle('platform-btn--success-outline', !isNowActive);

            document.querySelectorAll(`[data-user-status-badge="${userId}"]`).forEach((badge) => {
                badge.textContent = isNowActive ? tr('platform.active', 'Active') : tr('platform.inactive', 'Inactive');
                badge.classList.toggle('platform-badge--success', isNowActive);
                badge.classList.toggle('platform-badge--muted', !isNowActive);
            });

            showPlatformToast(payload?.message ?? tr('platform.account_updated', 'Account status updated.'));
        } catch (error) {
            showPlatformToast(error instanceof Error ? error.message : tr('platform.toggle_failed', 'Unable to toggle account status.'), true);
        } finally {
            button.disabled = false;
        }
    });
});

const clubCreateForm = document.querySelector('[data-club-create-form]');
if (clubCreateForm) {
    const nameInput = clubCreateForm.querySelector('[data-slug-source]');
    const slugInput = clubCreateForm.querySelector('[data-slug-target]');

    if (nameInput instanceof HTMLInputElement && slugInput instanceof HTMLInputElement) {
        let slugManuallyEdited = slugInput.value.trim() !== '';

        slugInput.addEventListener('input', () => {
            slugManuallyEdited = slugInput.value.trim() !== '';
        });

        nameInput.addEventListener('input', () => {
            if (!slugManuallyEdited) {
                slugInput.value = transliterateSlug(nameInput.value);
            }
        });
    }
}

document.querySelectorAll('[data-copy-value]').forEach((button) => {
    button.addEventListener('click', async () => {
        const value = button.getAttribute('data-copy-value') ?? '';
        if (!value || !navigator.clipboard) {
            return;
        }

        try {
            await navigator.clipboard.writeText(value);
            showPlatformToast(tr('common.copied', 'Copied'));
        } catch {
            showPlatformToast(tr('common.error_generic', 'Clipboard copy failed.'), true);
        }
    });
});
