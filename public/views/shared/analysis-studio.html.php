<?php

/** @var array<string, mixed> $studioState */
/** @var string $studioCsrfToken */
/** @var string $routePrefix */
/** @var ?string $clubName */

$match = $studioState['match'];
$videos = $studioState['videos'] ?? [];
$firstVideo = $videos[0] ?? null;
$session = $studioState['session'] ?? null;
$isActiveAnalysis = is_array($session) && (($session['status'] ?? '') === 'in_progress');
$hasCompletedAnalysis = is_array($session) && (($session['status'] ?? '') === 'completed');
$players = $studioState['players'] ?? [];
$matchId = (int) ($match['id'] ?? 0);
$resolvedClubName = (string) ($clubName ?? 'Our Club');
$opponentName = (string) ($match['opponentName'] ?? 'Opponent');

$encodedState = json_encode(
    $studioState,
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
if ($encodedState === false) {
    $encodedState = '{}';
}

$activeVideoId = $session['matchVideoId'] ?? ($firstVideo['id'] ?? null);
$activeVideo = $firstVideo;
foreach ($videos as $candidate) {
    if ((int) $candidate['id'] === (int) $activeVideoId) {
        $activeVideo = $candidate;
        break;
    }
}

$tr = isset($t) && is_callable($t) ? $t : static fn (string $k, array $p = []): string => $k;
$setupCourtZones = [
    ['zone' => 4, 'label' => 'P4 · Front Left', 'row' => 'front'],
    ['zone' => 3, 'label' => 'P3 · Front Mid', 'row' => 'front'],
    ['zone' => 2, 'label' => 'P2 · Front Right', 'row' => 'front'],
    ['zone' => 5, 'label' => 'P5 · Back Left', 'row' => 'back'],
    ['zone' => 6, 'label' => 'P6 · Back Mid', 'row' => 'back'],
    ['zone' => 1, 'label' => 'P1 · Server', 'row' => 'back'],
];
?>

<main class="app-shell studio-page--p2" id="main-content" aria-label="Guided Volleyball Rally Analysis Studio">
    <section class="studio-header" aria-labelledby="studio-heading">
        <div class="studio-header__info">
            <div class="studio-header__badges">
                <span class="studio-tag"><?= !empty($match['isHome']) ? 'HOME' : 'AWAY' ?></span>
                <span class="studio-tag"><?= htmlspecialchars((string) $match['season'], ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <h1 id="studio-heading" class="studio-header__title">
                <?= htmlspecialchars($resolvedClubName, ENT_QUOTES, 'UTF-8') ?>
                vs <?= htmlspecialchars($opponentName, ENT_QUOTES, 'UTF-8') ?>
            </h1>
        </div>
        <div class="studio-header__actions">
            <button type="button" class="studio-btn studio-btn--control" data-open-setup-modal data-toggle-setup>
                <?= htmlspecialchars($tr('studio.lineup_setup'), ENT_QUOTES, 'UTF-8') ?>
            </button>
            <button type="button" class="studio-btn studio-btn--control" data-complete-analysis<?= $isActiveAnalysis ? '' : ' disabled' ?>>
                <?= htmlspecialchars($tr('studio.complete_analysis'), ENT_QUOTES, 'UTF-8') ?>
            </button>
            <a class="studio-btn studio-btn--primary" href="<?= htmlspecialchars($routePrefix . '/analytics/' . $matchId . '/report', ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($tr('studio.view_analysis'), ENT_QUOTES, 'UTF-8') ?>
            </a>
        </div>
    </section>

    <div class="matches-feedback" role="status" aria-live="polite" data-studio-feedback hidden></div>

    <div
        class="studio-split"
        data-analysis-studio
        data-match-id="<?= htmlspecialchars((string) $matchId, ENT_QUOTES, 'UTF-8') ?>"
        data-csrf-token="<?= htmlspecialchars($studioCsrfToken, ENT_QUOTES, 'UTF-8') ?>"
        data-club-name="<?= htmlspecialchars($resolvedClubName, ENT_QUOTES, 'UTF-8') ?>"
        data-opponent-name="<?= htmlspecialchars($opponentName, ENT_QUOTES, 'UTF-8') ?>"
    >
        <!-- Left Column (7 cols desktop): Synchronized Video + Playback Bar + Rally Timeline -->
        <div class="studio-pane-left">
            <section class="studio-card studio-video-card" aria-labelledby="studio-video-heading">
                <h2 id="studio-video-heading" class="sr-only">Synchronized Match Video</h2>

                <?php if (count($videos) > 1): ?>
                    <div class="studio-video-switcher">
                        <label class="studio-section-label" for="studio-video-select">Camera Feed</label>
                        <select id="studio-video-select" class="analytics-select" data-studio-video-select>
                            <?php foreach ($videos as $video): ?>
                                <option
                                    value="<?= htmlspecialchars((string) $video['id'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-youtube-id="<?= htmlspecialchars((string) $video['youtubeVideoId'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-embed-url="<?= htmlspecialchars((string) $video['embedUrl'], ENT_QUOTES, 'UTF-8') ?>"
                                    <?= ($activeVideo !== null && (int) $video['id'] === (int) $activeVideo['id']) ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars((string) $video['cameraAngleLabel'] . ' — ' . (string) $video['title'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <?php if ($activeVideo === null): ?>
                    <div class="video-empty-stage">
                        <span class="video-empty-stage__play" aria-hidden="true">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polygon points="6 3 20 12 6 21 6 3"/>
                            </svg>
                        </span>
                        <p class="video-empty-stage__title">No YouTube video linked yet</p>
                        <p class="video-empty-stage__sub">
                            Code rallies manually or
                            <a href="<?= htmlspecialchars($routePrefix . '/matches/' . $matchId, ENT_QUOTES, 'UTF-8') ?>">attach a YouTube recording</a>.
                        </p>
                    </div>
                <?php else: ?>
                    <div class="video-stage">
                        <iframe
                            id="studio-yt-iframe"
                            src="<?= htmlspecialchars((string) $activeVideo['embedUrl'], ENT_QUOTES, 'UTF-8') ?>"
                            title="<?= htmlspecialchars((string) $activeVideo['title'], ENT_QUOTES, 'UTF-8') ?>"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share; fullscreen"
                            referrerpolicy="strict-origin-when-cross-origin"
                            allowfullscreen
                            data-studio-iframe
                        ></iframe>
                    </div>
                <?php endif; ?>

                <div class="studio-controls" aria-label="Video playback controls">
                    <div class="studio-controls__group">
                        <button type="button" class="studio-btn studio-btn--control studio-btn--sm" data-yt-seek="-5">-5s</button>
                        <button type="button" class="studio-btn studio-btn--primary studio-btn--sm" data-yt-toggle>
                            <span class="studio-play-desktop">Play / Pause</span>
                            <span class="studio-play-mobile">Play</span>
                        </button>
                        <button type="button" class="studio-btn studio-btn--control studio-btn--sm" data-yt-seek="5">+5s</button>
                        <span class="studio-time-badge studio-time-badge--desktop" data-yt-time-badge>00:00</span>
                    </div>

                    <div class="studio-controls__group studio-speed-group" role="group" aria-label="Playback speed">
                        <?php foreach (['0.5', '0.75', '1', '1.25', '1.5'] as $rate): ?>
                            <button
                                type="button"
                                class="studio-speed-btn<?= $rate === '1' ? ' is-active' : '' ?>"
                                data-yt-rate="<?= htmlspecialchars($rate, ENT_QUOTES, 'UTF-8') ?>"
                            >
                                <?= htmlspecialchars($rate . 'x', ENT_QUOTES, 'UTF-8') ?>
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <div class="studio-mobile-playback-meta">
                        <button type="button" class="studio-mobile-rate-btn" data-yt-rate-cycle aria-label="Cycle playback speed">
                            <span data-yt-rate-label>1.0x</span>
                        </button>
                        <span class="studio-mobile-dot" aria-hidden="true">·</span>
                        <span class="studio-mobile-time" data-yt-time-badge>00:00</span>
                    </div>
                </div>
            </section>

            <section class="studio-card studio-timeline-card" aria-labelledby="studio-timeline-heading">
                <header class="studio-card__header">
                    <div>
                        <h2 id="studio-timeline-heading" class="studio-card__title">Video Rally Timeline</h2>
                        <p class="studio-card__subtitle" data-timeline-count>Click timestamp to seek (-2s)</p>
                    </div>
                    <button type="button" class="studio-btn studio-btn--control studio-btn--sm" data-undo-last-rally disabled>
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                            <path d="M3 3v5h5"/>
                        </svg>
                        <span>Undo Last Rally</span>
                    </button>
                </header>

                <div class="timeline-filters">
                    <div class="studio-field">
                        <label class="sr-only" for="timeline-filter-set">Filter by set</label>
                        <select id="timeline-filter-set" class="analytics-select" data-timeline-filter-set>
                            <option value="">All sets</option>
                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                <option value="<?= $s ?>">Set <?= $s ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="studio-field">
                        <label class="sr-only" for="timeline-filter-skill">Filter by skill</label>
                        <select id="timeline-filter-skill" class="analytics-select" data-timeline-filter-skill>
                            <option value="">All skills</option>
                            <option value="serve">Serve</option>
                            <option value="reception">Reception</option>
                            <option value="set">Set</option>
                            <option value="attack">Attack</option>
                            <option value="block">Block</option>
                            <option value="dig">Dig</option>
                            <option value="freeball">Freeball</option>
                        </select>
                    </div>
                    <div class="studio-field">
                        <label class="sr-only" for="timeline-filter-player">Filter by player</label>
                        <select id="timeline-filter-player" class="analytics-select" data-timeline-filter-player>
                            <option value="">All players</option>
                            <?php foreach ($players as $player): ?>
                                <option value="<?= htmlspecialchars((string) $player['userId'], ENT_QUOTES, 'UTF-8') ?>">
                                    #<?= htmlspecialchars((string) ($player['jerseyNumber'] ?? '?'), ENT_QUOTES, 'UTF-8') ?>
                                    <?= htmlspecialchars((string) $player['fullName'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <ul class="timeline-list" data-timeline-list></ul>
            </section>
        </div>

        <!-- Right Column (5 cols desktop): Start CTA OR Match Situation Tagging on TOP, Score & 6-Zone Court BELOW -->
        <div class="studio-pane-right">
            <!-- TOP A: Start Analysis Prompt (shown before lineup session or after completing a set) -->
            <section class="studio-card studio-start-card" aria-labelledby="studio-start-heading" data-start-panel<?= $isActiveAnalysis ? ' hidden' : '' ?>>
                <span class="studio-start-card__icon" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 3a14 14 0 0 1 6 11"/>
                        <path d="M3.5 14.5A14 14 0 0 1 12 3"/>
                        <path d="M5 18a14 14 0 0 0 14 0"/>
                    </svg>
                </span>
                <div class="studio-start-card__body">
                    <h2 id="studio-start-heading" class="studio-card__title" data-start-title>
                        <?= $hasCompletedAnalysis ? 'Analysis Saved' : 'Ready to Code Rallies' ?>
                    </h2>
                    <p class="studio-card__subtitle" data-start-subtitle>
                        <?= $hasCompletedAnalysis
                            ? 'Start a new analysis session for the next set.'
                            : 'Configure starting lineup, rotation, and first server to begin.' ?>
                    </p>
                </div>
                <button type="button" class="studio-btn studio-btn--primary studio-btn--full" data-open-setup-modal data-start-btn>
                    <?= $hasCompletedAnalysis ? 'Start Next Set Analysis' : 'Start Analysis' ?>
                </button>
            </section>

            <!-- TOP B: Guided Sequential Rally Coding (always sits directly beside the video) -->
            <section class="studio-card studio-tagging-card" aria-labelledby="rally-machine-heading" data-rally-panel<?= $isActiveAnalysis ? '' : ' hidden' ?>>
                <header class="studio-card__header">
                    <div class="studio-tagging-card__title-wrap">
                        <h2 id="rally-machine-heading" class="studio-card__title">Match Situation Tagging</h2>
                        <p class="studio-card__subtitle" data-rally-context-label>Rally #<span data-next-rally-num>1</span></p>
                    </div>
                    <button type="button" class="studio-btn studio-btn--control studio-btn--xs" data-rally-reset>Reset</button>
                </header>

                <div class="studio-chain" data-rally-chain aria-label="Current rally action chain"></div>

                <div class="studio-step-panel" data-rally-step-host></div>

                <div class="studio-timestamp-row">
                    <div class="studio-field">
                        <label class="studio-section-label" for="rally-step-sec">Timestamp (sec)</label>
                        <input id="rally-step-sec" class="analytics-input" type="number" min="0" max="43200" value="0" data-rally-timestamp-input>
                    </div>
                    <div class="studio-field">
                        <label class="studio-section-label" for="rally-step-note">Action Note (optional)</label>
                        <input id="rally-step-note" class="analytics-input" type="text" maxlength="500" placeholder="e.g. High seam off block" data-rally-note-input>
                    </div>
                </div>

                <div class="studio-rally-footer">
                    <button type="button" class="studio-btn studio-btn--primary studio-btn--full" data-rally-save disabled>
                        Save Rally
                    </button>
                    <button type="button" class="studio-btn studio-btn--control studio-btn--sm" data-rally-back disabled>
                        Back 1 Step
                    </button>
                </div>
            </section>

            <!-- BOTTOM: Live Scoreboard & 6-Zone Court Rotation -->
            <section class="studio-card studio-court-card" aria-labelledby="studio-scoreboard-heading">
                <h2 id="studio-scoreboard-heading" class="sr-only">Live Scoreboard and 6-Zone Court Rotation</h2>

                <div class="studio-scoreboard" data-studio-scoreboard>
                    <div class="studio-scoreboard__team">
                        <span class="studio-scoreboard__name"><?= htmlspecialchars($resolvedClubName, ENT_QUOTES, 'UTF-8') ?></span>
                        <strong class="studio-scoreboard__points" data-score-club>0</strong>
                    </div>
                    <div class="studio-scoreboard__center">
                        <span class="studio-scoreboard__set-meta">
                            <span data-score-set-label>SET 1</span> · <span data-score-match-sets>SETS 0:0</span>
                        </span>
                        <span class="studio-server-pill" data-score-server-pill>Serve: Club</span>
                    </div>
                    <div class="studio-scoreboard__team studio-scoreboard__team--right">
                        <span class="studio-scoreboard__name"><?= htmlspecialchars($opponentName, ENT_QUOTES, 'UTF-8') ?></span>
                        <strong class="studio-scoreboard__points" data-score-opponent>0</strong>
                    </div>
                </div>

                <div class="studio-court-mobile-head">
                    <span class="studio-section-label">COURT ZONE &amp; PLAYER</span>
                    <span class="studio-court-mobile-rot">Rotation <span data-court-rotation-num-mobile>1</span></span>
                </div>

                <div class="court-card" aria-label="6-zone court rotation">
                    <div class="court-net">NET — ROTATION <span data-court-rotation-num>1</span></div>
                    <div class="court-grid" data-court-grid>
                        <!-- Top Net Row: Z4, Z3, Z2 | Bottom Back Row: Z5, Z6, Z1 -->
                        <?php foreach ([4, 3, 2, 5, 6, 1] as $zone): ?>
                            <button type="button" class="court-zone" data-court-zone="<?= $zone ?>">
                                <span class="court-zone__head">
                                    <span>Z<?= $zone ?></span>
                                    <span class="court-zone__badge" data-court-zone-badge="<?= $zone ?>"></span>
                                </span>
                                <strong class="court-zone__player" data-court-zone-name="<?= $zone ?>">Unassigned</strong>
                                <span class="court-zone__mobile-label" data-court-zone-mobile="<?= $zone ?>">Z<?= $zone ?> —</span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <div class="court-libero-bar">
                        <span class="studio-tag">LIBERO</span>
                        <strong data-court-libero>None assigned</strong>
                    </div>
                </div>
            </section>
        </div>
    </div>

    <!-- Visual Court Lineup & Rotation Setup Modal -->
    <div
        class="studio-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="setup-modal-title"
        data-setup-modal
        hidden
    >
        <div class="studio-modal__backdrop" data-close-setup-modal></div>
        <div class="studio-modal__dialog">
            <header class="studio-modal__header">
                <h2 id="setup-modal-title" class="studio-modal__title">Lineup &amp; Rotation Setup</h2>
                <div class="studio-modal__header-actions">
                    <button type="button" class="studio-btn studio-btn--control studio-btn--xs" data-autofill-lineup>
                        Auto-Fill 6+1
                    </button>
                    <button
                        type="button"
                        class="match-icon-btn"
                        data-close-setup-modal
                        aria-label="Close setup modal"
                    >
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 6 6 18"/>
                            <path d="m6 6 12 12"/>
                        </svg>
                    </button>
                </div>
            </header>

            <div class="matches-feedback matches-feedback--error" role="alert" data-setup-modal-error hidden></div>

            <form class="studio-setup-form" data-setup-form>
                <!-- Visual Match Phase Controls -->
                <div class="setup-phase-bar">
                    <div class="setup-phase-group">
                        <span class="studio-section-label">Active Set</span>
                        <input type="hidden" name="current_set" value="1" data-setup-set>
                        <div class="setup-pill-group" role="group" aria-label="Select active set">
                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                <button
                                    type="button"
                                    class="setup-pill-btn<?= $s === 1 ? ' is-active' : '' ?>"
                                    data-setup-set-pill="<?= $s ?>"
                                >
                                    S<?= $s ?>
                                </button>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <div class="setup-phase-group">
                        <span class="studio-section-label">Starting Rotation</span>
                        <input type="hidden" name="current_rotation" value="1" data-setup-rotation>
                        <div class="setup-pill-group" role="group" aria-label="Select starting rotation">
                            <?php for ($r = 1; $r <= 6; $r++): ?>
                                <button
                                    type="button"
                                    class="setup-pill-btn<?= $r === 1 ? ' is-active' : '' ?>"
                                    data-setup-rot-pill="<?= $r ?>"
                                >
                                    R<?= $r ?>
                                </button>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <div class="setup-phase-group">
                        <span class="studio-section-label">First Server</span>
                        <input type="hidden" name="starting_server" value="club" data-setup-server>
                        <div class="setup-pill-group setup-pill-group--srv" role="group" aria-label="Select first server">
                            <button type="button" class="setup-pill-btn setup-pill-btn--srv is-active" data-setup-srv-pill="club">
                                <?= htmlspecialchars($resolvedClubName, ENT_QUOTES, 'UTF-8') ?>
                            </button>
                            <button type="button" class="setup-pill-btn setup-pill-btn--srv" data-setup-srv-pill="opponent">
                                <?= htmlspecialchars($opponentName, ENT_QUOTES, 'UTF-8') ?>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Visual 6-Zone Court Board -->
                <div class="setup-court" aria-label="Starting 6-zone volleyball court lineup">
                    <div class="setup-court__net">
                        NET — FRONT ROW · ROTATION <span data-setup-court-rot>1</span>
                    </div>

                    <div class="setup-court__grid">
                        <?php foreach ($setupCourtZones as $idx => $zoneMeta): ?>
                            <?php $z = $zoneMeta['zone']; ?>
                            <?php if ($idx === 3): ?>
                                <div class="setup-court__attack-line" aria-hidden="true">
                                    <span>3m Attack Line — Back Row</span>
                                </div>
                            <?php endif; ?>
                            <div class="setup-court-zone" data-setup-court-zone="<?= $z ?>">
                                <div class="setup-court-zone__head">
                                    <span class="setup-court-zone__label"><?= htmlspecialchars($zoneMeta['label'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="setup-court-zone__badge" data-setup-court-badge="<?= $z ?>"></span>
                                </div>
                                <label class="sr-only" for="setup-p<?= $z ?>">Zone P<?= $z ?></label>
                                <select
                                    id="setup-p<?= $z ?>"
                                    class="analytics-select setup-court-zone__select"
                                    name="p<?= $z ?>"
                                    data-setup-zone="<?= $z ?>"
                                    required
                                ></select>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Setter & Libero Role Assignment -->
                <div class="setup-roles-row">
                    <div class="studio-field">
                        <label class="studio-section-label" for="setup-setter">Designated Setter *</label>
                        <select id="setup-setter" class="analytics-select" name="setter_user_id" data-setup-setter required></select>
                    </div>
                    <div class="studio-field">
                        <label class="studio-section-label" for="setup-libero">Libero (optional)</label>
                        <select id="setup-libero" class="analytics-select" name="libero_user_id" data-setup-libero></select>
                    </div>
                </div>

                <footer class="studio-modal__footer">
                    <button type="button" class="studio-btn studio-btn--control" data-close-setup-modal>Cancel</button>
                    <button type="submit" class="studio-btn studio-btn--primary" data-setup-submit-btn>
                        <?= $isActiveAnalysis ? 'Save Lineup' : 'Save &amp; Start Analysis' ?>
                    </button>
                </footer>
            </form>
        </div>
    </div>

    <!-- Unsaved Analysis Exit Confirmation Modal -->
    <div
        class="studio-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="leave-modal-title"
        data-leave-modal
        hidden
    >
        <div class="studio-modal__backdrop" data-leave-stay></div>
        <div class="studio-modal__dialog studio-modal__dialog--sm">
            <header class="studio-modal__header">
                <h2 id="leave-modal-title" class="studio-modal__title">Unsaved Analysis</h2>
                <button
                    type="button"
                    class="match-icon-btn"
                    data-leave-stay
                    aria-label="Close warning modal"
                >
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 6 6 18"/>
                        <path d="m6 6 12 12"/>
                    </svg>
                </button>
            </header>

            <p class="studio-modal__text">
                The current analysis has not been saved with <strong>Complete Analysis</strong>. Leaving without saving will discard the unsaved data from this session.
            </p>

            <div class="matches-feedback matches-feedback--error" role="alert" data-leave-modal-error hidden></div>

            <footer class="studio-modal__footer studio-modal__footer--wrap">
                <button type="button" class="studio-btn studio-btn--control" data-leave-stay>Stay</button>
                <button type="button" class="studio-btn studio-btn--danger" data-leave-discard>Leave Without Saving</button>
                <button type="button" class="studio-btn studio-btn--primary" data-leave-complete>Complete &amp; Leave</button>
            </footer>
        </div>
    </div>

    <script type="application/json" id="studio-initial-state"><?= $encodedState ?></script>
</main>
