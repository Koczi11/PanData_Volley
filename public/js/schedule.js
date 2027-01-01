(() => {
    function t(key, params, fallback) {
        return window.PanDataI18n ? window.PanDataI18n.t(key, params || null, fallback) : fallback;
    }

    const mobileDayButtons = document.querySelectorAll('[data-mobile-day-btn]');
    const mobileDayPanels = document.querySelectorAll('[data-mobile-day-panel]');

    function selectMobileDay(targetDate) {
        if (!targetDate) {
            return;
        }

        mobileDayButtons.forEach((btn) => {
            const isSelected = btn.getAttribute('data-mobile-day-btn') === targetDate;
            btn.classList.toggle('is-selected', isSelected);
            btn.setAttribute('aria-pressed', String(isSelected));
        });

        mobileDayPanels.forEach((panel) => {
            const isSelected = panel.getAttribute('data-mobile-day-panel') === targetDate;
            panel.hidden = !isSelected;
        });
    }

    mobileDayButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            selectMobileDay(btn.getAttribute('data-mobile-day-btn'));
        });
    });

    function parseEventPayload(element) {
        const raw = element.getAttribute('data-event-json');
        if (!raw) {
            return null;
        }

        try {
            const parsed = JSON.parse(raw);
            return parsed && typeof parsed === 'object' ? parsed : null;
        } catch (error) {
            return null;
        }
    }

    // Coach Create/Edit Modal
    const coachModal = document.getElementById('schedule-modal');
    const eventForm = document.getElementById('schedule-event-form');
    const deleteForm = document.querySelector('[data-delete-form]');

    if (coachModal && eventForm) {
        const createAction = coachModal.getAttribute('data-create-action') || '/coach/schedule';
        const updateActionTemplate = coachModal.getAttribute('data-update-action-template') || '/coach/schedule/__ID__';
        const deleteActionTemplate = coachModal.getAttribute('data-delete-action-template') || '/coach/schedule/__ID__/delete';
        const createCsrf = coachModal.getAttribute('data-create-csrf') || '';
        const updateCsrf = coachModal.getAttribute('data-update-csrf') || '';
        const defaultDate = coachModal.getAttribute('data-default-date') || '';

        const modalTitleEl = coachModal.querySelector('[data-modal-title]');
        const modalSubmitEl = coachModal.querySelector('[data-modal-submit]');
        const csrfInput = eventForm.querySelector('[data-field-csrf]');
        const titleInput = eventForm.querySelector('[data-field-title]');
        const typeInput = eventForm.querySelector('[data-field-type]');
        const dateInput = eventForm.querySelector('[data-field-date]');
        const startTimeInput = eventForm.querySelector('[data-field-start-time]');
        const endTimeInput = eventForm.querySelector('[data-field-end-time]');
        const locationInput = eventForm.querySelector('[data-field-location]');
        const notesInput = eventForm.querySelector('[data-field-notes]');

        let lastTrigger = null;

        function clearValidationState() {
            eventForm.querySelectorAll('.schedule-field__error').forEach((el) => el.remove());
            eventForm.querySelectorAll('.is-invalid').forEach((el) => {
                el.classList.remove('is-invalid');
                el.removeAttribute('aria-invalid');
                el.removeAttribute('aria-describedby');
            });
        }

        function openCoachModal() {
            coachModal.hidden = false;
            if (titleInput instanceof HTMLInputElement) {
                titleInput.focus();
            }
        }

        function closeCoachModal() {
            coachModal.hidden = true;
            if (lastTrigger instanceof HTMLElement) {
                lastTrigger.focus();
                lastTrigger = null;
            }
        }

        function getActiveSelectedDate() {
            const activeBtn = document.querySelector('.schedule-day-strip__btn.is-selected, .schedule-mini-month__btn.is-selected');
            return activeBtn?.getAttribute('data-mobile-day-btn') || defaultDate;
        }

        function openCreateMode(presetDate, trigger) {
            lastTrigger = trigger || null;
            clearValidationState();

            eventForm.action = createAction;
            if (csrfInput instanceof HTMLInputElement) {
                csrfInput.value = createCsrf;
            }
            if (modalTitleEl) {
                modalTitleEl.textContent = t('schedule.create_title', null, 'Add Event');
            }
            if (modalSubmitEl) {
                modalSubmitEl.textContent = t('schedule.create_submit', null, 'Create Event');
            }
            if (titleInput instanceof HTMLInputElement) {
                titleInput.value = '';
            }
            if (typeInput instanceof HTMLSelectElement) {
                typeInput.value = 'training';
            }
            if (dateInput instanceof HTMLInputElement) {
                dateInput.value = presetDate || getActiveSelectedDate();
            }
            if (startTimeInput instanceof HTMLInputElement) {
                startTimeInput.value = '17:00';
            }
            if (endTimeInput instanceof HTMLInputElement) {
                endTimeInput.value = '';
            }
            if (locationInput instanceof HTMLInputElement) {
                locationInput.value = '';
            }
            if (notesInput instanceof HTMLTextAreaElement) {
                notesInput.value = '';
            }
            if (deleteForm instanceof HTMLFormElement) {
                deleteForm.hidden = true;
            }

            openCoachModal();
        }

        function openEditMode(payload, trigger) {
            lastTrigger = trigger || null;
            clearValidationState();

            const eventId = String(payload.id || '');
            eventForm.action = updateActionTemplate.replace('__ID__', encodeURIComponent(eventId));
            if (csrfInput instanceof HTMLInputElement) {
                csrfInput.value = updateCsrf;
            }
            if (modalTitleEl) {
                modalTitleEl.textContent = t('schedule.edit_title', null, 'Edit Event');
            }
            if (modalSubmitEl) {
                modalSubmitEl.textContent = t('schedule.edit_submit', null, 'Save Event');
            }
            if (titleInput instanceof HTMLInputElement) {
                titleInput.value = String(payload.title || '');
            }
            if (typeInput instanceof HTMLSelectElement) {
                typeInput.value = String(payload.event_type || 'training');
            }
            if (dateInput instanceof HTMLInputElement) {
                dateInput.value = String(payload.event_date || defaultDate);
            }
            if (startTimeInput instanceof HTMLInputElement) {
                startTimeInput.value = String(payload.start_time || '');
            }
            if (endTimeInput instanceof HTMLInputElement) {
                endTimeInput.value = String(payload.end_time || '');
            }
            if (locationInput instanceof HTMLInputElement) {
                locationInput.value = String(payload.location || '');
            }
            if (notesInput instanceof HTMLTextAreaElement) {
                notesInput.value = String(payload.notes || '');
            }
            if (deleteForm instanceof HTMLFormElement) {
                deleteForm.action = deleteActionTemplate.replace('__ID__', encodeURIComponent(eventId));
                deleteForm.hidden = false;
            }

            openCoachModal();
        }

        document.querySelectorAll('[data-schedule-open-create]').forEach((btn) => {
            btn.addEventListener('click', () => {
                openCreateMode('', btn);
            });
        });

        document.querySelectorAll('[data-schedule-open-create-date]').forEach((btn) => {
            btn.addEventListener('click', () => {
                openCreateMode(btn.getAttribute('data-schedule-open-create-date') || '', btn);
            });
        });

        document.querySelectorAll('[data-schedule-edit]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const payload = parseEventPayload(btn);
                if (payload) {
                    openEditMode(payload, btn);
                }
            });
        });

        coachModal.querySelectorAll('[data-schedule-modal-close]').forEach((el) => {
            el.addEventListener('click', closeCoachModal);
        });

        deleteForm?.addEventListener('submit', (event) => {
            if (!window.confirm(t('schedule.confirm_delete', null, 'Delete this schedule event?'))) {
                event.preventDefault();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !coachModal.hidden) {
                closeCoachModal();
            }
        });

        if (coachModal.getAttribute('data-open-on-load') === 'true' && titleInput instanceof HTMLInputElement) {
            titleInput.focus();
        }
    }

    // Read-Only Detail Modal (Analyst & Player)
    const detailModal = document.getElementById('schedule-detail-modal');
    if (detailModal) {
        const detailTypeEl = detailModal.querySelector('[data-detail-type]');
        const detailTitleEl = detailModal.querySelector('[data-detail-title]');
        const detailDateEl = detailModal.querySelector('[data-detail-date]');
        const detailTimeEl = detailModal.querySelector('[data-detail-time]');
        const detailLocationEl = detailModal.querySelector('[data-detail-location]');
        const detailNotesWrap = detailModal.querySelector('[data-detail-notes-wrap]');
        const detailNotesEl = detailModal.querySelector('[data-detail-notes]');

        let lastTrigger = null;

        function closeDetailModal() {
            detailModal.hidden = true;
            if (lastTrigger instanceof HTMLElement) {
                lastTrigger.focus();
                lastTrigger = null;
            }
        }

        document.querySelectorAll('[data-schedule-view]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const payload = parseEventPayload(btn);
                if (!payload) {
                    return;
                }

                lastTrigger = btn;
                if (detailTypeEl) {
                    detailTypeEl.textContent = String(payload.event_type_label || t('schedule.view_title', null, 'Event Details'));
                }
                if (detailTitleEl) {
                    detailTitleEl.textContent = String(payload.title || t('schedule.view_title', null, 'Event Details'));
                }
                if (detailDateEl) {
                    detailDateEl.textContent = String(payload.event_date || '—');
                }
                if (detailTimeEl) {
                    detailTimeEl.textContent = String(payload.time_range || '—');
                }
                if (detailLocationEl) {
                    const loc = String(payload.location || '').trim();
                    detailLocationEl.textContent = loc !== '' ? loc : '—';
                }

                const notes = String(payload.notes || '').trim();
                if (detailNotesWrap instanceof HTMLElement && detailNotesEl) {
                    detailNotesWrap.hidden = notes === '';
                    detailNotesEl.textContent = notes;
                }

                detailModal.hidden = false;
                const closeBtn = detailModal.querySelector('.schedule-modal__close');
                if (closeBtn instanceof HTMLElement) {
                    closeBtn.focus();
                }
            });
        });

        detailModal.querySelectorAll('[data-detail-modal-close]').forEach((el) => {
            el.addEventListener('click', closeDetailModal);
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !detailModal.hidden) {
                closeDetailModal();
            }
        });
    }
})();
