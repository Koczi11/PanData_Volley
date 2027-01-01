(() => {
    const editToggle = document.querySelector('[data-club-edit-toggle]');
    const editCancelButtons = document.querySelectorAll('[data-club-edit-cancel]');
    const editPanel = document.getElementById('club-edit-panel');
    const clubNameInput = document.getElementById('club-name');

    function setEditPanelOpen(isOpen, restoreFocus = false) {
        if (!editPanel || !editToggle) {
            return;
        }

        editPanel.hidden = !isOpen;
        editToggle.setAttribute('aria-expanded', String(isOpen));

        if (isOpen && clubNameInput instanceof HTMLInputElement) {
            clubNameInput.focus();
        } else if (!isOpen && restoreFocus && editToggle instanceof HTMLElement) {
            editToggle.focus();
        }
    }

    editToggle?.addEventListener('click', () => {
        const isCurrentlyOpen = editPanel ? !editPanel.hidden : false;
        setEditPanelOpen(!isCurrentlyOpen, isCurrentlyOpen);
    });

    editCancelButtons.forEach((button) => {
        button.addEventListener('click', () => {
            setEditPanelOpen(false, true);
        });
    });

    editPanel?.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !editPanel.hidden) {
            event.preventDefault();
            setEditPanelOpen(false, true);
        }
    });

    const logoInput = document.querySelector('[data-club-logo-input]');
    const logoFilename = document.querySelector('[data-club-logo-filename]');

    logoInput?.addEventListener('change', () => {
        if (!(logoInput instanceof HTMLInputElement) || !logoFilename) {
            return;
        }

        const file = logoInput.files && logoInput.files.length > 0 ? logoInput.files[0] : null;
        const hint = window.PanDataI18n ? window.PanDataI18n.t('club.logo_hint', null, 'JPG, PNG, WebP · max 2 MB') : 'JPG, PNG, WebP · max 2 MB';
        logoFilename.textContent = file ? file.name : hint;
    });
})();
