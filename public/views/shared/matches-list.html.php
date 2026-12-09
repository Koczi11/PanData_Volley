<?php
use App\Model\MatchSummary;

/** @var list<MatchSummary> $matchSummaries */
/** @var list<string> $seasons */
/** @var string $filterQuery */
/** @var string $filterSeason */
/** @var string $filterStatus */
/** @var string $routePrefix */
/** @var bool $canManageMatches */
/** @var bool $canManageVideos */
/** @var bool $canCreateAnalysis */
/** @var string $createMatchCsrfToken */
/** @var string $deleteMatchCsrfToken */
/** @var list<string> $cameraAngles */
/** @var list<string> $matchStatuses */
/** @var array<string, string> $formErrors */
/** @var array<string, string> $formValues */
/** @var bool $openCreateForm */
/** @var ?string $flashSuccess */
/** @var ?string $flashError */
/** @var string $consoleLabel */
/** @var string $sectionTitle */
/** @var string $sectionDescription */
/** @var ?string $clubName */

$statusLabelMap = [
    'scheduled' => 'Scheduled',
    'live' => 'Live',
    'finished' => 'Finished',
    'cancelled' => 'Cancelled',
];

$angleLabels = [
    'main' => 'Main Court',
    'behind_court' => 'Behind Court',
    'sideline' => 'Sideline',
    'tactical' => 'Tactical',
    'broadcast' => 'Broadcast',
    'other' => 'Other',
];
?>

