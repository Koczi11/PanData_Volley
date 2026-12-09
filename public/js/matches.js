(function () {
    const statusLabels = {
        scheduled: 'Scheduled',
        live: 'Live',
        finished: 'Finished',
        cancelled: 'Cancelled',
    };

    const statusBadgeClasses = {
        finished: 'matches-badge--success',
        live: 'matches-badge--action',
        cancelled: 'matches-badge--danger',
        scheduled: 'matches-badge--muted',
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

    function buildActionLink(href, btnClass, iconClass, label) {
        const link = createEl('a', `matches-btn ${btnClass} matches-btn--sm`);
        link.href = href;
        link.appendChild(createIcon(iconClass));
        link.appendChild(createEl('span', '', label));
        return link;
    }

    function renderSetChips(sets) {
        if (!Array.isArray(sets) || sets.length === 0) {
            return null;
        }

        const wrap = createEl('div', 'match-card__sets');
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

    function renderMatchCard(matchItem, viewMode, canManageVideos, canCreateAnalysis, routePrefix, deleteCsrfToken) {
        const article = createEl('article', 'match-card');

        const top = createEl('div', 'match-card__top');
        const badges = createEl('div', 'match-card__badges');

        if (viewMode === 'analytics') {
            const analysisClass = analysisBadgeClasses[matchItem.analysisStatus] ?? 'matches-badge--muted';
            badges.appendChild(
                createEl('span', `matches-badge ${analysisClass}`, `Analysis: ${matchItem.analysisStatusLabel ?? 'Not Started'}`)
            );
            badges.appendChild(
                createEl('span', 'matches-pill', statusLabels[matchItem.status] ?? matchItem.status)
            );
            badges.appendChild(createEl('span', 'matches-mono-tag', matchItem.season));
        } else {
            const statusClass = statusBadgeClasses[matchItem.status] ?? 'matches-badge--muted';
            badges.appendChild(
                createEl('span', `matches-badge ${statusClass}`, statusLabels[matchItem.status] ?? matchItem.status)
            );
            badges.appendChild(createEl('span', 'matches-pill', matchItem.isHome ? 'HOME' : 'AWAY'));
            badges.appendChild(createEl('span', 'matches-mono-tag', matchItem.season));
        }

        const score = createEl('span', 'match-card__score', matchItem.scoreLabel ?? '0:0');
        score.setAttribute('aria-label', 'Match set score');
        top.appendChild(badges);
        top.appendChild(score);
        article.appendChild(top);

        const body = createEl('div');
        const heading = createEl('h3', 'match-card__title');
        if (viewMode === 'analytics') {
            heading.textContent = `vs ${matchItem.opponentName}`;
        } else {
            const link = createEl('a', '', `vs ${matchItem.opponentName}`);
            link.href = matchItem.matchUrl;
            heading.appendChild(link);
        }
        body.appendChild(heading);

        const metaParts = [matchItem.competition, matchItem.matchDateFormatted];
        if (matchItem.location) {
            metaParts.push(matchItem.location);
        }
        body.appendChild(createEl('p', 'match-card__meta', metaParts.join(' · ')));
        article.appendChild(body);

        const setChips = renderSetChips(matchItem.sets);
        if (setChips) {
            article.appendChild(setChips);
        }

        if (viewMode === 'analytics') {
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
        } else {
            const counts = createEl('div', 'match-card__counts');

            const videoTag = createEl('span', 'matches-mono-tag');
            videoTag.appendChild(createIcon('fa-brands fa-youtube'));
            videoTag.appendChild(document.createTextNode(` ${matchItem.videosCount ?? 0} video(s)`));
            counts.appendChild(videoTag);
            counts.appendChild(createEl('span', 'matches-mono-tag', `${matchItem.eventsCount ?? 0} event(s)`));
            article.appendChild(counts);

            const actions = createEl('div', 'match-card__actions');
            actions.appendChild(
                buildActionLink(
                    matchItem.matchUrl,
                    'matches-btn--primary',
                    'fa-solid fa-play',
                    canManageVideos ? 'Watch & Manage' : 'Watch Match'
                )
            );
            if (canCreateAnalysis && matchItem.studioUrl) {
                actions.appendChild(
                    buildActionLink(matchItem.studioUrl, 'matches-btn--secondary', 'fa-solid fa-sliders', 'Studio')
                );
            }
            if (canManageVideos && deleteCsrfToken && routePrefix) {
                const delForm = createEl('form', 'match-card__delete-form');
                delForm.method = 'POST';
                delForm.action = `${routePrefix}/matches/${matchItem.id}/delete`;
                delForm.setAttribute(
                    'data-confirm-delete',
                    'Delete this match along with all linked videos, events, and statistics?'
                );
                const tokenInput = createEl('input');
                tokenInput.type = 'hidden';
                tokenInput.name = '_csrf_token';
                tokenInput.value = deleteCsrfToken;
                delForm.appendChild(tokenInput);
                const delBtn = createEl('button', 'matches-btn matches-btn--danger-outline matches-btn--sm');
                delBtn.type = 'submit';
                delBtn.appendChild(createIcon('fa-solid fa-trash-can'));
                delBtn.appendChild(createEl('span', '', 'Delete'));
                delForm.appendChild(delBtn);
                actions.appendChild(delForm);
            }
            article.appendChild(actions);
        }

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
        const deleteCsrfToken = form.getAttribute('data-delete-csrf-token') ?? '';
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
            if (searchInput instanceof HTMLInputElement && searchInput.value.trim() !== '') {
                params.set('q', searchInput.value.trim());
            }
            if (seasonSelect instanceof HTMLSelectElement && seasonSelect.value !== '') {
                params.set('season', seasonSelect.value);
            }
            if (statusSelect instanceof HTMLSelectElement && statusSelect.value !== '' && statusSelect.value !== 'all') {
                params.set('status', statusSelect.value);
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
                    container.appendChild(createEl('p', 'matches-empty', 'No club matches matched the selected filters.'));
                } else {
                    const fragment = document.createDocumentFragment();
                    payload.matches.forEach((item) => {
                        fragment.appendChild(
                            renderMatchCard(
                                item,
                                viewMode,
                                Boolean(payload.canManageVideos),
                                Boolean(payload.canCreateAnalysis),
                                payload.routePrefix ?? routePrefix,
                                deleteCsrfToken
                            )
                        );
                    });
                    container.appendChild(fragment);
                }

                if (countEl instanceof HTMLElement) {
                    countEl.textContent = String(payload.count ?? payload.matches.length);
                }
                if (subtitleEl instanceof HTMLElement) {
                    subtitleEl.textContent = `Showing ${payload.matches.length} matching club match(es)`;
                }

                const pageUrl = queryString !== '' ? `${form.action.split('?')[0]}?${queryString}` : form.action.split('?')[0];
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

    function initCreateMatchToggle() {
        const panel = document.querySelector('[data-create-match-panel]');
        const toggles = Array.from(document.querySelectorAll('[data-toggle-create-match]'));
        if (!(panel instanceof HTMLElement) || toggles.length === 0) {
            return;
        }

        function setOpen(open) {
            panel.hidden = !open;
            toggles.forEach((btn) => {
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
            if (open) {
                const firstInput = panel.querySelector('input[name="opponent_name"]');
                if (firstInput instanceof HTMLInputElement) {
                    firstInput.focus();
                }
            }
        }

        toggles.forEach((btn) => {
            btn.addEventListener('click', () => {
                setOpen(panel.hidden);
            });
        });

        if (window.location.hash === '#add-match') {
            setOpen(true);
            panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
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

    initCreateMatchToggle();
    initMatchesFilter();
    initVideoSwitcher();
    initDeleteConfirmation();
})();
