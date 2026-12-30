(function () {
    const iframeEl = document.getElementById('report-yt-iframe');
    const timelineList = document.querySelector('[data-report-timeline-list]');
    const filterRoot = document.querySelector('[data-report-timeline-root]');

    let ytPlayer = null;
    let ytReady = false;

    if (iframeEl instanceof HTMLIFrameElement) {
        window.onYouTubeIframeAPIReady = function () {
            if (typeof window.YT === 'undefined' || typeof window.YT.Player !== 'function') {
                return;
            }
            ytPlayer = new window.YT.Player('report-yt-iframe', {
                events: {
                    onReady: function () {
                        ytReady = true;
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
    }

    function seekToTimestamp(sec) {
        const target = Math.max(0, Number(sec || 0) - 2);
        if (ytPlayer && ytReady && typeof ytPlayer.seekTo === 'function') {
            ytPlayer.seekTo(target, true);
            if (typeof ytPlayer.playVideo === 'function') {
                ytPlayer.playVideo();
            }
        }
    }

    if (timelineList instanceof HTMLElement) {
        timelineList.addEventListener('click', (event) => {
            const target = event.target;
            if (!(target instanceof HTMLElement)) {
                return;
            }
            const btn = target.closest('[data-seek-sec]');
            if (btn instanceof HTMLElement) {
                seekToTimestamp(btn.getAttribute('data-seek-sec'));
            }
        });
    }

    if (!(filterRoot instanceof HTMLElement) || !(timelineList instanceof HTMLElement)) {
        return;
    }

    const matchId = filterRoot.getAttribute('data-match-id') || '';
    const clubName = filterRoot.getAttribute('data-club-name') || 'Club';
    const opponentName = filterRoot.getAttribute('data-opponent-name') || 'Opponent';
    const setSelect = filterRoot.querySelector('[data-report-filter-set]');
    const skillSelect = filterRoot.querySelector('[data-report-filter-skill]');
    const playerSelect = filterRoot.querySelector('[data-report-filter-player]');

    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined && text !== null) node.textContent = String(text);
        return node;
    }

    async function refreshTimeline() {
        const params = new URLSearchParams();
        if (setSelect instanceof HTMLSelectElement && setSelect.value) {
            params.set('set', setSelect.value);
        }
        if (skillSelect instanceof HTMLSelectElement && skillSelect.value) {
            params.set('skill', skillSelect.value);
        }
        if (playerSelect instanceof HTMLSelectElement && playerSelect.value) {
            params.set('player_id', playerSelect.value);
        }

        const qs = params.toString();
        const url = qs ? `/api/analytics/${matchId}/events?${qs}` : `/api/analytics/${matchId}/events`;

        try {
            const response = await fetch(url, {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const data = await response.json().catch(() => null);
            if (!response.ok || !Array.isArray(data?.events)) {
                return;
            }

            timelineList.textContent = '';
            if (data.events.length === 0) {
                const emptyText = window.PanDataI18n
                    ? window.PanDataI18n.t('report.no_events', null, 'No events match the selected filters.')
                    : 'No events match the selected filters.';
                timelineList.appendChild(el('li', 'matches-empty', emptyText));
                return;
            }

            data.events.forEach((ev) => {
                const li = el('li', 'timeline-item');
                const left = el('div', 'timeline-item__left');

                const seekBtn = el('button', 'timeline-seek-btn', ev.formattedTimestamp || '00:00');
                seekBtn.type = 'button';
                seekBtn.setAttribute('data-seek-sec', String(ev.videoTimestampSec || 0));
                left.appendChild(seekBtn);

                const body = el('div', 'timeline-item__body');
                body.appendChild(
                    el('strong', 'timeline-item__title', `S${ev.setNumber} R${ev.rallyNumber} · ${String(ev.skill).toUpperCase()} (${ev.evaluation})`)
                );
                const who = ev.teamSide === 'opponent'
                    ? opponentName
                    : (ev.playerName ? `#${ev.playerJerseyNumber ?? '?'} ${ev.playerName}` : clubName);
                body.appendChild(
                    el('span', 'timeline-item__meta', `${who}${ev.description ? ` · ${ev.description}` : ''}`)
                );
                left.appendChild(body);
                li.appendChild(left);
                timelineList.appendChild(li);
            });
        } catch {
            // Keep existing list on network error
        }
    }

    [setSelect, skillSelect, playerSelect].forEach((sel) => {
        if (sel instanceof HTMLSelectElement) {
            sel.addEventListener('change', refreshTimeline);
        }
    });
})();
