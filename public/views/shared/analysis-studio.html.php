<?php

/** @var array<string, mixed> $studioState */
/** @var string $studioCsrfToken */
/** @var string $routePrefix */
/** @var ?string $clubName */

$match = $studioState['match'];
$videos = $studioState['videos'] ?? [];
$firstVideo = $videos[0] ?? null;
$session = $studioState['session'] ?? null;
$players = $studioState['players'] ?? [];
$matchId = (int) ($match['id'] ?? 0);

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
?>

<main class="app-shell matches-page studio-page" aria-label="Guided Volleyball Rally Analysis Studio">
    <nav class="matches-breadcrumb" aria-label="Breadcrumb">
        <a href="<?= htmlspecialchars($routePrefix . '/analytics', ENT_QUOTES, 'UTF-8') ?>">Analytics</a>
        <span aria-hidden="true">/</span>
        <span>Studio: vs <?= htmlspecialchars((string) $match['opponentName'], ENT_QUOTES, 'UTF-8') ?></span>
    </nav>

    <section class="matches-header" aria-labelledby="studio-heading">
        <div>
            <div class="matches-header__badges">
                <span class="matches-badge matches-badge--action" data-studio-status-badge>
                    <?= htmlspecialchars(ucfirst(str_replace('_', ' ', (string) ($session['status'] ?? 'setup'))), ENT_QUOTES, 'UTF-8') ?>
                </span>
                <span class="matches-pill"><?= !empty($match['isHome']) ? 'HOME' : 'AWAY' ?></span>
                <span class="matches-mono-tag"><?= htmlspecialchars((string) $match['season'], ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <h1 id="studio-heading" class="matches-header__title">
                <?= htmlspecialchars((string) ($clubName ?? 'Club'), ENT_QUOTES, 'UTF-8') ?>
                vs <?= htmlspecialchars((string) $match['opponentName'], ENT_QUOTES, 'UTF-8') ?>
            </h1>
            <p class="matches-header__desc">
                <?= htmlspecialchars((string) $match['competition'], ENT_QUOTES, 'UTF-8') ?>
                · <?= htmlspecialchars(substr((string) $match['matchDate'], 0, 10), ENT_QUOTES, 'UTF-8') ?>
            </p>
        </div>
        <div class="matches-header__actions">
            <button type="button" class="matches-btn matches-btn--secondary matches-btn--sm" data-toggle-setup>
                <i class="fa-solid fa-users-gear" aria-hidden="true"></i>
                <span>Lineup &amp; Rotation</span>
            </button>
            <button type="button" class="matches-btn matches-btn--secondary matches-btn--sm" data-complete-analysis>
                <i class="fa-solid fa-flag-checkered" aria-hidden="true"></i>
                <span>Complete Analysis</span>
            </button>
            <a class="matches-btn matches-btn--primary matches-btn--sm" href="<?= htmlspecialchars($routePrefix . '/analytics/' . $matchId . '/report', ENT_QUOTES, 'UTF-8') ?>">
                <i class="fa-solid fa-chart-column" aria-hidden="true"></i>
                <span>View Analysis</span>
            </a>
        </div>
    </section>

    <div class="matches-feedback" role="status" aria-live="polite" data-studio-feedback hidden></div>

    <div
        class="studio-split"
        data-analysis-studio
        data-match-id="<?= htmlspecialchars((string) $matchId, ENT_QUOTES, 'UTF-8') ?>"
        data-csrf-token="<?= htmlspecialchars($studioCsrfToken, ENT_QUOTES, 'UTF-8') ?>"
        data-club-name="<?= htmlspecialchars((string) ($clubName ?? 'Our Club'), ENT_QUOTES, 'UTF-8') ?>"
        data-opponent-name="<?= htmlspecialchars((string) $match['opponentName'], ENT_QUOTES, 'UTF-8') ?>"
    >
        <!-- Left Pane: Video Player & Controls & Timeline -->
        <div class="studio-pane-left">
            <section class="matches-card" aria-labelledby="studio-video-heading">
                <header class="matches-card__header">
                    <div>
                        <h2 id="studio-video-heading" class="matches-card__title">Synchronized Match Video</h2>
                        <p class="matches-card__subtitle">Every rally action automatically captures the current video timestamp.</p>
                    </div>
                    <?php if ($videos !== []): ?>
                        <div class="matches-field">
                            <label for="studio-video-select">Camera Feed</label>
                            <select id="studio-video-select" data-studio-video-select>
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
                </header>

                <?php if ($activeVideo === null): ?>
                    <div class="matches-empty">
                        <p>No YouTube Unlisted video is linked to this match yet.</p>
                        <p class="matches-empty__sub">
                            You can still code rallies with manual timestamps or
                            <a href="<?= htmlspecialchars($routePrefix . '/matches/' . $matchId, ENT_QUOTES, 'UTF-8') ?>">link a YouTube video</a>.
                        </p>
                    </div>
                <?php else: ?>
                    <div class="video-stage">
                        <iframe
                            id="studio-yt-iframe"
                            src="<?= htmlspecialchars((string) $activeVideo['embedUrl'], ENT_QUOTES, 'UTF-8') ?>"
                            title="<?= htmlspecialchars((string) $activeVideo['title'], ENT_QUOTES, 'UTF-8') ?>"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                            referrerpolicy="strict-origin-when-cross-origin"
                            allowfullscreen
                            data-studio-iframe
                        ></iframe>
                    </div>
                <?php endif; ?>

                <div class="studio-controls" aria-label="Video playback controls">
                    <div class="studio-controls__group">
                        <button type="button" class="matches-btn matches-btn--secondary matches-btn--sm" data-yt-seek="-5">-5s</button>
                        <button type="button" class="matches-btn matches-btn--primary matches-btn--sm" data-yt-toggle>Play / Pause</button>
                        <button type="button" class="matches-btn matches-btn--secondary matches-btn--sm" data-yt-seek="5">+5s</button>
                    </div>
                    <div class="studio-controls__group" role="group" aria-label="Playback speed">
                        <?php foreach (['0.5', '0.75', '1', '1.25', '1.5'] as $rate): ?>
                            <button
                                type="button"
                                class="matches-btn matches-btn--ghost matches-btn--sm studio-speed-btn <?= $rate === '1' ? 'is-active' : '' ?>"
                                data-yt-rate="<?= htmlspecialchars($rate, ENT_QUOTES, 'UTF-8') ?>"
                            >
                                <?= htmlspecialchars($rate . 'x', ENT_QUOTES, 'UTF-8') ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <span class="studio-time-badge" data-yt-time-badge>00:00</span>
                </div>
            </section>

            <section class="matches-card" aria-labelledby="studio-timeline-heading">
                <header class="matches-card__header">
                    <div>
                        <h2 id="studio-timeline-heading" class="matches-card__title">Video Rally Timeline</h2>
                        <p class="matches-card__subtitle" data-timeline-count>Click any timestamp to jump to 2s before the action.</p>
                    </div>
                    <button type="button" class="matches-btn matches-btn--danger-outline matches-btn--sm" data-undo-last-rally disabled>
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        <span>Undo Last Rally</span>
                    </button>
                </header>

                <div class="timeline-filters">
                    <div class="matches-field">
                        <label for="timeline-filter-set">Set</label>
                        <select id="timeline-filter-set" data-timeline-filter-set>
                            <option value="">All sets</option>
                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                <option value="<?= $s ?>">Set <?= $s ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="matches-field">
                        <label for="timeline-filter-skill">Skill</label>
                        <select id="timeline-filter-skill" data-timeline-filter-skill>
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
                    <div class="matches-field">
                        <label for="timeline-filter-player">Player</label>
                        <select id="timeline-filter-player" data-timeline-filter-player>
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

        <!-- Right Pane: Scoreboard, Court Rotation, Setup & Guided Rally State Machine -->
        <div class="studio-pane-right">
            <section class="matches-card" aria-labelledby="studio-scoreboard-heading">
                <h2 id="studio-scoreboard-heading" class="matches-card__title">Live Match State &amp; Court Rotation</h2>

                <div class="studio-scoreboard" data-studio-scoreboard>
                    <div class="studio-scoreboard__team">
                        <span class="studio-scoreboard__name"><?= htmlspecialchars((string) ($clubName ?? 'Our Club'), ENT_QUOTES, 'UTF-8') ?></span>
                        <strong class="studio-scoreboard__points" data-score-club>0</strong>
                    </div>
                    <div class="studio-scoreboard__center">
                        <span class="matches-mono-tag" data-score-set-label>SET 1</span>
                        <span class="matches-pill" data-score-match-sets>Sets 0:0</span>
                        <span class="studio-server-pill" data-score-server-pill>Serve: Club</span>
                    </div>
                    <div class="studio-scoreboard__team studio-scoreboard__team--right">
                        <span class="studio-scoreboard__name"><?= htmlspecialchars((string) $match['opponentName'], ENT_QUOTES, 'UTF-8') ?></span>
                        <strong class="studio-scoreboard__points" data-score-opponent>0</strong>
                    </div>
                </div>

                <div class="court-card" aria-label="6-zone court rotation">
                    <div class="court-net">NET — ROTATION <span data-court-rotation-num>1</span></div>
                    <div class="court-grid" data-court-grid>
                        <!-- Top Net Row: P4, P3, P2 | Bottom Back Row: P5, P6, P1 -->
                        <?php foreach ([4, 3, 2, 5, 6, 1] as $zone): ?>
                            <div class="court-zone" data-court-zone="<?= $zone ?>">
                                <div class="court-zone__head">
                                    <span>Z<?= $zone ?></span>
                                    <span data-court-zone-badge="<?= $zone ?>"></span>
                                </div>
                                <strong class="court-zone__player" data-court-zone-name="<?= $zone ?>">Not set</strong>
                                <span class="court-zone__pos" data-court-zone-pos="<?= $zone ?>">—</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="court-libero-bar">
                        <span class="matches-mono-tag">LIBERO</span>
                        <strong data-court-libero>None assigned</strong>
                    </div>
                </div>
            </section>

            <!-- Phase 1: Lineup & Rotation Setup -->
            <section class="matches-card" aria-labelledby="setup-heading" data-setup-panel>
                <header class="matches-card__header">
                    <div>
                        <h2 id="setup-heading" class="matches-card__title">Phase 1 — Lineup &amp; Rotation Setup</h2>
                        <p class="matches-card__subtitle">Assign 6 distinct court starters (P1–P6), Setter, optional Libero, and first server.</p>
                    </div>
                    <button type="button" class="matches-btn matches-btn--ghost matches-btn--sm" data-autofill-lineup>
                        Auto-Fill 6+1
                    </button>
                </header>

                <form class="matches-form" data-setup-form>
                    <div class="setup-grid">
                        <div class="matches-field">
                            <label for="setup-current-set">Active Set</label>
                            <select id="setup-current-set" name="current_set" data-setup-set>
                                <?php for ($s = 1; $s <= 5; $s++): ?>
                                    <option value="<?= $s ?>">Set <?= $s ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="matches-field">
                            <label for="setup-current-rotation">Starting Rotation</label>
                            <select id="setup-current-rotation" name="current_rotation" data-setup-rotation>
                                <?php for ($r = 1; $r <= 6; $r++): ?>
                                    <option value="<?= $r ?>">Rotation <?= $r ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="matches-field">
                            <label for="setup-starting-server">Who Serves First?</label>
                            <select id="setup-starting-server" name="starting_server" data-setup-server>
                                <option value="club">Our Club Serves First</option>
                                <option value="opponent">Opponent Serves First</option>
                            </select>
                        </div>
                        <div class="matches-field">
                            <label for="setup-setter">Designated Setter *</label>
                            <select id="setup-setter" name="setter_user_id" data-setup-setter required></select>
                        </div>
                    </div>

                    <div class="setup-grid">
                        <?php for ($z = 1; $z <= 6; $z++): ?>
                            <div class="matches-field">
                                <label for="setup-p<?= $z ?>">Zone P<?= $z ?> <?= $z === 1 ? '(Server)' : '' ?> *</label>
                                <select id="setup-p<?= $z ?>" name="p<?= $z ?>" data-setup-zone="<?= $z ?>" required></select>
                            </div>
                        <?php endfor; ?>
                    </div>

                    <div class="matches-field">
                        <label for="setup-libero">Libero (optional, must not be in P1–P6)</label>
                        <select id="setup-libero" name="libero_user_id" data-setup-libero></select>
                    </div>

                    <div class="matches-form__footer">
                        <button type="submit" class="matches-btn matches-btn--primary">
                            <i class="fa-solid fa-check" aria-hidden="true"></i>
                            <span>Save Lineup &amp; Start Rally Coding</span>
                        </button>
                    </div>
                </form>
            </section>

            <!-- Phase 2: Guided Sequential Rally State Machine -->
            <section class="matches-card" aria-labelledby="rally-machine-heading" data-rally-panel hidden>
                <header class="matches-card__header">
                    <div>
                        <h2 id="rally-machine-heading" class="matches-card__title">
                            Phase 2 — Rally #<span data-next-rally-num>1</span>
                        </h2>
                        <p class="matches-card__subtitle" data-rally-context-label>Guided action state machine</p>
                    </div>
                    <button type="button" class="matches-btn matches-btn--ghost matches-btn--sm" data-rally-reset>
                        Reset Rally
                    </button>
                </header>

                <div class="studio-chain" data-rally-chain aria-label="Current rally action chain"></div>

                <div class="studio-step-panel" data-rally-step-host></div>

                <div class="studio-timestamp-row">
                    <div class="matches-field">
                        <label for="rally-step-sec">Timestamp (sec)</label>
                        <input id="rally-step-sec" type="number" min="0" max="43200" value="0" data-rally-timestamp-input>
                    </div>
                    <div class="matches-field">
                        <label for="rally-step-note">Action / Rally Note (optional)</label>
                        <input id="rally-step-note" type="text" maxlength="500" placeholder="e.g. High seam off blocker hands" data-rally-note-input>
                    </div>
                </div>

                <div class="studio-rally-footer">
                    <button type="button" class="matches-btn matches-btn--ghost matches-btn--sm" data-rally-back disabled>
                        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                        <span>Back 1 Step</span>
                    </button>
                    <button type="button" class="matches-btn matches-btn--primary" data-rally-save disabled>
                        <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                        <span>Save Rally</span>
                    </button>
                </div>
            </section>
        </div>
    </div>

    <script type="application/json" id="studio-initial-state"><?= $encodedState ?></script>
</main>
