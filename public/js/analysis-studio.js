(function () {
    function t(key, params, fallback) {
        return window.PanDataI18n ? window.PanDataI18n.t(key, params || null, fallback) : fallback;
    }

    const root = document.querySelector('[data-analysis-studio]');
    const initialStateEl = document.getElementById('studio-initial-state');
    if (!(root instanceof HTMLElement) || !(initialStateEl instanceof HTMLScriptElement)) {
        return;
    }

    let state;
    try {
        state = JSON.parse(initialStateEl.textContent || '{}');
    } catch {
        return;
    }

    const matchId = Number(root.getAttribute('data-match-id') || '0');
    const csrfToken = root.getAttribute('data-csrf-token') || '';
    const clubName = root.getAttribute('data-club-name') || 'Our Club';
    const opponentName = root.getAttribute('data-opponent-name') || 'Opponent';

    const feedbackEl = document.querySelector('[data-studio-feedback]');
    const openSetupModalBtns = document.querySelectorAll('[data-open-setup-modal], [data-toggle-setup]');
    const closeSetupModalBtns = document.querySelectorAll('[data-close-setup-modal]');
    const completeBtn = document.querySelector('[data-complete-analysis]');
    const startPanel = document.querySelector('[data-start-panel]');
    const startTitleEl = document.querySelector('[data-start-title]');
    const startSubtitleEl = document.querySelector('[data-start-subtitle]');
    const startBtnEl = document.querySelector('[data-start-btn]');
    const setupModal = document.querySelector('[data-setup-modal]');
    const setupModalErrorEl = document.querySelector('[data-setup-modal-error]');
    const setupForm = document.querySelector('[data-setup-form]');
    const setupSubmitBtn = document.querySelector('[data-setup-submit-btn]');
    const setupCourtRotEl = document.querySelector('[data-setup-court-rot]');
    const autofillBtn = document.querySelector('[data-autofill-lineup]');
    const rallyPanel = document.querySelector('[data-rally-panel]');

    const leaveModal = document.querySelector('[data-leave-modal]');
    const leaveModalErrorEl = document.querySelector('[data-leave-modal-error]');
    const leaveStayBtns = document.querySelectorAll('[data-leave-stay]');
    const leaveDiscardBtn = document.querySelector('[data-leave-discard]');
    const leaveCompleteBtn = document.querySelector('[data-leave-complete]');

    const scoreClubEl = document.querySelector('[data-score-club]');
    const scoreOppEl = document.querySelector('[data-score-opponent]');
    const scoreSetLabelEl = document.querySelector('[data-score-set-label]');
    const scoreMatchSetsEl = document.querySelector('[data-score-match-sets]');
    const scoreServerPillEl = document.querySelector('[data-score-server-pill]');
    const courtRotationNumEl = document.querySelector('[data-court-rotation-num]');
    const courtRotationNumMobileEl = document.querySelector('[data-court-rotation-num-mobile]');
    const mobileStudioMetaEl = document.querySelector('[data-mobile-studio-meta]');
    const courtLiberoEl = document.querySelector('[data-court-libero]');
    const courtZoneButtons = document.querySelectorAll('[data-court-zone]');

    const nextRallyNumEl = document.querySelector('[data-next-rally-num]');
    const rallyContextEl = document.querySelector('[data-rally-context-label]');
    const rallyChainEl = document.querySelector('[data-rally-chain]');
    const rallyStepHostEl = document.querySelector('[data-rally-step-host]');
    const rallyTimestampInput = document.querySelector('[data-rally-timestamp-input]');
    const rallyNoteInput = document.querySelector('[data-rally-note-input]');
    const rallyBackBtn = document.querySelector('[data-rally-back]');
    const rallyResetBtn = document.querySelector('[data-rally-reset]');
    const rallySaveBtn = document.querySelector('[data-rally-save]');

    const timelineListEl = document.querySelector('[data-timeline-list]');
    const timelineCountEl = document.querySelector('[data-timeline-count]');
    const undoLastBtn = document.querySelector('[data-undo-last-rally]');
    const filterSetEl = document.querySelector('[data-timeline-filter-set]');
    const filterSkillEl = document.querySelector('[data-timeline-filter-skill]');
    const filterPlayerEl = document.querySelector('[data-timeline-filter-player]');

    const videoSelectEl = document.querySelector('[data-studio-video-select]');
    const timeBadgeEls = document.querySelectorAll('[data-yt-time-badge]');
    const seekButtons = document.querySelectorAll('[data-yt-seek]');
    const togglePlayBtn = document.querySelector('[data-yt-toggle]');
    const rateButtons = document.querySelectorAll('[data-yt-rate]');
    const rateCycleBtn = document.querySelector('[data-yt-rate-cycle]');
    const rateLabelEl = document.querySelector('[data-yt-rate-label]');

    const playbackRates = [0.5, 0.75, 1, 1.25, 1.5];
    let currentPlaybackRate = 1;

    const evalSymbols = {
        kill: '#',
        perfect: '#',
        positive: '+',
        neutral: '!',
        negative: '-',
        blocked: '/',
        error: '=',
    };

    let ytPlayer = null;
    let ytReady = false;
    let timestampManuallyEdited = false;
    let feedbackDismissTimer = null;
    let allowUnload = false;
    let pendingLeaveHref = null;
    let pendingLeaveForm = null;

    function isSessionActive() {
        return state.session?.status === 'in_progress';
    }

    function hasUnsavedAnalysis() {
        return isSessionActive() || rallyDraft.steps.length > 0;
    }

    let rallyDraft = createEmptyDraft();

    function createEmptyDraft() {
        return {
            steps: [],
            phase: initialPhaseFromState(),
            pointWinner: null,
            temp: {},
        };
    }

    function initialPhaseFromState() {
        const server = state.session?.currentServer || 'club';
        return server === 'opponent' ? 'opp_serve' : 'our_serve';
    }

    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        if (text !== undefined && text !== null) {
            node.textContent = String(text);
        }
        return node;
    }

    function formatSeconds(sec) {
        const total = Math.max(0, Math.floor(Number(sec) || 0));
        const hours = Math.floor(total / 3600);
        const minutes = Math.floor((total % 3600) / 60);
        const seconds = total % 60;
        const pad = (n) => String(n).padStart(2, '0');
        return hours > 0 ? `${hours}:${pad(minutes)}:${pad(seconds)}` : `${pad(minutes)}:${pad(seconds)}`;
    }

    function showFeedback(message, isError = false) {
        if (!(feedbackEl instanceof HTMLElement)) {
            return;
        }
        if (feedbackDismissTimer !== null) {
            window.clearTimeout(feedbackDismissTimer);
            feedbackDismissTimer = null;
        }
        if (!message) {
            feedbackEl.hidden = true;
            feedbackEl.textContent = '';
            feedbackEl.classList.remove('matches-feedback--error');
            return;
        }
        feedbackEl.hidden = false;
        feedbackEl.textContent = message;
        feedbackEl.classList.toggle('matches-feedback--error', isError);

        if (!isError) {
            feedbackDismissTimer = window.setTimeout(() => {
                feedbackEl.hidden = true;
                feedbackEl.textContent = '';
                feedbackDismissTimer = null;
            }, 3500);
        }
    }

    function setSetupModalError(message) {
        if (!(setupModalErrorEl instanceof HTMLElement)) {
            return;
        }
        if (!message) {
            setupModalErrorEl.hidden = true;
            setupModalErrorEl.textContent = '';
            return;
        }
        setupModalErrorEl.hidden = false;
        setupModalErrorEl.textContent = message;
    }

    function getCurrentVideoTimeSec() {
        if (ytPlayer && ytReady && typeof ytPlayer.getCurrentTime === 'function') {
            return Math.max(0, Math.floor(ytPlayer.getCurrentTime()));
        }
        if (rallyTimestampInput instanceof HTMLInputElement) {
            const val = Number.parseInt(rallyTimestampInput.value || '0', 10);
            return Number.isNaN(val) ? 0 : Math.max(0, val);
        }
        return 0;
    }

    function updateTimeBadges(sec) {
        const formatted = formatSeconds(sec);
        timeBadgeEls.forEach((badge) => {
            if (badge instanceof HTMLElement) {
                badge.textContent = formatted;
            }
        });
    }

    function applyPlaybackRate(rate) {
        currentPlaybackRate = rate;
        if (ytPlayer && ytReady && typeof ytPlayer.setPlaybackRate === 'function') {
            ytPlayer.setPlaybackRate(rate);
        }
        rateButtons.forEach((btn) => {
            const btnRate = Number.parseFloat(btn.getAttribute('data-yt-rate') || '1');
            btn.classList.toggle('is-active', btnRate === rate);
        });
        if (rateLabelEl instanceof HTMLElement) {
            rateLabelEl.textContent = `${Number.isInteger(rate) ? rate.toFixed(1) : rate}x`;
        }
    }

    function syncTimestampFromPlayer(force = false) {
        if (!force && timestampManuallyEdited) {
            return;
        }
        const sec = getCurrentVideoTimeSec();
        updateTimeBadges(sec);
        if (rallyTimestampInput instanceof HTMLInputElement && (!timestampManuallyEdited || force)) {
            rallyTimestampInput.value = String(sec);
        }
    }

    function seekVideoTo(seconds) {
        const target = Math.max(0, Math.floor(Number(seconds) || 0));
        if (ytPlayer && ytReady && typeof ytPlayer.seekTo === 'function') {
            ytPlayer.seekTo(target, true);
            if (typeof ytPlayer.playVideo === 'function') {
                ytPlayer.playVideo();
            }
        }
        updateTimeBadges(target);
        if (rallyTimestampInput instanceof HTMLInputElement) {
            rallyTimestampInput.value = String(target);
        }
    }

    function initYouTubePlayer() {
        const iframeEl = document.getElementById('studio-yt-iframe');
        if (!(iframeEl instanceof HTMLIFrameElement)) {
            return;
        }

        window.onYouTubeIframeAPIReady = function () {
            if (typeof window.YT === 'undefined' || typeof window.YT.Player !== 'function') {
                return;
            }
            ytPlayer = new window.YT.Player('studio-yt-iframe', {
                events: {
                    onReady: function () {
                        ytReady = true;
                        syncTimestampFromPlayer(true);
                    },
                },
            });
        };

        if (typeof window.YT !== 'undefined' && typeof window.YT.Player === 'function') {
            window.onYouTubeIframeAPIReady();
        } else {
            const script = document.createElement('script');
            script.src = 'https://www.youtube.com/iframe_api';
            script.async = true;
            document.head.appendChild(script);
        }

        window.setInterval(() => {
            if (ytPlayer && ytReady && typeof ytPlayer.getCurrentTime === 'function') {
                const sec = Math.max(0, Math.floor(ytPlayer.getCurrentTime()));
                updateTimeBadges(sec);
                if (!timestampManuallyEdited && rallyTimestampInput instanceof HTMLInputElement) {
                    rallyTimestampInput.value = String(sec);
                }
            }
        }, 300);
    }

    function bindVideoControls() {
        if (rallyTimestampInput instanceof HTMLInputElement) {
            rallyTimestampInput.addEventListener('input', () => {
                timestampManuallyEdited = true;
            });
        }

        seekButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const delta = Number.parseInt(btn.getAttribute('data-yt-seek') || '0', 10);
                const next = Math.max(0, getCurrentVideoTimeSec() + delta);
                seekVideoTo(next);
            });
        });

        if (togglePlayBtn instanceof HTMLButtonElement) {
            togglePlayBtn.addEventListener('click', () => {
                if (!ytPlayer || !ytReady) {
                    showFeedback('YouTube player controls activate once the embedded video is ready.', true);
                    return;
                }
                const playerState = typeof ytPlayer.getPlayerState === 'function' ? ytPlayer.getPlayerState() : -1;
                if (playerState === 1 && typeof ytPlayer.pauseVideo === 'function') {
                    ytPlayer.pauseVideo();
                } else if (typeof ytPlayer.playVideo === 'function') {
                    ytPlayer.playVideo();
                }
            });
        }

        rateButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const rate = Number.parseFloat(btn.getAttribute('data-yt-rate') || '1');
                applyPlaybackRate(rate);
            });
        });

        if (rateCycleBtn instanceof HTMLButtonElement) {
            rateCycleBtn.addEventListener('click', () => {
                const idx = playbackRates.indexOf(currentPlaybackRate);
                const nextRate = playbackRates[(idx + 1) % playbackRates.length];
                applyPlaybackRate(nextRate);
            });
        }

        if (videoSelectEl instanceof HTMLSelectElement) {
            videoSelectEl.addEventListener('change', () => {
                const selectedOption = videoSelectEl.options[videoSelectEl.selectedIndex];
                if (!selectedOption) {
                    return;
                }
                const ytId = selectedOption.getAttribute('data-youtube-id') || '';
                const embedUrl = selectedOption.getAttribute('data-embed-url') || '';
                if (ytPlayer && ytReady && typeof ytPlayer.loadVideoById === 'function' && ytId) {
                    ytPlayer.loadVideoById(ytId);
                } else {
                    const iframe = document.getElementById('studio-yt-iframe');
                    if (iframe instanceof HTMLIFrameElement && embedUrl) {
                        iframe.src = embedUrl;
                    }
                }
            });
        }
    }

    async function apiRequest(url, method, body = null) {
        const headers = {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        };
        if (method !== 'GET') {
            headers['X-CSRF-Token'] = csrfToken;
            headers['Content-Type'] = 'application/json';
        }

        const response = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers,
            body: body !== null ? JSON.stringify(body) : null,
        });

        const data = await response.json().catch(() => null);
        if (!response.ok) {
            const firstFieldErr = data?.error?.errors ? Object.values(data.error.errors)[0] : null;
            const message = firstFieldErr || data?.error?.message || `Request failed (HTTP ${response.status}).`;
            throw new Error(message);
        }

        return data;
    }

    function getActivePlayers() {
        return Array.isArray(state.players)
            ? state.players.filter((p) => p.isEligibleForLineup)
            : [];
    }

    function getOnCourtPlayers() {
        const positions = state.currentCourtPositions || {};
        const list = [];
        for (let z = 1; z <= 6; z += 1) {
            const p = positions[`p${z}`];
            if (p) {
                list.push({ ...p, courtZone: z });
            }
        }
        return list;
    }

    function getSetterPlayer() {
        return state.currentCourtPositions?.setter || null;
    }

    function getLiberoPlayer() {
        return state.currentCourtPositions?.libero || null;
    }

    function populateSetupSelects() {
        if (!(setupForm instanceof HTMLFormElement)) {
            return;
        }

        const activePlayers = getActivePlayers();
        const session = state.session;
        const lineup = session?.lineup || {};

        const setEl = setupForm.querySelector('[data-setup-set]');
        const rotEl = setupForm.querySelector('[data-setup-rotation]');
        const srvEl = setupForm.querySelector('[data-setup-server]');
        const setterEl = setupForm.querySelector('[data-setup-setter]');
        const liberoEl = setupForm.querySelector('[data-setup-libero]');

        if (setEl instanceof HTMLInputElement || setEl instanceof HTMLSelectElement) {
            if (session) {
                const defaultSet = session.status === 'completed'
                    ? Math.min(5, Number(session.currentSet || 1) + 1)
                    : Number(session.currentSet || 1);
                setEl.value = String(defaultSet);
            }
        }
        if (rotEl instanceof HTMLInputElement || rotEl instanceof HTMLSelectElement) {
            if (session) {
                rotEl.value = String(session.currentRotation || 1);
            }
        }
        if (srvEl instanceof HTMLInputElement || srvEl instanceof HTMLSelectElement) {
            if (session) {
                srvEl.value = session.startingServer || 'club';
            }
        }

        for (let z = 1; z <= 6; z += 1) {
            const zoneSelect = setupForm.querySelector(`[data-setup-zone="${z}"]`);
            if (!(zoneSelect instanceof HTMLSelectElement)) {
                continue;
            }
            const currentVal = lineup[`p${z}`] ? String(lineup[`p${z}`]) : zoneSelect.value;
            zoneSelect.textContent = '';
            zoneSelect.appendChild(el('option', '', t('studio.select_zone', { zone: String(z) }, `Select P${z}...`))).value = '';
            activePlayers.forEach((p) => {
                const opt = el('option', '', `#${p.jerseyNumber ?? '?'} ${p.fullName} (${p.positionShort})`);
                opt.value = String(p.userId);
                zoneSelect.appendChild(opt);
            });
            if (currentVal) {
                zoneSelect.value = currentVal;
            }
        }

        if (setterEl instanceof HTMLSelectElement) {
            const currentSetter = lineup.setter_user_id ? String(lineup.setter_user_id) : setterEl.value;
            setterEl.textContent = '';
            setterEl.appendChild(el('option', '', t('studio.select_setter', null, 'Select setter...'))).value = '';
            activePlayers.forEach((p) => {
                const opt = el('option', '', `#${p.jerseyNumber ?? '?'} ${p.fullName} (${p.positionShort})`);
                opt.value = String(p.userId);
                setterEl.appendChild(opt);
            });
            if (currentSetter) {
                setterEl.value = currentSetter;
            }
        }

        if (liberoEl instanceof HTMLSelectElement) {
            const currentLibero = lineup.libero_user_id ? String(lineup.libero_user_id) : liberoEl.value;
            liberoEl.textContent = '';
            liberoEl.appendChild(el('option', '', t('studio.no_libero', null, 'No Libero'))).value = '';
            activePlayers.forEach((p) => {
                const opt = el('option', '', `#${p.jerseyNumber ?? '?'} ${p.fullName} (${p.positionShort})`);
                opt.value = String(p.userId);
                liberoEl.appendChild(opt);
            });
            if (currentLibero) {
                liberoEl.value = currentLibero;
            }
        }

        syncSetupModalVisuals();
    }

    function syncSetupModalVisuals() {
        if (!(setupForm instanceof HTMLFormElement)) {
            return;
        }

        const setVal = String(setupForm.querySelector('[data-setup-set]')?.value || '1');
        const rotVal = String(setupForm.querySelector('[data-setup-rotation]')?.value || '1');
        const srvVal = String(setupForm.querySelector('[data-setup-server]')?.value || 'club');
        const setterId = String(setupForm.querySelector('[data-setup-setter]')?.value || '');

        setupForm.querySelectorAll('[data-setup-set-pill]').forEach((btn) => {
            btn.classList.toggle('is-active', btn.getAttribute('data-setup-set-pill') === setVal);
        });
        setupForm.querySelectorAll('[data-setup-rot-pill]').forEach((btn) => {
            btn.classList.toggle('is-active', btn.getAttribute('data-setup-rot-pill') === rotVal);
        });
        setupForm.querySelectorAll('[data-setup-srv-pill]').forEach((btn) => {
            btn.classList.toggle('is-active', btn.getAttribute('data-setup-srv-pill') === srvVal);
        });
        if (setupCourtRotEl instanceof HTMLElement) {
            setupCourtRotEl.textContent = rotVal;
        }

        for (let z = 1; z <= 6; z += 1) {
            const zoneTile = setupForm.querySelector(`[data-setup-court-zone="${z}"]`);
            const zoneBadge = setupForm.querySelector(`[data-setup-court-badge="${z}"]`);
            const zoneSelect = setupForm.querySelector(`[data-setup-zone="${z}"]`);
            const zonePlayerId = zoneSelect instanceof HTMLSelectElement ? zoneSelect.value : '';

            const isServing = z === 1 && srvVal === 'club';
            const isSetter = setterId !== '' && zonePlayerId === setterId;

            if (zoneTile instanceof HTMLElement) {
                zoneTile.classList.toggle('is-serving', isServing);
                zoneTile.classList.toggle('is-setter', isSetter);
            }
            if (zoneBadge instanceof HTMLElement) {
                const badges = [];
                if (isServing) badges.push('SRV');
                if (isSetter) badges.push('SET');
                zoneBadge.textContent = badges.join(' · ');
            }
        }
    }

    function openSetupModal() {
        if (!(setupModal instanceof HTMLElement)) {
            return;
        }
        setSetupModalError('');
        populateSetupSelects();
        setupModal.hidden = false;
        document.body.classList.add('has-studio-modal-open');
        const firstFocus = setupModal.querySelector('[data-setup-set-pill].is-active')
            || setupModal.querySelector('select, button');
        if (firstFocus instanceof HTMLElement) {
            firstFocus.focus();
        }
    }

    function closeSetupModal() {
        if (!(setupModal instanceof HTMLElement)) {
            return;
        }
        setupModal.hidden = true;
        document.body.classList.remove('has-studio-modal-open');
    }

    function autoFillSetupLineup() {
        if (!(setupForm instanceof HTMLFormElement)) {
            return;
        }
        if (activePlayers.length < 6) {
            setSetupModalError(t('studio.auto_fill_error', null, 'At least 6 active players are required to auto-fill the court.'));
            return;
        }

        const libero = activePlayers.find((p) => p.position === 'libero') || null;
        const courtPool = activePlayers.filter((p) => !libero || p.userId !== libero.userId);
        if (courtPool.length < 6) {
            setSetupModalError(t('studio.auto_fill_non_libero_error', null, 'Need 6 non-libero active players for P1–P6.'));
            return;
        }

        const setter = courtPool.find((p) => p.position === 'setter') || courtPool[0];
        const others = courtPool.filter((p) => p.userId !== setter.userId);
        const six = [setter, ...others.slice(0, 5)];

        for (let z = 1; z <= 6; z += 1) {
            const zoneSelect = setupForm.querySelector(`[data-setup-zone="${z}"]`);
            if (zoneSelect instanceof HTMLSelectElement && six[z - 1]) {
                zoneSelect.value = String(six[z - 1].userId);
            }
        }

        const setterEl = setupForm.querySelector('[data-setup-setter]');
        if (setterEl instanceof HTMLSelectElement) {
            setterEl.value = String(setter.userId);
        }

        const liberoEl = setupForm.querySelector('[data-setup-libero]');
        if (liberoEl instanceof HTMLSelectElement) {
            liberoEl.value = libero ? String(libero.userId) : '';
        }

        setSetupModalError('');
        syncSetupModalVisuals();
    }

    function getActiveTempPlayerId() {
        if (!state.session) {
            return null;
        }
        if (rallyDraft.phase === 'our_reception') {
            return rallyDraft.temp.receiver?.userId ?? null;
        }
        if (rallyDraft.phase === 'our_set_system' || rallyDraft.phase === 'our_set_oos') {
            return rallyDraft.temp.setterPlayer?.userId ?? null;
        }
        if (rallyDraft.phase === 'setter_dump_outcome') {
            return rallyDraft.temp.dumpSetter?.userId ?? null;
        }
        if (rallyDraft.phase === 'our_attack') {
            return rallyDraft.temp.attacker?.userId ?? null;
        }
        if (rallyDraft.phase === 'opp_defense') {
            return rallyDraft.temp.defender?.userId ?? null;
        }
        if (rallyDraft.phase === 'our_serve') {
            return rallyDraft.temp.servePlayerId ?? state.currentCourtPositions?.p1?.userId ?? null;
        }
        return null;
    }

    function renderScoreboardAndCourt() {
        const session = state.session;
        const currentSet = session?.currentSet || 1;
        const currentServer = session?.currentServer || 'club';
        const currentRotation = session?.currentRotation || 1;

        const sets = Array.isArray(state.sets) ? state.sets : [];
        const activeSetObj = sets.find((s) => Number(s.setNumber) === Number(currentSet));
        const clubPts = activeSetObj ? activeSetObj.clubPoints : 0;
        const oppPts = activeSetObj ? activeSetObj.opponentPoints : 0;

        if (scoreClubEl instanceof HTMLElement) {
            scoreClubEl.textContent = String(clubPts);
        }
        if (scoreOppEl instanceof HTMLElement) {
            scoreOppEl.textContent = String(oppPts);
        }
        if (scoreSetLabelEl instanceof HTMLElement) {
            scoreSetLabelEl.textContent = `${t('studio.set_label', null, 'SET')} ${currentSet}`;
        }
        if (scoreMatchSetsEl instanceof HTMLElement) {
            scoreMatchSetsEl.textContent = `${t('studio.sets_label', null, 'SETS')} ${state.match?.scoreLabel || '0:0'}`;
        }
        if (scoreServerPillEl instanceof HTMLElement) {
            scoreServerPillEl.textContent = currentServer === 'club'
                ? `${t('studio.serve_label', null, 'Serve:')} ${clubName}`
                : `${t('studio.serve_label', null, 'Serve:')} ${opponentName}`;
        }
        if (mobileStudioMetaEl instanceof HTMLElement) {
            mobileStudioMetaEl.textContent = `${t('studio.set_label', null, 'SET')} ${currentSet} · ${clubPts}:${oppPts} · R${currentRotation}`;
        }
        if (courtRotationNumEl instanceof HTMLElement) {
            courtRotationNumEl.textContent = String(currentRotation);
        }
        if (courtRotationNumMobileEl instanceof HTMLElement) {
            courtRotationNumMobileEl.textContent = String(currentRotation);
        }

        const positions = state.currentCourtPositions || {};
        const setterId = positions.setter?.userId || null;
        const activePlayerId = getActiveTempPlayerId();

        for (let z = 1; z <= 6; z += 1) {
            const player = positions[`p${z}`] || null;
            const zoneCard = document.querySelector(`[data-court-zone="${z}"]`);
            const nameEl = document.querySelector(`[data-court-zone-name="${z}"]`);
            const mobileLabelEl = document.querySelector(`[data-court-zone-mobile="${z}"]`);
            const badgeEl = document.querySelector(`[data-court-zone-badge="${z}"]`);

            const isServer = z === 1 && currentServer === 'club';
            const isSetter = Boolean(player && setterId && player.userId === setterId);
            const isActive = Boolean(player && activePlayerId && player.userId === activePlayerId);

            if (zoneCard instanceof HTMLElement) {
                zoneCard.classList.toggle('court-zone--server', isServer);
                zoneCard.classList.toggle('court-zone--setter', isSetter);
                zoneCard.classList.toggle('court-zone--active', isActive);
            }
            if (nameEl instanceof HTMLElement) {
                nameEl.textContent = player ? `#${player.jerseyNumber ?? '?'} ${player.lastName}` : t('studio.unassigned', null, 'Unassigned');
            }
            if (mobileLabelEl instanceof HTMLElement) {
                mobileLabelEl.textContent = player ? `Z${z} #${player.jerseyNumber ?? '?'}` : `Z${z} —`;
            }
            if (badgeEl instanceof HTMLElement) {
                const tags = [];
                if (isActive) {
                    tags.push('ACTIVE');
                }
                if (isServer) {
                    tags.push('SRV');
                }
                if (isSetter && !isActive) {
                    tags.push('SET');
                }
                badgeEl.textContent = tags.join(' · ');
            }
        }

        if (courtLiberoEl instanceof HTMLElement) {
            const lib = positions.libero;
            courtLiberoEl.textContent = lib ? `#${lib.jerseyNumber ?? '?'} ${lib.fullName}` : t('studio.libero_none', null, 'None assigned');
        }
    }

    function pushStep(step) {
        const rawSec = rallyTimestampInput instanceof HTMLInputElement
            ? Number.parseInt(rallyTimestampInput.value || '0', 10)
            : getCurrentVideoTimeSec();
        const rawNote = rallyNoteInput instanceof HTMLInputElement ? rallyNoteInput.value.trim() : '';

        rallyDraft.steps.push({
            ...step,
            video_timestamp_sec: Number.isNaN(rawSec) ? getCurrentVideoTimeSec() : Math.max(0, rawSec),
            description: rawNote !== '' ? rawNote : (step.description || null),
            prevPhase: rallyDraft.phase,
            prevPointWinner: rallyDraft.pointWinner,
            prevTemp: { ...rallyDraft.temp },
        });

        timestampManuallyEdited = false;
        if (rallyNoteInput instanceof HTMLInputElement) {
            rallyNoteInput.value = '';
        }
        syncTimestampFromPlayer(true);
    }

    function renderGradeButton(label, sub, gradeClass, onClick) {
        const cls = gradeClass
            ? `studio-action-btn studio-grade-btn studio-grade-btn--${gradeClass}`
            : 'studio-action-btn studio-grade-btn';
        const btn = el('button', cls);
        btn.type = 'button';
        btn.appendChild(el('span', '', label));
        if (sub) {
            btn.appendChild(el('span', 'studio-action-btn__sub', sub));
        }
        btn.addEventListener('click', onClick);
        return btn;
    }

    function renderActionButton(label, sub, variantClass, onClick) {
        const btn = el('button', `studio-action-btn ${variantClass || ''}`);
        btn.type = 'button';
        btn.appendChild(el('span', '', label));
        if (sub) {
            btn.appendChild(el('span', 'studio-action-btn__sub', sub));
        }
        btn.addEventListener('click', onClick);
        return btn;
    }

    function renderPlayerPickerGrid(players, highlightIds, selectedId, onSelect) {
        const grid = el('div', 'studio-option-grid');
        const sorted = [...players].sort((a, b) => {
            const aHi = highlightIds.includes(a.userId) ? 0 : 1;
            const bHi = highlightIds.includes(b.userId) ? 0 : 1;
            if (aHi !== bHi) {
                return aHi - bHi;
            }
            return (a.jerseyNumber || 99) - (b.jerseyNumber || 99);
        });

        sorted.forEach((p) => {
            const isHi = highlightIds.includes(p.userId);
            const isSel = selectedId === p.userId;
            const label = `#${p.jerseyNumber ?? '?'} ${p.fullName}`;
            const sub = `${p.positionShort}${p.courtZone ? ` · Z${p.courtZone}` : ''}${isHi ? ` · ${t('studio.recommended', null, 'Recommended')}` : ''}`;
            const btn = renderActionButton(label, sub, isSel ? 'is-selected' : '', () => onSelect(p));
            grid.appendChild(btn);
        });

        return grid;
    }

    function renderRallyMachine() {
        if (!(rallyPanel instanceof HTMLElement)) {
            return;
        }

        const active = isSessionActive();
        const completed = state.session?.status === 'completed';
        if (startPanel instanceof HTMLElement) {
            startPanel.hidden = active;
        }
        if (startTitleEl instanceof HTMLElement) {
            startTitleEl.textContent = completed
                ? t('studio.complete_title', null, 'Analysis Saved')
                : t('studio.ready_title', null, 'Ready to Code Rallies');
        }
        if (startSubtitleEl instanceof HTMLElement) {
            startSubtitleEl.textContent = completed
                ? t('studio.complete_sub', null, 'Start a new analysis session for the next set.')
                : t('studio.ready_sub', null, 'Configure starting lineup, rotation, and first server to begin.');
        }
        if (startBtnEl instanceof HTMLElement) {
            startBtnEl.textContent = completed
                ? t('studio.complete_btn', null, 'Start Next Set Analysis')
                : t('studio.start_btn', null, 'Start Analysis');
        }
        if (completeBtn instanceof HTMLButtonElement) {
            completeBtn.disabled = !active;
        }
        rallyPanel.hidden = !active;
        if (setupSubmitBtn instanceof HTMLButtonElement) {
            setupSubmitBtn.textContent = active
                ? t('studio.save_lineup', null, 'Save Lineup')
                : t('studio.save_start', null, 'Save & Start Analysis');
        }

        if (!active) {
            return;
        }

        if (nextRallyNumEl instanceof HTMLElement) {
            nextRallyNumEl.textContent = String(state.nextRallyNumber || 1);
        }
        if (rallyContextEl instanceof HTMLElement) {
            const servingText = t('studio.serving', null, 'serving');
            const srv = state.session.currentServer === 'club' ? `${clubName} (${servingText})` : `${opponentName} (${servingText})`;
            rallyContextEl.textContent = `${t('studio.set_label', null, 'Set')} ${state.session.currentSet} · R${state.session.currentRotation} · ${srv}`;
        }

        if (rallyChainEl instanceof HTMLElement) {
            rallyChainEl.textContent = '';
            rallyDraft.steps.forEach((step, idx) => {
                const who = step.team_side === 'opponent'
                    ? 'OPP'
                    : (step.player_label || 'CLUB');
                const detail = step.action_detail ? ` (${step.action_detail})` : '';
                const evalSym = evalSymbols[step.evaluation] || step.evaluation;
                rallyChainEl.appendChild(
                    el('span', 'studio-chain__item', `${idx + 1}. ${who}: ${step.skill.toUpperCase()}${detail} [${evalSym}] @ ${formatSeconds(step.video_timestamp_sec)}`)
                );
            });
        }

        if (rallyBackBtn instanceof HTMLButtonElement) {
            rallyBackBtn.disabled = rallyDraft.steps.length === 0;
        }
        if (rallySaveBtn instanceof HTMLButtonElement) {
            rallySaveBtn.disabled = rallyDraft.pointWinner === null || rallyDraft.steps.length === 0;
        }

        if (!(rallyStepHostEl instanceof HTMLElement)) {
            return;
        }
        rallyStepHostEl.textContent = '';

        const onCourt = getOnCourtPlayers();
        const libero = getLiberoPlayer();
        const setter = getSetterPlayer();
        const allCourtWithLibero = libero ? [...onCourt, { ...libero, courtZone: null }] : onCourt;

        if (rallyDraft.phase === 'rally_complete') {
            const winnerName = rallyDraft.pointWinner === 'club' ? clubName : opponentName;
            rallyStepHostEl.appendChild(el('p', 'studio-step-prompt', t('studio.point_winner', { team: winnerName }, `Point: ${winnerName}`)));
            renderScoreboardAndCourt();
            return;
        }

        if (rallyDraft.phase === 'opp_serve') {
            rallyStepHostEl.appendChild(el('p', 'studio-step-prompt', t('studio.step_opp_serve', { opponent: opponentName }, `1. ${opponentName} Serve`)));
            const grid = el('div', 'studio-grade-grid');
            grid.appendChild(renderGradeButton('! In Play', 'Reception', 'neu', () => {
                pushStep({
                    team_side: 'opponent',
                    skill: 'serve',
                    evaluation: 'neutral',
                    player_user_id: null,
                    action_detail: 'in_play',
                    zone_from: 1,
                    zone_to: 6,
                });
                rallyDraft.phase = 'our_reception';
                renderRallyMachine();
            }));
            grid.appendChild(renderGradeButton('/ Opp Ace', `Pt ${opponentName}`, 'err', () => {
                pushStep({
                    team_side: 'opponent',
                    skill: 'serve',
                    evaluation: 'kill',
                    player_user_id: null,
                    action_detail: 'opp_ace',
                    zone_from: 1,
                    zone_to: 6,
                });
                rallyDraft.pointWinner = 'opponent';
                rallyDraft.phase = 'rally_complete';
                renderRallyMachine();
            }));
            grid.appendChild(renderGradeButton('# Opp Error', `Pt ${clubName}`, 'pos', () => {
                pushStep({
                    team_side: 'opponent',
                    skill: 'serve',
                    evaluation: 'error',
                    player_user_id: null,
                    action_detail: 'opp_serve_error',
                    zone_from: 1,
                    zone_to: null,
                });
                rallyDraft.pointWinner = 'club';
                rallyDraft.phase = 'rally_complete';
                renderRallyMachine();
            }));
            rallyStepHostEl.appendChild(grid);
            renderScoreboardAndCourt();
            return;
        }

        if (rallyDraft.phase === 'our_serve') {
            const p1Server = state.currentCourtPositions?.p1 || onCourt[0] || null;
            if (!rallyDraft.temp.servePlayerId && p1Server) {
                rallyDraft.temp.servePlayerId = p1Server.userId;
                rallyDraft.temp.servePlayerLabel = `#${p1Server.jerseyNumber ?? '?'} ${p1Server.lastName}`;
            }
            if (!rallyDraft.temp.serveType) {
                rallyDraft.temp.serveType = 'jump_serve';
            }
            if (!rallyDraft.temp.serveZoneTo) {
                rallyDraft.temp.serveZoneTo = 5;
            }

            rallyStepHostEl.appendChild(
                el('p', 'studio-step-prompt', `${t('studio.step_our_serve', null, '1. Our Serve')} (${rallyDraft.temp.servePlayerLabel || 'P1'})`)
            );

            const typeGrid = el('div', 'studio-option-grid');
            [
                { id: 'jump_serve', label: 'Jump Serve' },
                { id: 'float_serve', label: 'Float Serve' },
                { id: 'hybrid_serve', label: 'Hybrid Serve' },
            ].forEach((opt) => {
                typeGrid.appendChild(renderActionButton(opt.label, 'Serve Type', rallyDraft.temp.serveType === opt.id ? 'is-selected' : '', () => {
                    rallyDraft.temp.serveType = opt.id;
                    renderRallyMachine();
                }));
            });
            rallyStepHostEl.appendChild(typeGrid);

            const zoneRow = el('div', 'studio-controls__group');
            zoneRow.appendChild(el('span', 'studio-section-label', t('studio.target_zone', null, 'Target Zone')));
            for (let z = 1; z <= 9; z += 1) {
                const zBtn = el('button', `studio-speed-btn ${rallyDraft.temp.serveZoneTo === z ? 'is-active' : ''}`, `Z${z}`);
                zBtn.type = 'button';
                zBtn.addEventListener('click', () => {
                    rallyDraft.temp.serveZoneTo = z;
                    renderRallyMachine();
                });
                zoneRow.appendChild(zBtn);
            }
            rallyStepHostEl.appendChild(zoneRow);

            const outGrid = el('div', 'studio-grade-grid');
            outGrid.appendChild(renderGradeButton('# Ace', `Pt ${clubName}`, 'kill', () => {
                pushStep({
                    team_side: 'club',
                    skill: 'serve',
                    evaluation: 'kill',
                    player_user_id: rallyDraft.temp.servePlayerId || null,
                    player_label: rallyDraft.temp.servePlayerLabel || 'P1',
                    action_detail: rallyDraft.temp.serveType,
                    zone_from: 1,
                    zone_to: rallyDraft.temp.serveZoneTo,
                });
                rallyDraft.temp = {};
                rallyDraft.pointWinner = 'club';
                rallyDraft.phase = 'rally_complete';
                renderRallyMachine();
            }));
            outGrid.appendChild(renderGradeButton('! In Play', 'Defense', 'neu', () => {
                pushStep({
                    team_side: 'club',
                    skill: 'serve',
                    evaluation: 'neutral',
                    player_user_id: rallyDraft.temp.servePlayerId || null,
                    player_label: rallyDraft.temp.servePlayerLabel || 'P1',
                    action_detail: rallyDraft.temp.serveType,
                    zone_from: 1,
                    zone_to: rallyDraft.temp.serveZoneTo,
                });
                rallyDraft.temp = {};
                rallyDraft.phase = 'opp_defense';
                renderRallyMachine();
            }));
            outGrid.appendChild(renderGradeButton('/ Error', `Pt ${opponentName}`, 'err', () => {
                pushStep({
                    team_side: 'club',
                    skill: 'serve',
                    evaluation: 'error',
                    player_user_id: rallyDraft.temp.servePlayerId || null,
                    player_label: rallyDraft.temp.servePlayerLabel || 'P1',
                    action_detail: rallyDraft.temp.serveType,
                    zone_from: 1,
                    zone_to: rallyDraft.temp.serveZoneTo,
                });
                rallyDraft.temp = {};
                rallyDraft.pointWinner = 'opponent';
                rallyDraft.phase = 'rally_complete';
                renderRallyMachine();
            }));
            rallyStepHostEl.appendChild(outGrid);
            renderScoreboardAndCourt();
            return;
        }

        if (rallyDraft.phase === 'our_reception') {
            const backRowIds = onCourt
                .filter((p) => [1, 5, 6].includes(p.courtZone) || p.position === 'outside_hitter')
                .map((p) => p.userId);
            if (libero) {
                backRowIds.unshift(libero.userId);
            }
            if (!rallyDraft.temp.receiver) {
                rallyDraft.temp.receiver = libero || onCourt.find((p) => p.courtZone === 6) || onCourt[0] || null;
            }

            rallyStepHostEl.appendChild(el('p', 'studio-step-prompt', t('studio.step_our_reception', null, '2. Our Reception — Passer & Outcome Grade')));
            rallyStepHostEl.appendChild(
                renderPlayerPickerGrid(allCourtWithLibero, backRowIds, rallyDraft.temp.receiver?.userId || null, (p) => {
                    rallyDraft.temp.receiver = p;
                    renderRallyMachine();
                })
            );

            const evalGrid = el('div', 'studio-grade-grid');
            [
                { eval: 'perfect', label: '# Perf', sub: 'In-Sys', next: 'our_set_system', grade: 'kill' },
                { eval: 'positive', label: '+ Pos', sub: 'In-Sys', next: 'our_set_system', grade: 'pos' },
                { eval: 'neutral', label: '! Neu', sub: 'Playable', next: 'our_set_system', grade: 'neu' },
                { eval: 'negative', label: '- Neg', sub: 'OOS', next: 'our_set_oos', grade: 'neg' },
                { eval: 'error', label: '= Err', sub: `Pt ${opponentName}`, next: 'rally_complete', grade: 'err' },
            ].forEach((opt) => {
                evalGrid.appendChild(renderGradeButton(opt.label, opt.sub, opt.grade, () => {
                    const rec = rallyDraft.temp.receiver;
                    if (!rec) {
                        showFeedback('Select the receiving player first.', true);
                        return;
                    }
                    pushStep({
                        team_side: 'club',
                        skill: 'reception',
                        evaluation: opt.eval,
                        player_user_id: rec.userId,
                        player_label: `#${rec.jerseyNumber ?? '?'} ${rec.lastName}`,
                        action_detail: `${opt.eval}_pass`,
                        zone_from: rec.courtZone || 6,
                        zone_to: 3,
                    });
                    rallyDraft.temp = {};
                    if (opt.eval === 'error') {
                        rallyDraft.pointWinner = 'opponent';
                    }
                    rallyDraft.phase = opt.next;
                    renderRallyMachine();
                }));
            });
            rallyStepHostEl.appendChild(evalGrid);
            renderScoreboardAndCourt();
            return;
        }

        if (rallyDraft.phase === 'our_set_system' || rallyDraft.phase === 'our_set_oos') {
            const isSystem = rallyDraft.phase === 'our_set_system';
            if (!rallyDraft.temp.setterPlayer) {
                rallyDraft.temp.setterPlayer = isSystem ? (setter || onCourt[0]) : (onCourt[0] || setter);
            }

            rallyStepHostEl.appendChild(
                el('p', 'studio-step-prompt', isSystem
                    ? t('studio.step_setter_dist', null, '3. Setter Distribution')
                    : t('studio.step_oos_freeball', null, '3. Out-of-System Set or Freeball'))
            );

            rallyStepHostEl.appendChild(
                renderPlayerPickerGrid(
                    allCourtWithLibero,
                    setter ? [setter.userId] : [],
                    rallyDraft.temp.setterPlayer?.userId || null,
                    (p) => {
                        rallyDraft.temp.setterPlayer = p;
                        renderRallyMachine();
                    }
                )
            );

            const targets = [
                { detail: 'left_wing', label: 'Zone 4 Left Wing', zone: 4 },
                { detail: 'right_wing', label: 'Zone 2 Right Wing', zone: 2 },
                { detail: 'middle_quick', label: 'Middle Quick', zone: 3 },
                { detail: 'pipe', label: 'Pipe (Zone 6)', zone: 6 },
                { detail: 'back_row', label: 'Back Row (Zone 1)', zone: 1 },
            ];
            if (isSystem) {
                targets.push({ detail: 'dump', label: 'Setter Dump', zone: 3 });
            }

            const targetGrid = el('div', 'studio-option-grid');
            targets.forEach((t) => {
                targetGrid.appendChild(renderActionButton(t.label, isSystem ? 'In-System Set' : 'Out-of-System', '', () => {
                    const sp = rallyDraft.temp.setterPlayer;
                    if (!sp) {
                        return;
                    }
                    if (t.detail === 'dump') {
                        rallyDraft.temp.dumpSetter = sp;
                        rallyDraft.phase = 'setter_dump_outcome';
                        renderRallyMachine();
                        return;
                    }
                    pushStep({
                        team_side: 'club',
                        skill: 'set',
                        evaluation: isSystem ? 'positive' : 'neutral',
                        player_user_id: sp.userId,
                        player_label: `#${sp.jerseyNumber ?? '?'} ${sp.lastName}`,
                        action_detail: t.detail,
                        zone_from: sp.courtZone || 3,
                        zone_to: t.zone,
                    });
                    rallyDraft.temp = { setTarget: t.detail, targetZone: t.zone };
                    rallyDraft.phase = 'our_attack';
                    renderRallyMachine();
                }));
            });

            if (!isSystem) {
                targetGrid.appendChild(renderActionButton('Freeball Over Net', 'Opponent Attacks -> Defense', '', () => {
                    const sp = rallyDraft.temp.setterPlayer;
                    pushStep({
                        team_side: 'club',
                        skill: 'freeball',
                        evaluation: 'neutral',
                        player_user_id: sp?.userId || null,
                        player_label: sp ? `#${sp.jerseyNumber ?? '?'} ${sp.lastName}` : 'Club',
                        action_detail: 'freeball_over',
                        zone_from: sp?.courtZone || 6,
                        zone_to: 6,
                    });
                    rallyDraft.temp = {};
                    rallyDraft.phase = 'opp_defense';
                    renderRallyMachine();
                }));
                targetGrid.appendChild(renderActionButton('Freeball Error', `Point ${opponentName}`, 'studio-action-btn--loss', () => {
                    const sp = rallyDraft.temp.setterPlayer;
                    pushStep({
                        team_side: 'club',
                        skill: 'freeball',
                        evaluation: 'error',
                        player_user_id: sp?.userId || null,
                        player_label: sp ? `#${sp.jerseyNumber ?? '?'} ${sp.lastName}` : 'Club',
                        action_detail: 'freeball_error',
                        zone_from: sp?.courtZone || 6,
                        zone_to: null,
                    });
                    rallyDraft.temp = {};
                    rallyDraft.pointWinner = 'opponent';
                    rallyDraft.phase = 'rally_complete';
                    renderRallyMachine();
                }));
            }

            rallyStepHostEl.appendChild(targetGrid);
            renderScoreboardAndCourt();
            return;
        }

        if (rallyDraft.phase === 'setter_dump_outcome') {
            const ds = rallyDraft.temp.dumpSetter || setter || onCourt[0];
            rallyStepHostEl.appendChild(el('p', 'studio-step-prompt', `Setter Dump Outcome (#${ds?.jerseyNumber ?? '?'} ${ds?.lastName || ''})`));
            const grid = el('div', 'studio-grade-grid');
            [
                { eval: 'kill', label: '# Kill', sub: `Pt ${clubName}`, winner: 'club', next: 'rally_complete', grade: 'kill' },
                { eval: 'neutral', label: '! In Play', sub: 'Defense', winner: null, next: 'opp_defense', grade: 'neu' },
                { eval: 'blocked', label: '/ Blocked', sub: `Pt ${opponentName}`, winner: 'opponent', next: 'rally_complete', grade: 'neg' },
                { eval: 'error', label: '= Err', sub: `Pt ${opponentName}`, winner: 'opponent', next: 'rally_complete', grade: 'err' },
            ].forEach((opt) => {
                grid.appendChild(renderGradeButton(opt.label, opt.sub, opt.grade, () => {
                    pushStep({
                        team_side: 'club',
                        skill: 'set',
                        evaluation: opt.eval,
                        player_user_id: ds?.userId || null,
                        player_label: ds ? `#${ds.jerseyNumber ?? '?'} ${ds.lastName}` : 'Setter',
                        action_detail: 'dump',
                        zone_from: ds?.courtZone || 2,
                        zone_to: 3,
                    });
                    rallyDraft.temp = {};
                    rallyDraft.pointWinner = opt.winner;
                    rallyDraft.phase = opt.next;
                    renderRallyMachine();
                }));
            });
            rallyStepHostEl.appendChild(grid);
            renderScoreboardAndCourt();
            return;
        }

        if (rallyDraft.phase === 'our_attack') {
            const target = rallyDraft.temp.setTarget || 'left_wing';
            const recommendedIds = onCourt
                .filter((p) => {
                    if (target === 'left_wing') return p.position === 'outside_hitter' || p.courtZone === 4;
                    if (target === 'right_wing') return p.position === 'opposite' || p.courtZone === 2;
                    if (target === 'middle_quick') return p.position === 'middle_blocker' || p.courtZone === 3;
                    if (target === 'pipe') return p.position === 'outside_hitter' || p.courtZone === 6;
                    if (target === 'back_row') return p.position === 'opposite' || p.courtZone === 1;
                    return true;
                })
                .map((p) => p.userId);

            if (!rallyDraft.temp.attacker) {
                rallyDraft.temp.attacker = onCourt.find((p) => recommendedIds.includes(p.userId)) || onCourt[0] || null;
            }
            if (!rallyDraft.temp.shotDirection) {
                rallyDraft.temp.shotDirection = 'cross';
            }

            rallyStepHostEl.appendChild(el('p', 'studio-step-prompt', t('studio.step_our_attack', null, 'Step 4: Our Attack — Attacker, Shot Direction & Outcome')));
            rallyStepHostEl.appendChild(
                renderPlayerPickerGrid(onCourt, recommendedIds, rallyDraft.temp.attacker?.userId || null, (p) => {
                    rallyDraft.temp.attacker = p;
                    renderRallyMachine();
                })
            );

            const dirGrid = el('div', 'studio-option-grid');
            [
                { id: 'line', label: 'Line' },
                { id: 'cross', label: 'Cross-Court' },
                { id: 'tip', label: 'Tip / Lob' },
                { id: 'block_out', label: 'Block-Out' },
                { id: 'tool', label: 'Tool' },
            ].forEach((dir) => {
                dirGrid.appendChild(renderActionButton(dir.label, 'Shot Direction', rallyDraft.temp.shotDirection === dir.id ? 'is-selected' : '', () => {
                    rallyDraft.temp.shotDirection = dir.id;
                    renderRallyMachine();
                }));
            });
            rallyStepHostEl.appendChild(dirGrid);

            const outGrid = el('div', 'studio-grade-grid');
            [
                { eval: 'kill', label: '# Kill', sub: `Pt ${clubName}`, winner: 'club', next: 'rally_complete', grade: 'kill' },
                { eval: 'neutral', label: '! In Play', sub: 'Defense', winner: null, next: 'opp_defense', grade: 'neu' },
                { eval: 'blocked', label: '/ Blk', sub: `Pt ${opponentName}`, winner: 'opponent', next: 'rally_complete', grade: 'neg' },
                { eval: 'error', label: '= Err', sub: `Pt ${opponentName}`, winner: 'opponent', next: 'rally_complete', grade: 'err' },
            ].forEach((opt) => {
                outGrid.appendChild(renderGradeButton(opt.label, opt.sub, opt.grade, () => {
                    const att = rallyDraft.temp.attacker;
                    if (!att) {
                        return;
                    }
                    pushStep({
                        team_side: 'club',
                        skill: 'attack',
                        evaluation: opt.eval,
                        player_user_id: att.userId,
                        player_label: `#${att.jerseyNumber ?? '?'} ${att.lastName}`,
                        action_detail: rallyDraft.temp.shotDirection,
                        zone_from: rallyDraft.temp.targetZone || att.courtZone || 4,
                        zone_to: 5,
                    });
                    rallyDraft.temp = {};
                    rallyDraft.pointWinner = opt.winner;
                    rallyDraft.phase = opt.next;
                    renderRallyMachine();
                }));
            });
            rallyStepHostEl.appendChild(outGrid);
            renderScoreboardAndCourt();
            return;
        }

        if (rallyDraft.phase === 'opp_defense') {
            if (!rallyDraft.temp.defender) {
                rallyDraft.temp.defender = libero || onCourt.find((p) => p.courtZone === 3) || onCourt[0] || null;
            }
            const frontRowIds = onCourt.filter((p) => [2, 3, 4].includes(p.courtZone)).map((p) => p.userId);

            rallyStepHostEl.appendChild(el('p', 'studio-step-prompt', t('studio.step_opp_defense', null, 'Opponent Attack / Our Defense')));

            rallyStepHostEl.appendChild(
                renderPlayerPickerGrid(allCourtWithLibero, frontRowIds, rallyDraft.temp.defender?.userId || null, (p) => {
                    rallyDraft.temp.defender = p;
                    renderRallyMachine();
                })
            );

            const grid = el('div', 'studio-grade-grid');
            grid.appendChild(renderGradeButton('# Block', `Pt ${clubName}`, 'kill', () => {
                const def = rallyDraft.temp.defender;
                pushStep({
                    team_side: 'club',
                    skill: 'block',
                    evaluation: 'kill',
                    player_user_id: def?.userId || null,
                    player_label: def ? `#${def.jerseyNumber ?? '?'} ${def.lastName}` : 'Blocker',
                    action_detail: 'stuff_block',
                    zone_from: def?.courtZone || 3,
                    zone_to: 4,
                });
                rallyDraft.temp = {};
                rallyDraft.pointWinner = 'club';
                rallyDraft.phase = 'rally_complete';
                renderRallyMachine();
            }));
            grid.appendChild(renderGradeButton('+ Dig', 'Transition', 'pos', () => {
                const def = rallyDraft.temp.defender;
                pushStep({
                    team_side: 'club',
                    skill: 'dig',
                    evaluation: 'positive',
                    player_user_id: def?.userId || null,
                    player_label: def ? `#${def.jerseyNumber ?? '?'} ${def.lastName}` : 'Defender',
                    action_detail: 'dig_transition',
                    zone_from: def?.courtZone || 5,
                    zone_to: 3,
                });
                rallyDraft.temp = {};
                rallyDraft.phase = 'our_set_system';
                renderRallyMachine();
            }));
            grid.appendChild(renderGradeButton('# Opp Err', `Pt ${clubName}`, 'neu', () => {
                pushStep({
                    team_side: 'opponent',
                    skill: 'attack',
                    evaluation: 'error',
                    player_user_id: null,
                    action_detail: 'opp_error',
                    zone_from: 4,
                    zone_to: null,
                });
                rallyDraft.temp = {};
                rallyDraft.pointWinner = 'club';
                rallyDraft.phase = 'rally_complete';
                renderRallyMachine();
            }));
            grid.appendChild(renderGradeButton('/ Opp Kill', `Pt ${opponentName}`, 'err', () => {
                pushStep({
                    team_side: 'opponent',
                    skill: 'attack',
                    evaluation: 'kill',
                    player_user_id: null,
                    action_detail: 'opp_kill',
                    zone_from: 4,
                    zone_to: 5,
                });
                rallyDraft.temp = {};
                rallyDraft.pointWinner = 'opponent';
                rallyDraft.phase = 'rally_complete';
                renderRallyMachine();
            }));
            rallyStepHostEl.appendChild(grid);
            renderScoreboardAndCourt();
        }
    }

    function renderTimeline() {
        if (!(timelineListEl instanceof HTMLElement)) {
            return;
        }

        const allEvents = Array.isArray(state.events) ? state.events : [];
        const filterSet = filterSetEl instanceof HTMLSelectElement ? filterSetEl.value : '';
        const filterSkill = filterSkillEl instanceof HTMLSelectElement ? filterSkillEl.value : '';
        const filterPlayer = filterPlayerEl instanceof HTMLSelectElement ? filterPlayerEl.value : '';

        const filtered = allEvents.filter((ev) => {
            if (filterSet && String(ev.setNumber) !== filterSet) {
                return false;
            }
            if (filterSkill && ev.skill !== filterSkill) {
                return false;
            }
            if (filterPlayer && String(ev.playerUserId || '') !== filterPlayer) {
                return false;
            }
            return true;
        });

        const reversed = [...filtered].reverse();
        timelineListEl.textContent = '';

        if (undoLastBtn instanceof HTMLButtonElement) {
            undoLastBtn.disabled = !state.lastEventId;
        }
        if (timelineCountEl instanceof HTMLElement) {
            timelineCountEl.textContent = filtered.length === allEvents.length
                ? t('studio.events_count_plain', { count: String(allEvents.length) }, `${allEvents.length} events`)
                : t('studio.events_count_filtered', { visible: String(filtered.length), total: String(allEvents.length) }, `${filtered.length} of ${allEvents.length} events`);
        }

        if (reversed.length === 0) {
            timelineListEl.appendChild(el('li', 'matches-empty', t('studio.no_events', null, 'No rally events recorded yet.')));
            return;
        }

        reversed.forEach((ev) => {
            const li = el('li', 'timeline-item');
            const left = el('div', 'timeline-item__left');

            const isClubWinEv = ev.teamSide === 'club' && (ev.evaluation === 'kill' || ev.evaluation === 'perfect');
            const seekBtn = el(
                'button',
                isClubWinEv ? 'timeline-seek-btn timeline-seek-btn--win' : 'timeline-seek-btn',
                ev.formattedTimestamp || formatSeconds(ev.videoTimestampSec)
            );
            seekBtn.type = 'button';
            seekBtn.addEventListener('click', () => {
                seekVideoTo(Math.max(0, Number(ev.videoTimestampSec || 0) - 2));
            });
            left.appendChild(seekBtn);

            const body = el('div', 'timeline-item__body');
            const who = ev.teamSide === 'opponent'
                ? opponentName
                : (ev.playerName ? `#${ev.playerJerseyNumber ?? '?'} ${ev.playerName}` : clubName);
            const detail = ev.actionDetail ? ` · ${ev.actionDetail}` : '';
            const evalSym = evalSymbols[ev.evaluation] || ev.evaluation;
            const ptBadge = ev.pointAwardedTo
                ? ` · PT ${ev.pointAwardedTo === 'club' ? clubName : opponentName}`
                : '';
            body.appendChild(
                el('strong', 'timeline-item__title', `S${ev.setNumber} R${ev.rallyNumber} · ${ev.skill.toUpperCase()} (${evalSym})${detail}`)
            );
            body.appendChild(
                el('span', 'timeline-item__meta', `${who}${ev.rotation ? ` · Rot ${ev.rotation}` : ''}${ptBadge}${ev.description ? ` · ${ev.description}` : ''}`)
            );
            left.appendChild(body);
            li.appendChild(left);

            const delBtn = el('button', 'studio-btn studio-btn--control studio-btn--xs', t('matches.delete', null, 'Delete'));
            delBtn.type = 'button';
            delBtn.addEventListener('click', () => handleDeleteRally(ev.id));
            li.appendChild(delBtn);

            timelineListEl.appendChild(li);
        });
    }

    function renderAll() {
        populateSetupSelects();
        renderScoreboardAndCourt();
        renderRallyMachine();
        renderTimeline();
    }

    async function handleSetupSubmit(event) {
        event.preventDefault();
        if (!(setupForm instanceof HTMLFormElement)) {
            return;
        }

        const formData = new FormData(setupForm);
        const videoId = videoSelectEl instanceof HTMLSelectElement && videoSelectEl.value
            ? Number(videoSelectEl.value)
            : (state.session?.matchVideoId ?? state.videos?.[0]?.id ?? null);

        const payload = {
            current_set: Number(formData.get('current_set') || 1),
            current_rotation: Number(formData.get('current_rotation') || 1),
            starting_server: String(formData.get('starting_server') || 'club'),
            match_video_id: videoId ? Number(videoId) : null,
            lineup: {
                p1: Number(formData.get('p1') || 0),
                p2: Number(formData.get('p2') || 0),
                p3: Number(formData.get('p3') || 0),
                p4: Number(formData.get('p4') || 0),
                p5: Number(formData.get('p5') || 0),
                p6: Number(formData.get('p6') || 0),
                setter_user_id: Number(formData.get('setter_user_id') || 0),
                libero_user_id: formData.get('libero_user_id') ? Number(formData.get('libero_user_id')) : null,
            },
        };

        try {
            setSetupModalError('');
            if (setupSubmitBtn instanceof HTMLButtonElement) {
                setupSubmitBtn.disabled = true;
            }
            const res = await apiRequest(`/api/analytics/${matchId}/setup`, 'POST', payload);
            state = res.state;
            closeSetupModal();
            rallyDraft = createEmptyDraft();
            renderAll();
            showFeedback(t('studio.saved_setup', null, 'Lineup and starting rotation saved.'));
        } catch (error) {
            setSetupModalError(error instanceof Error ? error.message : t('common.error_generic', null, 'Unable to save setup.'));
        } finally {
            if (setupSubmitBtn instanceof HTMLButtonElement) {
                setupSubmitBtn.disabled = false;
            }
        }
    }

    async function handleSaveRally() {
        if (rallyDraft.pointWinner === null || rallyDraft.steps.length === 0) {
            return;
        }

        if (rallySaveBtn instanceof HTMLButtonElement) {
            rallySaveBtn.disabled = true;
        }

        const videoId = videoSelectEl instanceof HTMLSelectElement && videoSelectEl.value
            ? Number(videoSelectEl.value)
            : (state.session?.matchVideoId ?? state.videos?.[0]?.id ?? null);

        const payload = {
            set_number: state.session?.currentSet || 1,
            match_video_id: videoId,
            point_awarded_to: rallyDraft.pointWinner,
            steps: rallyDraft.steps.map((s) => ({
                team_side: s.team_side,
                skill: s.skill,
                evaluation: s.evaluation,
                player_user_id: s.player_user_id ?? null,
                action_detail: s.action_detail ?? null,
                zone_from: s.zone_from ?? null,
                zone_to: s.zone_to ?? null,
                video_timestamp_sec: s.video_timestamp_sec ?? 0,
                description: s.description ?? null,
            })),
        };

        try {
            showFeedback(t('common.loading', null, 'Saving rally...'));
            const res = await apiRequest(`/api/analytics/${matchId}/rallies`, 'POST', payload);
            state = res.state;
            rallyDraft = createEmptyDraft();
            renderAll();
            const rotNote = res.sideOutRotated ? ' Side-out!' : '';
            showFeedback(`${t('studio.saved_rally', null, 'Rally saved.')} (#${res.rallyNumber})${rotNote}`);
        } catch (error) {
            showFeedback(error instanceof Error ? error.message : t('common.error_generic', null, 'Failed to save rally.'), true);
            if (rallySaveBtn instanceof HTMLButtonElement) {
                rallySaveBtn.disabled = false;
            }
        }
    }

    async function handleDeleteRally(eventId) {
        if (!eventId) {
            return;
        }
        try {
            showFeedback(t('common.loading', null, 'Undoing rally...'));
            const res = await apiRequest(`/api/analytics/${matchId}/events/${eventId}`, 'DELETE');
            state = res.state;
            rallyDraft = createEmptyDraft();
            renderAll();
            showFeedback(t('studio.undone', null, 'Last event removed.'));
        } catch (error) {
            showFeedback(error instanceof Error ? error.message : t('studio.undo_error', null, 'Failed to undo rally.'), true);
        }
    }

    function setLeaveModalError(message) {
        if (!(leaveModalErrorEl instanceof HTMLElement)) {
            return;
        }
        if (!message) {
            leaveModalErrorEl.hidden = true;
            leaveModalErrorEl.textContent = '';
            return;
        }
        leaveModalErrorEl.hidden = false;
        leaveModalErrorEl.textContent = message;
    }

    function setLeaveModalBusy(busy) {
        if (leaveDiscardBtn instanceof HTMLButtonElement) leaveDiscardBtn.disabled = busy;
        if (leaveCompleteBtn instanceof HTMLButtonElement) leaveCompleteBtn.disabled = busy;
        leaveStayBtns.forEach((btn) => {
            if (btn instanceof HTMLButtonElement) btn.disabled = busy;
        });
    }

    function openLeaveModal(href, form) {
        if (!(leaveModal instanceof HTMLElement)) {
            return;
        }
        pendingLeaveHref = href || null;
        pendingLeaveForm = form || null;
        setLeaveModalError('');
        setLeaveModalBusy(false);
        leaveModal.hidden = false;
        document.body.classList.add('has-studio-modal-open');
        if (leaveCompleteBtn instanceof HTMLElement) {
            leaveCompleteBtn.focus();
        }
    }

    function closeLeaveModal() {
        if (!(leaveModal instanceof HTMLElement)) {
            return;
        }
        leaveModal.hidden = true;
        pendingLeaveHref = null;
        pendingLeaveForm = null;
        if (!(setupModal instanceof HTMLElement) || setupModal.hidden) {
            document.body.classList.remove('has-studio-modal-open');
        }
    }

    function proceedPendingLeave() {
        const href = pendingLeaveHref;
        const form = pendingLeaveForm;
        allowUnload = true;
        pendingLeaveHref = null;
        pendingLeaveForm = null;
        if (form instanceof HTMLFormElement) {
            form.submit();
        } else if (href) {
            window.location.href = href;
        }
    }

    async function handleLeaveWithComplete() {
        try {
            setLeaveModalError('');
            setLeaveModalBusy(true);
            if (isSessionActive()) {
                const res = await apiRequest(`/api/analytics/${matchId}/complete`, 'POST', {});
                state = res.state;
            }
            rallyDraft = createEmptyDraft();
            proceedPendingLeave();
        } catch (error) {
            setLeaveModalBusy(false);
            setLeaveModalError(error instanceof Error ? error.message : 'Unable to save analysis.');
        }
    }

    async function handleLeaveWithDiscard() {
        try {
            setLeaveModalError('');
            setLeaveModalBusy(true);
            if (isSessionActive()) {
                const res = await apiRequest(`/api/analytics/${matchId}/discard`, 'POST', {});
                state = res.state;
            }
            rallyDraft = createEmptyDraft();
            proceedPendingLeave();
        } catch (error) {
            setLeaveModalBusy(false);
            setLeaveModalError(error instanceof Error ? error.message : 'Unable to discard analysis.');
        }
    }

    async function handleCompleteAnalysis() {
        if (!isSessionActive()) {
            return;
        }
        try {
            if (completeBtn instanceof HTMLButtonElement) {
                completeBtn.disabled = true;
            }
            const res = await apiRequest(`/api/analytics/${matchId}/complete`, 'POST', {});
            state = res.state;
            rallyDraft = createEmptyDraft();
            renderAll();
            showFeedback(t('studio.completed', null, 'Analysis marked as completed.'));
        } catch (error) {
            if (completeBtn instanceof HTMLButtonElement) {
                completeBtn.disabled = !isSessionActive();
            }
            showFeedback(error instanceof Error ? error.message : t('common.error_generic', null, 'Unable to complete analysis.'), true);
        }
    }

    if (setupForm instanceof HTMLFormElement) {
        setupForm.addEventListener('submit', handleSetupSubmit);
        setupForm.querySelectorAll('[data-setup-set-pill]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const input = setupForm.querySelector('[data-setup-set]');
                if (input instanceof HTMLInputElement) {
                    input.value = btn.getAttribute('data-setup-set-pill') || '1';
                    syncSetupModalVisuals();
                }
            });
        });
        setupForm.querySelectorAll('[data-setup-rot-pill]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const input = setupForm.querySelector('[data-setup-rotation]');
                if (input instanceof HTMLInputElement) {
                    input.value = btn.getAttribute('data-setup-rot-pill') || '1';
                    syncSetupModalVisuals();
                }
            });
        });
        setupForm.querySelectorAll('[data-setup-srv-pill]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const input = setupForm.querySelector('[data-setup-server]');
                if (input instanceof HTMLInputElement) {
                    input.value = btn.getAttribute('data-setup-srv-pill') || 'club';
                    syncSetupModalVisuals();
                }
            });
        });
        setupForm.querySelectorAll('[data-setup-zone], [data-setup-setter]').forEach((selectEl) => {
            selectEl.addEventListener('change', syncSetupModalVisuals);
        });
    }
    if (autofillBtn instanceof HTMLButtonElement) {
        autofillBtn.addEventListener('click', autoFillSetupLineup);
    }
    openSetupModalBtns.forEach((btn) => {
        btn.addEventListener('click', openSetupModal);
    });
    closeSetupModalBtns.forEach((btn) => {
        btn.addEventListener('click', closeSetupModal);
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            if (leaveModal instanceof HTMLElement && !leaveModal.hidden) {
                closeLeaveModal();
            } else if (setupModal instanceof HTMLElement && !setupModal.hidden) {
                closeSetupModal();
            }
        }
    });
    leaveStayBtns.forEach((btn) => {
        btn.addEventListener('click', closeLeaveModal);
    });
    if (leaveDiscardBtn instanceof HTMLButtonElement) {
        leaveDiscardBtn.addEventListener('click', handleLeaveWithDiscard);
    }
    if (leaveCompleteBtn instanceof HTMLButtonElement) {
        leaveCompleteBtn.addEventListener('click', handleLeaveWithComplete);
    }
    document.addEventListener('click', (event) => {
        if (!hasUnsavedAnalysis()) {
            return;
        }
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }
        const anchor = target.closest('a[href]');
        if (!(anchor instanceof HTMLAnchorElement)) {
            return;
        }
        if (anchor.hasAttribute('download') || (anchor.target && anchor.target !== '_self')) {
            return;
        }
        const rawHref = anchor.getAttribute('href') || '';
        if (rawHref === '' || rawHref.startsWith('#') || rawHref.toLowerCase().startsWith('javascript:')) {
            return;
        }
        event.preventDefault();
        openLeaveModal(anchor.href, null);
    });
    document.addEventListener('submit', (event) => {
        if (!hasUnsavedAnalysis()) {
            return;
        }
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }
        if (form.getAttribute('action') === '/logout') {
            event.preventDefault();
            openLeaveModal(null, form);
        }
    });
    window.addEventListener('beforeunload', (event) => {
        if (!allowUnload && hasUnsavedAnalysis()) {
            event.preventDefault();
            event.returnValue = '';
        }
    });
    if (completeBtn instanceof HTMLButtonElement) {
        completeBtn.addEventListener('click', handleCompleteAnalysis);
    }
    if (rallyBackBtn instanceof HTMLButtonElement) {
        rallyBackBtn.addEventListener('click', () => {
            const last = rallyDraft.steps.pop();
            if (last) {
                rallyDraft.phase = last.prevPhase;
                rallyDraft.pointWinner = last.prevPointWinner;
                rallyDraft.temp = { ...last.prevTemp };
                renderRallyMachine();
            }
        });
    }
    if (rallyResetBtn instanceof HTMLButtonElement) {
        rallyResetBtn.addEventListener('click', () => {
            rallyDraft = createEmptyDraft();
            renderRallyMachine();
        });
    }
    if (rallySaveBtn instanceof HTMLButtonElement) {
        rallySaveBtn.addEventListener('click', handleSaveRally);
    }
    if (undoLastBtn instanceof HTMLButtonElement) {
        undoLastBtn.addEventListener('click', () => {
            if (state.lastEventId) {
                handleDeleteRally(state.lastEventId);
            }
        });
    }
    [filterSetEl, filterSkillEl, filterPlayerEl].forEach((selectEl) => {
        if (selectEl instanceof HTMLSelectElement) {
            selectEl.addEventListener('change', renderTimeline);
        }
    });

    courtZoneButtons.forEach((zoneBtn) => {
        zoneBtn.addEventListener('click', () => {
            if (!isSessionActive()) {
                return;
            }
            const zoneNum = Number.parseInt(zoneBtn.getAttribute('data-court-zone') || '0', 10);
            const player = state.currentCourtPositions?.[`p${zoneNum}`];
            if (!player) {
                return;
            }
            const withZone = { ...player, courtZone: zoneNum };
            if (rallyDraft.phase === 'our_reception') {
                rallyDraft.temp.receiver = withZone;
            } else if (rallyDraft.phase === 'our_set_system' || rallyDraft.phase === 'our_set_oos') {
                rallyDraft.temp.setterPlayer = withZone;
            } else if (rallyDraft.phase === 'our_attack') {
                rallyDraft.temp.attacker = withZone;
            } else if (rallyDraft.phase === 'opp_defense') {
                rallyDraft.temp.defender = withZone;
            } else {
                return;
            }
            renderRallyMachine();
        });
    });

    initYouTubePlayer();
    bindVideoControls();
    renderAll();
})();
