(function () {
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
    const statusBadgeEl = document.querySelector('[data-studio-status-badge]');
    const toggleSetupBtn = document.querySelector('[data-toggle-setup]');
    const completeBtn = document.querySelector('[data-complete-analysis]');
    const setupPanel = document.querySelector('[data-setup-panel]');
    const setupForm = document.querySelector('[data-setup-form]');
    const autofillBtn = document.querySelector('[data-autofill-lineup]');
    const rallyPanel = document.querySelector('[data-rally-panel]');

    const scoreClubEl = document.querySelector('[data-score-club]');
    const scoreOppEl = document.querySelector('[data-score-opponent]');
    const scoreSetLabelEl = document.querySelector('[data-score-set-label]');
    const scoreMatchSetsEl = document.querySelector('[data-score-match-sets]');
    const scoreServerPillEl = document.querySelector('[data-score-server-pill]');
    const courtRotationNumEl = document.querySelector('[data-court-rotation-num]');
    const courtLiberoEl = document.querySelector('[data-court-libero]');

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
    const timeBadgeEl = document.querySelector('[data-yt-time-badge]');
    const seekButtons = document.querySelectorAll('[data-yt-seek]');
    const togglePlayBtn = document.querySelector('[data-yt-toggle]');
    const rateButtons = document.querySelectorAll('[data-yt-rate]');

    let ytPlayer = null;
    let ytReady = false;
    let timestampManuallyEdited = false;
    let forceSetupVisible = !state.session;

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
        if (!message) {
            feedbackEl.hidden = true;
            feedbackEl.textContent = '';
            feedbackEl.classList.remove('matches-feedback--error');
            return;
        }
        feedbackEl.hidden = false;
        feedbackEl.textContent = message;
        feedbackEl.classList.toggle('matches-feedback--error', isError);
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

    function syncTimestampFromPlayer(force = false) {
        if (!force && timestampManuallyEdited) {
            return;
        }
        const sec = getCurrentVideoTimeSec();
        if (timeBadgeEl instanceof HTMLElement) {
            timeBadgeEl.textContent = formatSeconds(sec);
        }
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
        if (timeBadgeEl instanceof HTMLElement) {
            timeBadgeEl.textContent = formatSeconds(target);
        }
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
                if (timeBadgeEl instanceof HTMLElement) {
                    timeBadgeEl.textContent = formatSeconds(sec);
                }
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
                if (ytPlayer && ytReady && typeof ytPlayer.setPlaybackRate === 'function') {
                    ytPlayer.setPlaybackRate(rate);
                }
                rateButtons.forEach((other) => other.classList.toggle('is-active', other === btn));
            });
        });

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

        if (setEl instanceof HTMLSelectElement && session) {
            setEl.value = String(session.currentSet || 1);
        }
        if (rotEl instanceof HTMLSelectElement && session) {
            rotEl.value = String(session.currentRotation || 1);
        }
        if (srvEl instanceof HTMLSelectElement && session) {
            srvEl.value = session.startingServer || 'club';
        }

        for (let z = 1; z <= 6; z += 1) {
            const zoneSelect = setupForm.querySelector(`[data-setup-zone="${z}"]`);
            if (!(zoneSelect instanceof HTMLSelectElement)) {
                continue;
            }
            const currentVal = lineup[`p${z}`] ? String(lineup[`p${z}`]) : zoneSelect.value;
            zoneSelect.textContent = '';
            zoneSelect.appendChild(el('option', '', `Select player for P${z}...`)).value = '';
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
            setterEl.appendChild(el('option', '', 'Select setter...')).value = '';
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
            liberoEl.appendChild(el('option', '', 'No Libero')).value = '';
            activePlayers.forEach((p) => {
                const opt = el('option', '', `#${p.jerseyNumber ?? '?'} ${p.fullName} (${p.positionShort})`);
                opt.value = String(p.userId);
                liberoEl.appendChild(opt);
            });
            if (currentLibero) {
                liberoEl.value = currentLibero;
            }
        }
    }

    function autoFillSetupLineup() {
        if (!(setupForm instanceof HTMLFormElement)) {
            return;
        }
        const activePlayers = getActivePlayers();
        if (activePlayers.length < 6) {
            showFeedback('At least 6 active club players are required to auto-fill a starting lineup.', true);
            return;
        }

        const libero = activePlayers.find((p) => p.position === 'libero') || null;
        const courtPool = activePlayers.filter((p) => !libero || p.userId !== libero.userId);
        if (courtPool.length < 6) {
            showFeedback('Need 6 non-libero active players for P1–P6.', true);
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

        showFeedback('Auto-filled 6 court starters and libero. Click "Save Lineup & Start Rally Coding".');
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
            scoreSetLabelEl.textContent = `SET ${currentSet}`;
        }
        if (scoreMatchSetsEl instanceof HTMLElement) {
            scoreMatchSetsEl.textContent = `Sets ${state.match?.scoreLabel || '0:0'}`;
        }
        if (scoreServerPillEl instanceof HTMLElement) {
            scoreServerPillEl.textContent = currentServer === 'club'
                ? `Serve: ${clubName}`
                : `Serve: ${opponentName}`;
        }
        if (statusBadgeEl instanceof HTMLElement) {
            const st = session?.status || 'setup';
            statusBadgeEl.textContent = st.replace('_', ' ').replace(/\b\w/g, (c) => c.toUpperCase());
        }
        if (courtRotationNumEl instanceof HTMLElement) {
            courtRotationNumEl.textContent = String(currentRotation);
        }

        const positions = state.currentCourtPositions || {};
        const setterId = positions.setter?.userId || null;

        for (let z = 1; z <= 6; z += 1) {
            const player = positions[`p${z}`] || null;
            const zoneCard = document.querySelector(`[data-court-zone="${z}"]`);
            const nameEl = document.querySelector(`[data-court-zone-name="${z}"]`);
            const posEl = document.querySelector(`[data-court-zone-pos="${z}"]`);
            const badgeEl = document.querySelector(`[data-court-zone-badge="${z}"]`);

            if (zoneCard instanceof HTMLElement) {
                zoneCard.classList.toggle('court-zone--server', z === 1 && currentServer === 'club');
                zoneCard.classList.toggle('court-zone--setter', Boolean(player && setterId && player.userId === setterId));
            }
            if (nameEl instanceof HTMLElement) {
                nameEl.textContent = player ? `#${player.jerseyNumber ?? '?'} ${player.lastName}` : 'Unassigned';
            }
            if (posEl instanceof HTMLElement) {
                posEl.textContent = player ? player.positionLabel : '—';
            }
            if (badgeEl instanceof HTMLElement) {
                const tags = [];
                if (z === 1 && currentServer === 'club') {
                    tags.push('SRV');
                }
                if (player && setterId && player.userId === setterId) {
                    tags.push('SET');
                }
                badgeEl.textContent = tags.join('·');
            }
        }

        if (courtLiberoEl instanceof HTMLElement) {
            const lib = positions.libero;
            courtLiberoEl.textContent = lib ? `#${lib.jerseyNumber ?? '?'} ${lib.fullName}` : 'None assigned';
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
            const sub = `${p.positionShort}${p.courtZone ? ` · Z${p.courtZone}` : ''}${isHi ? ' · Recommended' : ''}`;
            const btn = renderActionButton(label, sub, isSel ? 'is-selected' : '', () => onSelect(p));
            grid.appendChild(btn);
        });

        return grid;
    }

    function renderRallyMachine() {
        if (!(setupPanel instanceof HTMLElement) || !(rallyPanel instanceof HTMLElement)) {
            return;
        }

        const hasSession = Boolean(state.session);
        setupPanel.hidden = !forceSetupVisible && hasSession;
        rallyPanel.hidden = !hasSession;

        if (!hasSession) {
            return;
        }

        if (nextRallyNumEl instanceof HTMLElement) {
            nextRallyNumEl.textContent = String(state.nextRallyNumber || 1);
        }
        if (rallyContextEl instanceof HTMLElement) {
            const srv = state.session.currentServer === 'club' ? `${clubName} serving (P1)` : `${opponentName} serving`;
            rallyContextEl.textContent = `Set ${state.session.currentSet} · Rotation ${state.session.currentRotation} · ${srv}`;
        }

        if (rallyChainEl instanceof HTMLElement) {
            rallyChainEl.textContent = '';
            if (rallyDraft.steps.length === 0) {
                rallyChainEl.appendChild(el('span', 'studio-chain__item', 'New rally — choose first action below'));
            } else {
                rallyDraft.steps.forEach((step, idx) => {
                    const who = step.team_side === 'opponent'
                        ? 'OPP'
                        : (step.player_label || 'CLUB');
                    const detail = step.action_detail ? ` (${step.action_detail})` : '';
                    rallyChainEl.appendChild(
                        el('span', 'studio-chain__item', `${idx + 1}. ${who}: ${step.skill.toUpperCase()}${detail} [${step.evaluation}] @ ${formatSeconds(step.video_timestamp_sec)}`)
                    );
                });
            }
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
            rallyStepHostEl.appendChild(el('p', 'studio-step-prompt', `Rally Complete — Point awarded to ${winnerName}`));
            rallyStepHostEl.appendChild(el('p', 'studio-step-hint', 'Review the action chain above and click "Save Rally" to commit to PostgreSQL and update rotation/score.'));
            return;
        }

        if (rallyDraft.phase === 'opp_serve') {
            rallyStepHostEl.appendChild(el('p', 'studio-step-prompt', `Step 1: ${opponentName} Serve`));
            rallyStepHostEl.appendChild(el('p', 'studio-step-hint', 'Record the outcome of the opponent serve.'));
            const grid = el('div', 'studio-option-grid');
            grid.appendChild(renderActionButton('Serve In Play', 'Proceed to Our Reception', '', () => {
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
            grid.appendChild(renderActionButton('Opponent Ace', `Point ${opponentName}`, 'studio-action-btn--loss', () => {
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
            grid.appendChild(renderActionButton('Opponent Serve Error', `Point ${clubName}`, 'studio-action-btn--win', () => {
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
                el('p', 'studio-step-prompt', `Step 1: Our Serve (${rallyDraft.temp.servePlayerLabel || 'P1'})`)
            );
            rallyStepHostEl.appendChild(el('p', 'studio-step-hint', 'Choose serve type, target zone (1–9), and outcome.'));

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
            zoneRow.appendChild(el('span', 'studio-step-hint', 'Target Zone:'));
            for (let z = 1; z <= 9; z += 1) {
                const zBtn = el('button', `matches-btn matches-btn--ghost matches-btn--sm studio-speed-btn ${rallyDraft.temp.serveZoneTo === z ? 'is-active' : ''}`, `Z${z}`);
                zBtn.type = 'button';
                zBtn.addEventListener('click', () => {
                    rallyDraft.temp.serveZoneTo = z;
                    renderRallyMachine();
                });
                zoneRow.appendChild(zBtn);
            }
            rallyStepHostEl.appendChild(zoneRow);

            const outGrid = el('div', 'studio-option-grid');
            outGrid.appendChild(renderActionButton('In Play', 'Opponent Attacks -> Our Defense', '', () => {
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
            outGrid.appendChild(renderActionButton('Ace!', `Point ${clubName}`, 'studio-action-btn--win', () => {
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
            outGrid.appendChild(renderActionButton('Serve Error', `Point ${opponentName}`, 'studio-action-btn--loss', () => {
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

            rallyStepHostEl.appendChild(el('p', 'studio-step-prompt', 'Step 2: Our Reception — Select Passer & Quality'));
            rallyStepHostEl.appendChild(
                renderPlayerPickerGrid(allCourtWithLibero, backRowIds, rallyDraft.temp.receiver?.userId || null, (p) => {
                    rallyDraft.temp.receiver = p;
                    renderRallyMachine();
                })
            );

            const evalGrid = el('div', 'studio-option-grid');
            [
                { eval: 'perfect', label: '# Perfect Pass', sub: 'In-system -> Setter', next: 'our_set_system', cls: 'studio-action-btn--win' },
                { eval: 'positive', label: '+ Positive Pass', sub: 'In-system -> Setter', next: 'our_set_system', cls: '' },
                { eval: 'neutral', label: '! Overpass / OK', sub: 'Playable -> Setter', next: 'our_set_system', cls: '' },
                { eval: 'negative', label: '- Negative Pass', sub: 'Out-of-system / Freeball', next: 'our_set_oos', cls: '' },
                { eval: 'error', label: '= Reception Error', sub: `Point ${opponentName}`, next: 'rally_complete', cls: 'studio-action-btn--loss' },
            ].forEach((opt) => {
                evalGrid.appendChild(renderActionButton(opt.label, opt.sub, opt.cls, () => {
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
            return;
        }

        if (rallyDraft.phase === 'our_set_system' || rallyDraft.phase === 'our_set_oos') {
            const isSystem = rallyDraft.phase === 'our_set_system';
            if (!rallyDraft.temp.setterPlayer) {
                rallyDraft.temp.setterPlayer = isSystem ? (setter || onCourt[0]) : (onCourt[0] || setter);
            }

            rallyStepHostEl.appendChild(
                el('p', 'studio-step-prompt', isSystem ? 'Step 3: Setter Distribution' : 'Step 3: Out-of-System Set or Freeball')
            );
            rallyStepHostEl.appendChild(
                el('p', 'studio-step-hint', isSystem ? 'Setter auto-selected; choose target zone or Setter Dump.' : 'Pick who sets out-of-system and target, or send a Freeball.')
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
            return;
        }

        if (rallyDraft.phase === 'setter_dump_outcome') {
            const ds = rallyDraft.temp.dumpSetter || setter || onCourt[0];
            rallyStepHostEl.appendChild(el('p', 'studio-step-prompt', `Setter Dump Outcome (#${ds?.jerseyNumber ?? '?'} ${ds?.lastName || ''})`));
            const grid = el('div', 'studio-option-grid');
            [
                { eval: 'kill', label: 'Dump Kill!', sub: `Point ${clubName}`, winner: 'club', next: 'rally_complete', cls: 'studio-action-btn--win' },
                { eval: 'blocked', label: 'Dump Blocked', sub: `Point ${opponentName}`, winner: 'opponent', next: 'rally_complete', cls: 'studio-action-btn--loss' },
                { eval: 'error', label: 'Dump Error', sub: `Point ${opponentName}`, winner: 'opponent', next: 'rally_complete', cls: 'studio-action-btn--loss' },
                { eval: 'neutral', label: 'Defended / In Play', sub: 'Opponent Attacks -> Defense', winner: null, next: 'opp_defense', cls: '' },
            ].forEach((opt) => {
                grid.appendChild(renderActionButton(opt.label, opt.sub, opt.cls, () => {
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

            rallyStepHostEl.appendChild(el('p', 'studio-step-prompt', 'Step 4: Our Attack — Attacker, Shot Direction & Outcome'));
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

            const outGrid = el('div', 'studio-option-grid');
            [
                { eval: 'kill', label: 'Kill!', sub: `Point ${clubName}`, winner: 'club', next: 'rally_complete', cls: 'studio-action-btn--win' },
                { eval: 'blocked', label: 'Blocked', sub: `Point ${opponentName}`, winner: 'opponent', next: 'rally_complete', cls: 'studio-action-btn--loss' },
                { eval: 'error', label: 'Attack Error', sub: `Point ${opponentName}`, winner: 'opponent', next: 'rally_complete', cls: 'studio-action-btn--loss' },
                { eval: 'neutral', label: 'Defended / Continues', sub: 'Opponent Attacks -> Our Defense', winner: null, next: 'opp_defense', cls: '' },
            ].forEach((opt) => {
                outGrid.appendChild(renderActionButton(opt.label, opt.sub, opt.cls, () => {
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
            return;
        }

        if (rallyDraft.phase === 'opp_defense') {
            if (!rallyDraft.temp.defender) {
                rallyDraft.temp.defender = libero || onCourt.find((p) => p.courtZone === 3) || onCourt[0] || null;
            }
            const frontRowIds = onCourt.filter((p) => [2, 3, 4].includes(p.courtZone)).map((p) => p.userId);

            rallyStepHostEl.appendChild(el('p', 'studio-step-prompt', 'Opponent Attack / Our Defense'));
            rallyStepHostEl.appendChild(el('p', 'studio-step-hint', 'Select blocker/defender (if Club touches ball) and choose the defense outcome.'));

            rallyStepHostEl.appendChild(
                renderPlayerPickerGrid(allCourtWithLibero, frontRowIds, rallyDraft.temp.defender?.userId || null, (p) => {
                    rallyDraft.temp.defender = p;
                    renderRallyMachine();
                })
            );

            const grid = el('div', 'studio-option-grid');
            grid.appendChild(renderActionButton('Stuff Block!', `Point ${clubName}`, 'studio-action-btn--win', () => {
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
            grid.appendChild(renderActionButton('Block Touch / Dig', 'Transition -> Our Set -> Attack', '', () => {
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
            grid.appendChild(renderActionButton('Opponent Kill', `Point ${opponentName}`, 'studio-action-btn--loss', () => {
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
            grid.appendChild(renderActionButton('Opponent Error', `Point ${clubName}`, 'studio-action-btn--win', () => {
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
            rallyStepHostEl.appendChild(grid);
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
            timelineCountEl.textContent = `Showing ${filtered.length} of ${allEvents.length} event(s). Click timestamp to seek (-2s).`;
        }

        if (reversed.length === 0) {
            timelineListEl.appendChild(el('li', 'matches-empty', 'No rally events match the current filter.'));
            return;
        }

        reversed.forEach((ev) => {
            const li = el('li', 'timeline-item');
            const left = el('div', 'timeline-item__left');

            const seekBtn = el('button', 'timeline-seek-btn', ev.formattedTimestamp || formatSeconds(ev.videoTimestampSec));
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
            const ptBadge = ev.pointAwardedTo
                ? ` -> PT ${ev.pointAwardedTo === 'club' ? clubName : opponentName}`
                : '';
            body.appendChild(
                el('strong', 'timeline-item__title', `S${ev.setNumber} R${ev.rallyNumber} · ${ev.skill.toUpperCase()} (${ev.evaluation})${detail}`)
            );
            body.appendChild(
                el('span', 'timeline-item__meta', `${who}${ev.rotation ? ` · Rot ${ev.rotation}` : ''}${ptBadge}${ev.description ? ` · ${ev.description}` : ''}`)
            );
            left.appendChild(body);
            li.appendChild(left);

            const delBtn = el('button', 'matches-btn matches-btn--ghost matches-btn--sm', 'Delete');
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
        const videoId = videoSelectEl instanceof HTMLSelectElement ? videoSelectEl.value : null;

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
            showFeedback('Saving lineup and starting rotation...');
            const res = await apiRequest(`/api/analytics/${matchId}/setup`, 'POST', payload);
            state = res.state;
            forceSetupVisible = false;
            rallyDraft = createEmptyDraft();
            renderAll();
            showFeedback(res.message || 'Lineup saved.');
        } catch (error) {
            showFeedback(error instanceof Error ? error.message : 'Unable to save setup.', true);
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
            : (state.session?.matchVideoId ?? null);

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
            showFeedback('Saving rally telemetry to PostgreSQL...');
            const res = await apiRequest(`/api/analytics/${matchId}/rallies`, 'POST', payload);
            state = res.state;
            rallyDraft = createEmptyDraft();
            renderAll();
            const rotNote = res.sideOutRotated ? ' Side-out rotation advanced!' : '';
            showFeedback(`Rally #${res.rallyNumber} saved.${rotNote}`);
        } catch (error) {
            showFeedback(error instanceof Error ? error.message : 'Failed to save rally.', true);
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
            showFeedback('Undoing rally and recalculating stats...');
            const res = await apiRequest(`/api/analytics/${matchId}/events/${eventId}`, 'DELETE');
            state = res.state;
            rallyDraft = createEmptyDraft();
            renderAll();
            showFeedback(res.message || 'Rally removed.');
        } catch (error) {
            showFeedback(error instanceof Error ? error.message : 'Failed to undo rally.', true);
        }
    }

    async function handleCompleteAnalysis() {
        try {
            showFeedback('Finalizing match analysis...');
            const res = await apiRequest(`/api/analytics/${matchId}/complete`, 'POST', {});
            state = res.state;
            renderAll();
            showFeedback(res.message || 'Analysis completed.');
        } catch (error) {
            showFeedback(error instanceof Error ? error.message : 'Unable to complete analysis.', true);
        }
    }

    if (setupForm instanceof HTMLFormElement) {
        setupForm.addEventListener('submit', handleSetupSubmit);
    }
    if (autofillBtn instanceof HTMLButtonElement) {
        autofillBtn.addEventListener('click', autoFillSetupLineup);
    }
    if (toggleSetupBtn instanceof HTMLButtonElement) {
        toggleSetupBtn.addEventListener('click', () => {
            forceSetupVisible = !forceSetupVisible;
            if (setupPanel instanceof HTMLElement) {
                setupPanel.hidden = !forceSetupVisible && Boolean(state.session);
            }
        });
    }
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

    initYouTubePlayer();
    bindVideoControls();
    renderAll();
})();
