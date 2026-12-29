(function () {
    const statusLabels = {
        scheduled: 'Scheduled',
        live: 'Live',
        finished: 'Finished',
        cancelled: 'Cancelled',
    };

    const analysisBadgeClasses = {
        completed: 'matches-badge--success',
        in_progress: 'matches-badge--action',
        not_started: 'matches-badge--muted',
    };

    function createEl(tag, className, text) {
        const el = document.createElement(tag);
        if (className) {
            el.className = className;
        }
        if (text !== undefined && text !== null) {
            el.textContent = String(text);
        }
        return el;
    }

    function createIcon(classes) {
        const icon = createEl('i', classes);
        icon.setAttribute('aria-hidden', 'true');
        return icon;
    }

    function createTrashSvg() {
        const svgNs = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(svgNs, 'svg');
        svg.setAttribute('width', '13');
        svg.setAttribute('height', '13');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '2');
        svg.setAttribute('stroke-linecap', 'round');
        svg.setAttribute('stroke-linejoin', 'round');
        svg.setAttribute('aria-hidden', 'true');

        ['M3 6h18', 'M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6', 'M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2'].forEach((d) => {
            const path = document.createElementNS(svgNs, 'path');
            path.setAttribute('d', d);
            svg.appendChild(path);
        });
        return svg;
    }

    function buildActionLink(href, btnClass, iconClass, label) {
        const link = createEl('a', `matches-btn ${btnClass} matches-btn--sm`);
        link.href = href;
        link.appendChild(createIcon(iconClass));
        link.appendChild(createEl('span', '', label));
        return link;
    }

    function renderSetChips(sets, containerClass) {
        if (!Array.isArray(sets) || sets.length === 0) {
            return null;
        }

        const wrap = createEl('div', containerClass || 'match-card__sets');
        wrap.setAttribute('aria-label', 'Set scores');

        sets.forEach((setItem) => {
            const chipClass = setItem.isClubWin ? 'match-set-chip match-set-chip--win' : 'match-set-chip';
            const chip = createEl(
                'span',
                chipClass,
                `S${setItem.setNumber}: ${setItem.scoreLabel}`
            );
            wrap.appendChild(chip);
        });

        return wrap;
    }

    function buildEditPayload(matchItem) {
        const sets = Array.isArray(matchItem.sets)
            ? matchItem.sets.map((s) => ({
                setNumber: s.setNumber,
                clubPoints: s.clubPoints,
                opponentPoints: s.opponentPoints,
                durationMinutes: s.durationMinutes ?? null,
            }))
            : [];

        return JSON.stringify({
            id: matchItem.id,
            opponentName: matchItem.opponentName ?? '',
            competition: matchItem.competition ?? '',
            season: matchItem.season ?? '',
            matchDateInput: matchItem.matchDateInput ?? '',
            location: matchItem.location ?? '',
            isHome: Boolean(matchItem.isHome),
            status: matchItem.status ?? 'scheduled',
            notes: matchItem.notes ?? '',
            sets,
        });
    }

    function renderAnalyticsCard(matchItem, canCreateAnalysis) {
        const article = createEl('article', 'match-card');

        const top = createEl('div', 'match-card__top');
        const badges = createEl('div', 'match-card__badges');
        const analysisClass = analysisBadgeClasses[matchItem.analysisStatus] ?? 'matches-badge--muted';
        badges.appendChild(
            createEl('span', `matches-badge ${analysisClass}`, `Analysis: ${matchItem.analysisStatusLabel ?? 'Not Started'}`)
        );
        badges.appendChild(createEl('span', 'matches-pill', statusLabels[matchItem.status] ?? matchItem.status));
        badges.appendChild(createEl('span', 'matches-mono-tag', matchItem.season));

        const score = createEl('span', 'match-card__score', matchItem.scoreLabel ?? '0:0');
        score.setAttribute('aria-label', 'Match set score');
        top.appendChild(badges);
        top.appendChild(score);
        article.appendChild(top);

        const body = createEl('div');
        body.appendChild(createEl('h3', 'match-card__title', `vs ${matchItem.opponentName}`));
        const metaParts = [matchItem.competition, matchItem.matchDateFormatted];
        if (matchItem.location) {
            metaParts.push(matchItem.location);
        }
        body.appendChild(createEl('p', 'match-card__meta', metaParts.join(' · ')));
        article.appendChild(body);

        const setChips = renderSetChips(matchItem.sets, 'match-card__sets');
        if (setChips) {
            article.appendChild(setChips);
        }

        const counts = createEl('div', 'match-card__counts');
        counts.appendChild(createEl('span', 'matches-mono-tag', `${matchItem.videosCount ?? 0} video(s)`));
        counts.appendChild(createEl('span', 'matches-mono-tag', `${matchItem.eventsCount ?? 0} rally event(s)`));
        counts.appendChild(createEl('span', 'matches-mono-tag', `${matchItem.playerStatsCount ?? 0} box score(s)`));
        article.appendChild(counts);

        const actions = createEl('div', 'match-card__actions');
        if (canCreateAnalysis && matchItem.studioUrl) {
            actions.appendChild(
                buildActionLink(matchItem.studioUrl, 'matches-btn--primary', 'fa-solid fa-sliders', 'Create Analysis')
            );
        }
        actions.appendChild(
            buildActionLink(
                matchItem.reportUrl,
                canCreateAnalysis ? 'matches-btn--secondary' : 'matches-btn--primary',
                'fa-solid fa-chart-column',
                'View Analysis'
            )
        );
        actions.appendChild(
            buildActionLink(matchItem.matchUrl, 'matches-btn--ghost', 'fa-solid fa-play', 'Watch Video')
        );
        article.appendChild(actions);

        return article;
    }

    function renderMatchSelectCard(matchItem, ctx) {
        const isSelected = ctx.selectedMatchId !== null && Number(matchItem.id) === ctx.selectedMatchId;
        const videosCount = Number(matchItem.videosCount ?? 0);
        const hasVideos = videosCount > 0;

        const article = createEl('article', isSelected ? 'match-select-card is-selected' : 'match-select-card');

        const top = createEl('div', 'match-select-card__top');
        const eyebrowClass = isSelected
            ? 'match-select-card__eyebrow match-select-card__eyebrow--selected'
            : (hasVideos ? 'match-select-card__eyebrow match-select-card__eyebrow--ready' : 'match-select-card__eyebrow match-select-card__eyebrow--muted');
        const eyebrowText = isSelected
            ? (hasVideos ? 'SELECTED · YOUTUBE FEED' : 'SELECTED · NO VIDEO')
            : (hasVideos ? 'YOUTUBE FEED' : 'NO VIDEO');
        top.appendChild(createEl('span', eyebrowClass, eyebrowText));
        const dateLabel = matchItem.matchDateDay ?? String(matchItem.matchDateFormatted ?? '').slice(0, 10);
        top.appendChild(createEl('span', 'match-select-card__date', dateLabel));
        article.appendChild(top);

        const body = createEl('div', 'match-select-card__body');
        const title = createEl('h2', 'match-select-card__title');
        const selectParams = new URLSearchParams();
        if (ctx.query) {
            selectParams.set('q', ctx.query);
        }
        if (ctx.season) {
            selectParams.set('season', ctx.season);
        }
        if (ctx.status && ctx.status !== 'all') {
            selectParams.set('status', ctx.status);
        }
        selectParams.set('match', String(matchItem.id));

        const titleLink = createEl(
            'a',
            'match-select-card__title-link',
            `${ctx.clubName} vs ${matchItem.opponentName}`
        );
        titleLink.href = `${ctx.routePrefix}/matches?${selectParams.toString()}`;
        if (isSelected) {
            titleLink.setAttribute('aria-current', 'true');
        }
        title.appendChild(titleLink);
        body.appendChild(title);

        const feedLabel = videosCount === 1 ? '1 YouTube feed' : `${videosCount} YouTube feeds`;
        const metaP = createEl('p', 'match-select-card__meta');
        metaP.textContent = `${matchItem.competition} · ${matchItem.scoreLabel ?? '0:0'} · ${feedLabel}`;
        if (matchItem.status === 'live' || matchItem.status === 'cancelled') {
            metaP.appendChild(document.createTextNode(' · '));
            metaP.appendChild(
                createEl(
                    'span',
                    `match-select-card__status match-select-card__status--${matchItem.status}`,
                    statusLabels[matchItem.status] ?? matchItem.status
                )
            );
        }
        body.appendChild(metaP);
        article.appendChild(body);

        const setChips = renderSetChips(matchItem.sets, 'match-select-card__sets');
        if (setChips) {
            article.appendChild(setChips);
        }

        const footer = createEl('div', 'match-select-card__footer');
        const links = createEl('div', 'match-select-card__links');
        if (ctx.canCreateAnalysis && matchItem.studioUrl) {
            const studioLink = createEl('a', 'match-select-card__action-link', 'Open in Studio');
            studioLink.href = matchItem.studioUrl;
            links.appendChild(studioLink);
        } else {
            const reportLink = createEl('a', 'match-select-card__action-link', 'View Analysis');
            reportLink.href = matchItem.reportUrl;
            links.appendChild(reportLink);
        }

        const detailLink = createEl('a', 'match-select-card__detail-link', 'Details');
        detailLink.href = matchItem.matchUrl;
        links.appendChild(detailLink);
        footer.appendChild(links);

        if (ctx.canManageMatches) {
            const staffActions = createEl('div', 'match-select-card__staff-actions');

            const editBtn = createEl('button', 'match-control-btn match-control-btn--xs', 'Edit');
            editBtn.type = 'button';
            editBtn.setAttribute('data-open-edit-match', '');
            editBtn.setAttribute('data-match-payload', buildEditPayload(matchItem));
            staffActions.appendChild(editBtn);

            if (ctx.deleteCsrfToken) {
                const delForm = createEl('form', 'match-select-card__delete-form');
                delForm.method = 'POST';
                delForm.action = `${ctx.routePrefix}/matches/${matchItem.id}/delete`;
                delForm.setAttribute(
                    'data-confirm-delete',
                    'Delete this match along with all linked videos, events, and statistics?'
                );

                const tokenInput = createEl('input');
                tokenInput.type = 'hidden';
                tokenInput.name = '_csrf_token';
                tokenInput.value = ctx.deleteCsrfToken;
                delForm.appendChild(tokenInput);

                const delBtn = createEl('button', 'match-delete-btn');
                delBtn.type = 'submit';
                delBtn.setAttribute('aria-label', `Delete match vs ${matchItem.opponentName}`);
                delBtn.appendChild(createTrashSvg());
                delBtn.appendChild(createEl('span', '', 'Delete'));
                delForm.appendChild(delBtn);
                staffActions.appendChild(delForm);
            }

            footer.appendChild(staffActions);
        }

        article.appendChild(footer);
        return article;
    }

    function initMatchesFilter() {
        const form = document.querySelector('[data-matches-filter-form]');
        const container = document.querySelector('[data-matches-container]');
        if (!(form instanceof HTMLFormElement) || !(container instanceof HTMLElement)) {
            return;
        }

        const apiUrl = form.getAttribute('data-api-url') ?? '/api/matches';
        const viewMode = form.getAttribute('data-view-mode') ?? 'matches';
        const routePrefix = form.getAttribute('data-route-prefix') ?? '';
        const clubNameFallback = form.getAttribute('data-club-name') ?? 'Club';
        const deleteCsrfToken = form.getAttribute('data-delete-csrf-token') ?? '';
        const selectedIdRaw = form.getAttribute('data-selected-match-id') ?? '';
        const selectedMatchId = selectedIdRaw !== '' ? Number.parseInt(selectedIdRaw, 10) : null;
        const canManageFallback = form.getAttribute('data-can-manage-matches') === 'true';

        const searchInput = form.querySelector('[data-matches-q]');
        const seasonSelect = form.querySelector('[data-matches-season]');
        const statusSelect = form.querySelector('[data-matches-status]');
        const resetLink = form.querySelector('[data-matches-reset]');
        const feedback = document.querySelector('[data-matches-feedback]');
        const countEl = document.querySelector('[data-matches-count]');
        const subtitleEl = document.querySelector('[data-matches-subtitle]');

        let abortController = null;
        let debounceTimer = null;

        function setFeedback(message, isError) {
            if (!(feedback instanceof HTMLElement)) {
                return;
            }
            if (!message) {
                feedback.hidden = true;
                feedback.textContent = '';
                feedback.classList.remove('matches-feedback--error');
                return;
            }
            feedback.hidden = false;
            feedback.textContent = message;
            feedback.classList.toggle('matches-feedback--error', Boolean(isError));
        }

        function updateResetVisibility() {
            if (!(resetLink instanceof HTMLElement)) {
                return;
            }
            const qVal = searchInput instanceof HTMLInputElement ? searchInput.value.trim() : '';
            const seasonVal = seasonSelect instanceof HTMLSelectElement ? seasonSelect.value : '';
            const statusVal = statusSelect instanceof HTMLSelectElement ? statusSelect.value : 'all';
            resetLink.hidden = qVal === '' && seasonVal === '' && statusVal === 'all';
        }

        async function runFilterFetch() {
            const params = new URLSearchParams();
            const qVal = searchInput instanceof HTMLInputElement ? searchInput.value.trim() : '';
            const seasonVal = seasonSelect instanceof HTMLSelectElement ? seasonSelect.value : '';
            const statusVal = statusSelect instanceof HTMLSelectElement ? statusSelect.value : 'all';

            if (qVal !== '') {
                params.set('q', qVal);
            }
            if (seasonVal !== '') {
                params.set('season', seasonVal);
            }
            if (statusVal !== '' && statusVal !== 'all') {
                params.set('status', statusVal);
            }

            if (abortController) {
                abortController.abort();
            }
            abortController = new AbortController();

            updateResetVisibility();
            setFeedback('Loading club matches...', false);

            const queryString = params.toString();
            const requestUrl = queryString !== '' ? `${apiUrl}?${queryString}` : apiUrl;

            try {
                const response = await fetch(requestUrl, {
                    method: 'GET',
                    credentials: 'same-origin',
                    signal: abortController.signal,
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                const payload = await response.json().catch(() => null);
                if (!response.ok || !payload || !Array.isArray(payload.matches)) {
                    const errMsg = payload?.error?.message ?? `Unable to load matches (HTTP ${response.status}).`;
                    throw new Error(errMsg);
                }

                container.textContent = '';
                if (payload.matches.length === 0) {
                    const emptyBox = createEl('div', 'matches-empty');
                    emptyBox.appendChild(createEl('p', '', 'No club matches matched the selected filters.'));
                    container.appendChild(emptyBox);
                } else {
                    const fragment = document.createDocumentFragment();
                    const ctx = {
                        routePrefix: payload.routePrefix ?? routePrefix,
                        clubName: payload.clubName ?? clubNameFallback,
                        canManageMatches: typeof payload.canManageMatches === 'boolean' ? payload.canManageMatches : canManageFallback,
                        canCreateAnalysis: Boolean(payload.canCreateAnalysis),
                        deleteCsrfToken,
                        selectedMatchId: Number.isNaN(selectedMatchId) ? null : selectedMatchId,
                        query: qVal,
                        season: seasonVal,
                        status: statusVal,
                    };

                    payload.matches.forEach((item) => {
                        if (viewMode === 'analytics') {
                            fragment.appendChild(renderAnalyticsCard(item, ctx.canCreateAnalysis));
                        } else {
                            fragment.appendChild(renderMatchSelectCard(item, ctx));
                        }
                    });
                    container.appendChild(fragment);
                }

                const totalCount = Number(payload.count ?? payload.matches.length);
                if (countEl instanceof HTMLElement) {
                    countEl.textContent = String(totalCount);
                }
                if (subtitleEl instanceof HTMLElement) {
                    if (viewMode === 'analytics') {
                        subtitleEl.textContent = `Showing ${totalCount} matching club match(es)`;
                    } else {
                        subtitleEl.textContent = `${totalCount} ${totalCount === 1 ? 'match' : 'matches'}`;
                    }
                }

                const urlParams = new URLSearchParams(params);
                if (viewMode === 'matches' && selectedMatchId !== null && !Number.isNaN(selectedMatchId)) {
                    urlParams.set('match', String(selectedMatchId));
                }
                const nextQuery = urlParams.toString();
                const pageUrl = nextQuery !== '' ? `${form.action.split('?')[0]}?${nextQuery}` : form.action.split('?')[0];
                window.history.replaceState(null, '', pageUrl);
                setFeedback('', false);
            } catch (error) {
                if (error instanceof DOMException && error.name === 'AbortError') {
                    return;
                }
                setFeedback(error instanceof Error ? error.message : 'Failed to filter matches.', true);
            }
        }

        form.addEventListener('submit', (event) => {
            event.preventDefault();
            runFilterFetch();
        });

        if (searchInput instanceof HTMLInputElement) {
            searchInput.addEventListener('input', () => {
                window.clearTimeout(debounceTimer);
                debounceTimer = window.setTimeout(runFilterFetch, 220);
            });
        }

        if (seasonSelect instanceof HTMLSelectElement) {
            seasonSelect.addEventListener('change', runFilterFetch);
        }

        if (statusSelect instanceof HTMLSelectElement) {
            statusSelect.addEventListener('change', runFilterFetch);
        }

        if (resetLink instanceof HTMLAnchorElement) {
            resetLink.addEventListener('click', (event) => {
                event.preventDefault();
                if (searchInput instanceof HTMLInputElement) {
                    searchInput.value = '';
                }
                if (seasonSelect instanceof HTMLSelectElement) {
                    seasonSelect.value = '';
                }
                if (statusSelect instanceof HTMLSelectElement) {
                    statusSelect.value = 'all';
                }
                runFilterFetch();
            });
        }
    }

    function initVideoSwitcher() {
        const tabs = Array.from(document.querySelectorAll('[data-video-switch]'));
        const iframe = document.querySelector('[data-video-iframe]');
        if (tabs.length === 0 || !(iframe instanceof HTMLIFrameElement)) {
            return;
        }

        const titleEl = document.querySelector('[data-active-video-title]');
        const angleEl = document.querySelector('[data-active-video-angle]');
        const durationEl = document.querySelector('[data-active-video-duration]');
        const externalEl = document.querySelector('[data-active-video-external]');

        tabs.forEach((tab) => {
            tab.addEventListener('click', (event) => {
                const embedUrl = tab.getAttribute('data-embed-url') ?? '';
                if (!embedUrl.startsWith('https://www.youtube-nocookie.com/embed/')) {
                    return;
                }

                event.preventDefault();
                iframe.src = embedUrl;
                iframe.title = tab.getAttribute('data-video-title') ?? 'Match recording';

                if (titleEl instanceof HTMLElement) {
                    titleEl.textContent = tab.getAttribute('data-video-title') ?? '';
                }
                if (angleEl instanceof HTMLElement) {
                    angleEl.textContent = tab.getAttribute('data-video-angle') ?? '';
                }
                if (durationEl instanceof HTMLElement) {
                    durationEl.textContent = `Duration: ${tab.getAttribute('data-video-duration') ?? '—'}`;
                }
                if (externalEl instanceof HTMLAnchorElement) {
                    externalEl.href = tab.getAttribute('data-youtube-url') ?? '#';
                }

                tabs.forEach((other) => {
                    const active = other === tab;
                    other.classList.toggle('is-active', active);
                    other.setAttribute('aria-selected', active ? 'true' : 'false');
                });

                const href = tab.getAttribute('href');
                if (href) {
                    window.history.replaceState(null, '', href);
                }
            });
        });
    }

    function syncModalBodyScroll() {
        const anyOpen = Array.from(document.querySelectorAll('.match-modal')).some((m) => !m.hidden);
        document.body.classList.toggle('has-match-modal-open', anyOpen);
    }

    function initCreateMatchModal() {
        const modal = document.querySelector('[data-match-create-modal]');
        if (!(modal instanceof HTMLElement)) {
            return;
        }

        const openButtons = Array.from(document.querySelectorAll('[data-open-create-match]'));
        const closeButtons = Array.from(modal.querySelectorAll('[data-close-create-match]'));

        function setOpen(open) {
            modal.hidden = !open;
            syncModalBodyScroll();
            if (open) {
                const firstInput = modal.querySelector('input[name="opponent_name"]');
                if (firstInput instanceof HTMLInputElement) {
                    firstInput.focus();
                }
            }
        }

        openButtons.forEach((btn) => {
            btn.addEventListener('click', () => setOpen(true));
        });

        closeButtons.forEach((btn) => {
            btn.addEventListener('click', () => setOpen(false));
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.hidden) {
                setOpen(false);
            }
        });

        if (window.location.hash === '#add-match') {
            setOpen(true);
        } else if (!modal.hidden) {
            syncModalBodyScroll();
        }
    }

    function initEditMatchModal() {
        const modal = document.querySelector('[data-match-edit-modal]');
        if (!(modal instanceof HTMLElement)) {
            return;
        }

        const form = modal.querySelector('[data-match-edit-form]');
        const titleEl = modal.querySelector('[data-edit-modal-title]');
        const routePrefix = modal.getAttribute('data-route-prefix') ?? '';
        const closeButtons = Array.from(modal.querySelectorAll('[data-close-edit-match]'));

        function setFieldValue(name, value) {
            if (!(form instanceof HTMLFormElement)) {
                return;
            }
            const field = form.elements.namedItem(name);
            if (
                field instanceof HTMLInputElement
                || field instanceof HTMLSelectElement
                || field instanceof HTMLTextAreaElement
            ) {
                field.value = value !== undefined && value !== null ? String(value) : '';
            }
        }

        function clearInlineErrors() {
            modal.querySelectorAll('.matches-field__error').forEach((el) => el.remove());
        }

        function populateFromPayload(data) {
            if (!(form instanceof HTMLFormElement) || !data || !data.id) {
                return;
            }

            clearInlineErrors();
            form.action = `${routePrefix}/matches/${data.id}/edit`;

            if (titleEl instanceof HTMLElement) {
                titleEl.textContent = `Edit Match & Sets — vs ${data.opponentName ?? ''}`;
            }

            setFieldValue('opponent_name', data.opponentName ?? '');
            setFieldValue('competition', data.competition ?? '');
            setFieldValue('season', data.season ?? '');
            setFieldValue('match_date', data.matchDateInput ?? '');
            setFieldValue('location', data.location ?? '');
            setFieldValue('is_home', data.isHome ? 'home' : 'away');
            setFieldValue('status', data.status ?? 'scheduled');
            setFieldValue('notes', data.notes ?? '');

            for (let n = 1; n <= 5; n += 1) {
                setFieldValue(`set_${n}_club_points`, '');
                setFieldValue(`set_${n}_opponent_points`, '');
                setFieldValue(`set_${n}_duration_minutes`, '');
            }

            if (Array.isArray(data.sets)) {
                data.sets.forEach((setItem) => {
                    const num = Number(setItem.setNumber);
                    if (num >= 1 && num <= 5) {
                        setFieldValue(`set_${num}_club_points`, setItem.clubPoints ?? '');
                        setFieldValue(`set_${num}_opponent_points`, setItem.opponentPoints ?? '');
                        setFieldValue(`set_${num}_duration_minutes`, setItem.durationMinutes ?? '');
                    }
                });
            }
        }

        function setOpen(open) {
            modal.hidden = !open;
            syncModalBodyScroll();
            if (open) {
                const firstInput = modal.querySelector('input[name="opponent_name"]');
                if (firstInput instanceof HTMLInputElement) {
                    firstInput.focus();
                }
            }
        }

        document.addEventListener('click', (event) => {
            const target = event.target;
            if (!(target instanceof Element)) {
                return;
            }
            const trigger = target.closest('[data-open-edit-match]');
            if (!trigger) {
                return;
            }

            const rawPayload = trigger.getAttribute('data-match-payload');
            if (rawPayload) {
                try {
                    const data = JSON.parse(rawPayload);
                    populateFromPayload(data);
                } catch {
                    return;
                }
            }

            setOpen(true);
        });

        closeButtons.forEach((btn) => {
            btn.addEventListener('click', () => setOpen(false));
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.hidden) {
                setOpen(false);
            }
        });

        if (!modal.hidden) {
            syncModalBodyScroll();
        }
    }

    function initDeleteConfirmation() {
        document.addEventListener('submit', (event) => {
            const target = event.target;
            if (!(target instanceof HTMLFormElement) || !target.hasAttribute('data-confirm-delete')) {
                return;
            }
            const message = target.getAttribute('data-confirm-delete') ?? 'Confirm removal?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    }

    initCreateMatchModal();
    initEditMatchModal();
    initMatchesFilter();
    initVideoSwitcher();
    initDeleteConfirmation();
})();