<main class="app-shell matches-page" aria-label="<?= htmlspecialchars($sectionTitle, ENT_QUOTES, 'UTF-8') ?>">
    <section class="matches-header" aria-labelledby="matches-heading">
        <div>
            <span class="workspace-banner__badge">
                <?= htmlspecialchars($consoleLabel, ENT_QUOTES, 'UTF-8') ?>
            </span>
            <h1 id="matches-heading" class="matches-header__title">
                <?= htmlspecialchars($sectionTitle, ENT_QUOTES, 'UTF-8') ?>
            </h1>
            <p class="matches-header__desc">
                <?= htmlspecialchars($sectionDescription, ENT_QUOTES, 'UTF-8') ?>
            </p>
        </div>
        <div class="matches-header__stats">
            <div class="matches-mini-stat">
                <span class="matches-mini-stat__label">Club</span>
                <strong class="matches-mini-stat__value matches-mini-stat__value--sm">
                    <?= htmlspecialchars((string) ($clubName ?? 'Club'), ENT_QUOTES, 'UTF-8') ?>
                </strong>
            </div>
            <div class="matches-mini-stat">
                <span class="matches-mini-stat__label">Matches</span>
                <strong class="matches-mini-stat__value" data-matches-count>
                    <?= htmlspecialchars((string) count($matchSummaries), ENT_QUOTES, 'UTF-8') ?>
                </strong>
            </div>
        </div>
    </section>

    <?php if (!empty($flashSuccess)): ?>
        <div class="matches-alert matches-alert--success" role="status">
            <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
            <span><?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="matches-alert matches-alert--error" role="alert">
            <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
            <span><?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    <?php endif; ?>

    <?php if ($canManageMatches): ?>
        <section
            class="matches-card"
            id="add-match"
            aria-labelledby="create-match-heading"
            data-create-match-panel
            <?= $openCreateForm ? '' : 'hidden' ?>
        >
            <header class="matches-card__header">
                <div>
                    <h2 id="create-match-heading" class="matches-card__title">Add New Club Match</h2>
                    <p class="matches-card__subtitle">Create a fixture and optionally attach an initial YouTube Unlisted recording.</p>
                </div>
                <button
                    type="button"
                    class="matches-btn matches-btn--ghost matches-btn--sm"
                    data-toggle-create-match
                    aria-expanded="<?= $openCreateForm ? 'true' : 'false' ?>"
                    aria-controls="add-match"
                >
                    Close
                </button>
            </header>

            <form
                class="matches-form"
                method="POST"
                action="<?= htmlspecialchars($routePrefix . '/matches', ENT_QUOTES, 'UTF-8') ?>"
            >
                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($createMatchCsrfToken, ENT_QUOTES, 'UTF-8') ?>">

                <div class="match-create-grid">
                    <div class="matches-field">
                        <label for="create-opponent-name">Opponent Name *</label>
                        <input
                            id="create-opponent-name"
                            type="text"
                            name="opponent_name"
                            required
                            maxlength="150"
                            placeholder="e.g. Asseco Resovia Rzeszów"
                            value="<?= htmlspecialchars((string) ($formValues['opponent_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <?php if (!empty($formErrors['opponent_name'])): ?>
                            <span class="matches-field__error"><?= htmlspecialchars($formErrors['opponent_name'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="matches-field">
                        <label for="create-competition">Competition *</label>
                        <input
                            id="create-competition"
                            type="text"
                            name="competition"
                            required
                            maxlength="120"
                            placeholder="e.g. PlusLiga"
                            value="<?= htmlspecialchars((string) ($formValues['competition'] ?? 'PlusLiga'), ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <?php if (!empty($formErrors['competition'])): ?>
                            <span class="matches-field__error"><?= htmlspecialchars($formErrors['competition'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="matches-field">
                        <label for="create-season">Season *</label>
                        <input
                            id="create-season"
                            type="text"
                            name="season"
                            required
                            maxlength="20"
                            placeholder="2025/2026"
                            value="<?= htmlspecialchars((string) ($formValues['season'] ?? '2025/2026'), ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <?php if (!empty($formErrors['season'])): ?>
                            <span class="matches-field__error"><?= htmlspecialchars($formErrors['season'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="matches-field">
                        <label for="create-match-date">Match Date &amp; Time *</label>
                        <input
                            id="create-match-date"
                            type="datetime-local"
                            name="match_date"
                            required
                            value="<?= htmlspecialchars((string) ($formValues['match_date'] ?? date('Y-m-d\TH:i')), ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <?php if (!empty($formErrors['match_date'])): ?>
                            <span class="matches-field__error"><?= htmlspecialchars($formErrors['match_date'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="matches-field">
                        <label for="create-location">Venue / Location</label>
                        <input
                            id="create-location"
                            type="text"
                            name="location"
                            maxlength="150"
                            placeholder="e.g. TAURON Arena Kraków"
                            value="<?= htmlspecialchars((string) ($formValues['location'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <?php if (!empty($formErrors['location'])): ?>
                            <span class="matches-field__error"><?= htmlspecialchars($formErrors['location'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="matches-field">
                        <label for="create-is-home">Venue Side</label>
                        <?php $selectedHome = (string) ($formValues['is_home'] ?? 'home'); ?>
                        <select id="create-is-home" name="is_home">
                            <option value="home" <?= $selectedHome === 'home' ? 'selected' : '' ?>>Home</option>
                            <option value="away" <?= $selectedHome === 'away' ? 'selected' : '' ?>>Away</option>
                        </select>
                        <?php if (!empty($formErrors['is_home'])): ?>
                            <span class="matches-field__error"><?= htmlspecialchars($formErrors['is_home'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="matches-field">
                        <label for="create-status">Match Status</label>
                        <?php $selectedStatus = (string) ($formValues['status'] ?? 'scheduled'); ?>
                        <select id="create-status" name="status">
                            <?php foreach ($matchStatuses as $st): ?>
                                <option value="<?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>" <?= $selectedStatus === $st ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($statusLabelMap[$st] ?? ucfirst($st), ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (!empty($formErrors['status'])): ?>
                            <span class="matches-field__error"><?= htmlspecialchars($formErrors['status'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="matches-field">
                        <label for="create-notes">Notes (optional)</label>
                        <textarea
                            id="create-notes"
                            name="notes"
                            rows="2"
                            maxlength="2000"
                            placeholder="Scouting notes or match context..."
                        ><?= htmlspecialchars((string) ($formValues['notes'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                        <?php if (!empty($formErrors['notes'])): ?>
                            <span class="matches-field__error"><?= htmlspecialchars($formErrors['notes'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="match-create-divider">
                    <h3 class="video-list-block__heading">Initial YouTube Unlisted Video (optional)</h3>
                    <div class="match-create-grid">
                        <div class="matches-field">
                            <label for="create-youtube-url">YouTube Unlisted URL</label>
                            <input
                                id="create-youtube-url"
                                type="url"
                                name="youtube_url"
                                maxlength="255"
                                placeholder="https://www.youtube.com/watch?v=..."
                                value="<?= htmlspecialchars((string) ($formValues['youtube_url'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            >
                            <?php if (!empty($formErrors['youtube_url'])): ?>
                                <span class="matches-field__error"><?= htmlspecialchars($formErrors['youtube_url'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="matches-field">
                            <label for="create-video-title">Video Title (optional)</label>
                            <input
                                id="create-video-title"
                                type="text"
                                name="video_title"
                                maxlength="200"
                                placeholder="e.g. Full Match Broadcast"
                                value="<?= htmlspecialchars((string) ($formValues['video_title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            >
                            <?php if (!empty($formErrors['video_title'])): ?>
                                <span class="matches-field__error"><?= htmlspecialchars($formErrors['video_title'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="matches-field">
                            <label for="create-camera-angle">Camera Angle</label>
                            <?php $selectedAngle = (string) ($formValues['camera_angle'] ?? 'main'); ?>
                            <select id="create-camera-angle" name="camera_angle">
                                <?php foreach ($cameraAngles as $angle): ?>
                                    <option value="<?= htmlspecialchars($angle, ENT_QUOTES, 'UTF-8') ?>" <?= $selectedAngle === $angle ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($angleLabels[$angle] ?? ucfirst($angle), ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (!empty($formErrors['camera_angle'])): ?>
                                <span class="matches-field__error"><?= htmlspecialchars($formErrors['camera_angle'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="matches-form__footer">
                    <button type="submit" class="matches-btn matches-btn--primary">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        <span>Create Match</span>
                    </button>
                </div>
            </form>
        </section>
    <?php endif; ?>

    <section class="matches-card" aria-labelledby="matches-directory-heading">
        <header class="matches-card__header">
            <div>
                <h2 id="matches-directory-heading" class="matches-card__title">Club Fixtures &amp; Video Archive</h2>
                <p class="matches-card__subtitle" data-matches-subtitle>
                    Showing <?= htmlspecialchars((string) count($matchSummaries), ENT_QUOTES, 'UTF-8') ?> match(es) for <?= htmlspecialchars((string) ($clubName ?? 'your club'), ENT_QUOTES, 'UTF-8') ?>
                </p>
            </div>
            <div class="matches-card__header-actions">
                <?php if ($canManageMatches): ?>
                    <button
                        type="button"
                        class="matches-btn matches-btn--primary matches-btn--sm"
                        data-toggle-create-match
                        aria-expanded="<?= $openCreateForm ? 'true' : 'false' ?>"
                        aria-controls="add-match"
                    >
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        <span>Add Match</span>
                    </button>
                <?php endif; ?>
                <a class="matches-btn matches-btn--ghost matches-btn--sm" href="<?= htmlspecialchars($routePrefix . '/analytics', ENT_QUOTES, 'UTF-8') ?>">
                    <i class="fa-solid fa-chart-line" aria-hidden="true"></i>
                    <span>Open Analytics Hub</span>
                </a>
            </div>
        </header>

        <form
            class="matches-filter-bar"
            method="GET"
            action="<?= htmlspecialchars($routePrefix . '/matches', ENT_QUOTES, 'UTF-8') ?>"
            data-matches-filter-form
            data-api-url="/api/matches"
            data-view-mode="matches"
            data-route-prefix="<?= htmlspecialchars($routePrefix, ENT_QUOTES, 'UTF-8') ?>"
            data-delete-csrf-token="<?= htmlspecialchars($deleteMatchCsrfToken, ENT_QUOTES, 'UTF-8') ?>"
        >
            <div class="matches-field matches-field--grow">
                <label for="matches-filter-q">Search opponent, competition or venue</label>
                <input
                    id="matches-filter-q"
                    type="search"
                    name="q"
                    placeholder="e.g. ZAKSA, PlusLiga, Kraków..."
                    value="<?= htmlspecialchars($filterQuery, ENT_QUOTES, 'UTF-8') ?>"
                    data-matches-q
                >
            </div>

            <div class="matches-field">
                <label for="matches-filter-season">Season</label>
                <select id="matches-filter-season" name="season" data-matches-season>
                    <option value="">All seasons</option>
                    <?php foreach ($seasons as $seasonOption): ?>
                        <option value="<?= htmlspecialchars($seasonOption, ENT_QUOTES, 'UTF-8') ?>" <?= $filterSeason === $seasonOption ? 'selected' : '' ?>>
                            <?= htmlspecialchars($seasonOption, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="matches-field">
                <label for="matches-filter-status">Status</label>
                <select id="matches-filter-status" name="status" data-matches-status>
                    <option value="all" <?= $filterStatus === 'all' ? 'selected' : '' ?>>All statuses</option>
                    <option value="scheduled" <?= $filterStatus === 'scheduled' ? 'selected' : '' ?>>Scheduled</option>
                    <option value="live" <?= $filterStatus === 'live' ? 'selected' : '' ?>>Live</option>
                    <option value="finished" <?= $filterStatus === 'finished' ? 'selected' : '' ?>>Finished</option>
                    <option value="cancelled" <?= $filterStatus === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>

            <div class="matches-filter-bar__actions">
                <button type="submit" class="matches-btn matches-btn--secondary">Filter</button>
                <a
                    href="<?= htmlspecialchars($routePrefix . '/matches', ENT_QUOTES, 'UTF-8') ?>"
                    class="matches-btn matches-btn--ghost"
                    data-matches-reset
                    <?= ($filterQuery === '' && $filterSeason === '' && $filterStatus === 'all') ? 'hidden' : '' ?>
                >
                    Reset
                </a>
            </div>
        </form>

        <div class="matches-feedback" role="status" aria-live="polite" data-matches-feedback hidden></div>

        <div class="matches-grid" data-matches-container>
            <?php if ($matchSummaries === []): ?>
                <p class="matches-empty">No club matches matched the selected filters.</p>
            <?php else: ?>
                <?php foreach ($matchSummaries as $summary): ?>
                    <?php
                    $match = $summary->match;
                    $statusLabel = $statusLabelMap[$match->status] ?? ucfirst($match->status);
                    $statusBadgeClass = match ($match->status) {
                        'finished' => 'matches-badge--success',
                        'live' => 'matches-badge--action',
                        'cancelled' => 'matches-badge--danger',
                        default => 'matches-badge--muted',
                    };
                    ?>
                    <article class="match-card">
                        <div class="match-card__top">
                            <div class="match-card__badges">
                                <span class="matches-badge <?= htmlspecialchars($statusBadgeClass, ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <span class="matches-pill">
                                    <?= $match->isHome ? 'HOME' : 'AWAY' ?>
                                </span>
                                <span class="matches-mono-tag">
                                    <?= htmlspecialchars($match->season, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </div>
                            <span class="match-card__score" aria-label="Match set score">
                                <?= htmlspecialchars($match->scoreLabel(), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>

                        <div>
                            <h3 class="match-card__title">
                                <a href="<?= htmlspecialchars($routePrefix . '/matches/' . $match->id, ENT_QUOTES, 'UTF-8') ?>">
                                    vs <?= htmlspecialchars($match->opponentName, ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </h3>
                            <p class="match-card__meta">
                                <?= htmlspecialchars($match->competition, ENT_QUOTES, 'UTF-8') ?>
                                · <?= htmlspecialchars($match->matchDate->format('Y-m-d H:i'), ENT_QUOTES, 'UTF-8') ?>
                                <?php if ($match->location !== null && $match->location !== ''): ?>
                                    · <?= htmlspecialchars($match->location, ENT_QUOTES, 'UTF-8') ?>
                                <?php endif; ?>
                            </p>
                        </div>

                        <?php if ($summary->sets !== []): ?>
                            <div class="match-card__sets" aria-label="Set scores">
                                <?php foreach ($summary->sets as $set): ?>
                                    <span class="match-set-chip <?= $set->isClubWin() ? 'match-set-chip--win' : '' ?>">
                                        S<?= htmlspecialchars((string) $set->setNumber, ENT_QUOTES, 'UTF-8') ?>:
                                        <?= htmlspecialchars($set->scoreLabel(), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="match-card__counts">
                            <span class="matches-mono-tag">
                                <i class="fa-brands fa-youtube" aria-hidden="true"></i>
                                <?= htmlspecialchars((string) $summary->videosCount, ENT_QUOTES, 'UTF-8') ?> video(s)
                            </span>
                            <span class="matches-mono-tag">
                                <?= htmlspecialchars((string) $summary->eventsCount, ENT_QUOTES, 'UTF-8') ?> event(s)
                            </span>
                        </div>

                        <div class="match-card__actions">
                            <a class="matches-btn matches-btn--primary matches-btn--sm" href="<?= htmlspecialchars($routePrefix . '/matches/' . $match->id, ENT_QUOTES, 'UTF-8') ?>">
                                <i class="fa-solid fa-play" aria-hidden="true"></i>
                                <span><?= $canManageVideos ? 'Watch &amp; Manage' : 'Watch Match' ?></span>
                            </a>
                            <?php if ($canCreateAnalysis): ?>
                                <a class="matches-btn matches-btn--secondary matches-btn--sm" href="<?= htmlspecialchars($routePrefix . '/analytics/' . $match->id . '/studio', ENT_QUOTES, 'UTF-8') ?>">
                                    <i class="fa-solid fa-sliders" aria-hidden="true"></i>
                                    <span>Studio</span>
                                </a>
                            <?php endif; ?>
                            <?php if ($canManageMatches): ?>
                                <form
                                    class="match-card__delete-form"
                                    method="POST"
                                    action="<?= htmlspecialchars($routePrefix . '/matches/' . $match->id . '/delete', ENT_QUOTES, 'UTF-8') ?>"
                                    data-confirm-delete="Delete this match along with all linked videos, events, and statistics?"
                                >
                                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($deleteMatchCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="submit" class="matches-btn matches-btn--danger-outline matches-btn--sm">
                                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                        <span>Delete</span>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
</main>
