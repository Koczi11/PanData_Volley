<?php
use App\Model\MatchEntity;
use App\Model\MatchSet;
use App\Model\MatchSummary;
use App\Model\MatchVideo;

/** @var list<MatchSummary> $matchSummaries */
/** @var list<string> $seasons */
/** @var ?MatchEntity $selectedMatch */
/** @var list<MatchSet> $selectedMatchSets */
/** @var list<MatchVideo> $selectedMatchVideos */
/** @var ?MatchVideo $activeVideo */
/** @var ?string $activeEmbedUrl */
/** @var string $filterQuery */
/** @var string $filterSeason */
/** @var string $filterStatus */
/** @var string $routePrefix */
/** @var bool $canManageMatches */
/** @var bool $canManageVideos */
/** @var bool $canCreateAnalysis */
/** @var string $createMatchCsrfToken */
/** @var string $editMatchCsrfToken */
/** @var string $deleteMatchCsrfToken */
/** @var string $addVideoCsrfToken */
/** @var string $deleteVideoCsrfToken */
/** @var list<string> $cameraAngles */
/** @var list<string> $matchStatuses */
/** @var array<string, string> $formErrors */
/** @var array<string, string> $formValues */
/** @var bool $openCreateForm */
/** @var bool $openEditModal */
/** @var ?int $editMatchId */
/** @var array<string, string> $editFormErrors */
/** @var array<string, string> $editFormValues */
/** @var ?string $quickVideoError */
/** @var string $quickVideoUrlValue */
/** @var ?string $flashSuccess */
/** @var ?string $flashError */
/** @var ?string $clubName */

$resolvedClubName = (string) ($clubName ?? 'Club');

$statusLabelMap = [
    'scheduled' => 'Scheduled',
    'live' => 'Live',
    'finished' => 'Finished',
    'cancelled' => 'Cancelled',
];

$encodeMatchPayload = static function (MatchEntity $match, array $sets): string {
    $setsPayload = array_map(
        static fn (MatchSet $set): array => [
            'setNumber' => $set->setNumber,
            'clubPoints' => $set->clubPoints,
            'opponentPoints' => $set->opponentPoints,
            'durationMinutes' => $set->durationMinutes,
        ],
        $sets,
    );

    $payload = [
        'id' => $match->id,
        'opponentName' => $match->opponentName,
        'competition' => $match->competition,
        'season' => $match->season,
        'matchDateInput' => $match->matchDate->format('Y-m-d\TH:i'),
        'location' => $match->location ?? '',
        'isHome' => $match->isHome,
        'status' => $match->status,
        'notes' => $match->notes ?? '',
        'sets' => $setsPayload,
    ];

    return htmlspecialchars(
        json_encode(
            $payload,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
        ),
        ENT_QUOTES,
        'UTF-8'
    );
};

$buildSelectHref = static function (int $matchId) use ($routePrefix, $filterQuery, $filterSeason, $filterStatus): string {
    $params = [];
    if ($filterQuery !== '') {
        $params['q'] = $filterQuery;
    }
    if ($filterSeason !== '') {
        $params['season'] = $filterSeason;
    }
    if ($filterStatus !== 'all') {
        $params['status'] = $filterStatus;
    }
    $params['match'] = (string) $matchId;

    return $routePrefix . '/matches?' . http_build_query($params);
};

$hasActiveFilters = $filterQuery !== '' || $filterSeason !== '' || $filterStatus !== 'all';
$selectedMatchIdAttr = $selectedMatch !== null ? (string) $selectedMatch->id : '';
?>

<main class="app-shell matches-page matches-page--p2" id="main-content" aria-label="Matches and video library">
    <?php if (!empty($flashSuccess)): ?>
        <div class="matches-alert matches-alert--success" role="status">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"/>
                <path d="m9 12 2 2 4-4"/>
            </svg>
            <span><?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="matches-alert matches-alert--error" role="alert">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"/>
                <line x1="12" y1="8" x2="12" y2="12"/>
                <line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            <span><?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    <?php endif; ?>

    <div class="matches-workspace">
        <!-- Area: Controls (Top-Left on Desktop, Below Player on Mobile) -->
        <section class="matches-controls-card" aria-labelledby="matches-heading">
            <div class="matches-controls-card__header">
                <h1 id="matches-heading" class="matches-controls-card__title">Matches</h1>
                <?php if ($canManageMatches): ?>
                    <button
                        type="button"
                        class="matches-btn matches-btn--primary matches-btn--sm matches-controls-card__add-desktop"
                        data-open-create-match
                    >
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14"/>
                            <path d="M12 5v14"/>
                        </svg>
                        <span>Add Match</span>
                    </button>
                <?php endif; ?>
            </div>

            <?php if ($canManageVideos && $selectedMatch !== null): ?>
                <form
                    class="match-quick-url-form"
                    method="POST"
                    action="<?= htmlspecialchars(sprintf('%s/matches/%d/videos', $routePrefix, $selectedMatch->id), ENT_QUOTES, 'UTF-8') ?>"
                >
                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($addVideoCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="return_to" value="matches">
                    <input type="hidden" name="quick_add" value="1">
                    <input type="hidden" name="camera_angle" value="main">

                    <label class="match-quick-url-form__label" for="quick-youtube-url">LOAD FROM YOUTUBE URL</label>
                    <div class="match-quick-url-form__row">
                        <input
                            id="quick-youtube-url"
                            class="match-quick-url-form__input"
                            type="url"
                            name="youtube_url"
                            required
                            maxlength="255"
                            placeholder="https://youtube.com/watch?v=..."
                            value="<?= htmlspecialchars($quickVideoUrlValue, ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <button type="submit" class="match-control-btn match-quick-url-form__submit">Load</button>
                        <?php if ($canManageMatches): ?>
                            <button
                                type="button"
                                class="matches-btn matches-btn--primary match-quick-url-form__add-mobile"
                                data-open-create-match
                            >
                                + Match
                            </button>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($quickVideoError)): ?>
                        <span class="matches-field__error"><?= htmlspecialchars($quickVideoError, ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </form>
            <?php elseif ($canManageMatches): ?>
                <div class="match-quick-url-mobile-action">
                    <button type="button" class="matches-btn matches-btn--primary matches-btn--sm" data-open-create-match>
                        + Add Match
                    </button>
                </div>
            <?php endif; ?>

            <form
                class="matches-filter-compact"
                method="GET"
                action="<?= htmlspecialchars($routePrefix . '/matches', ENT_QUOTES, 'UTF-8') ?>"
                data-matches-filter-form
                data-api-url="/api/matches"
                data-view-mode="matches"
                data-route-prefix="<?= htmlspecialchars($routePrefix, ENT_QUOTES, 'UTF-8') ?>"
                data-club-name="<?= htmlspecialchars($resolvedClubName, ENT_QUOTES, 'UTF-8') ?>"
                data-selected-match-id="<?= htmlspecialchars($selectedMatchIdAttr, ENT_QUOTES, 'UTF-8') ?>"
                data-can-manage-matches="<?= $canManageMatches ? 'true' : 'false' ?>"
                data-delete-csrf-token="<?= htmlspecialchars($deleteMatchCsrfToken, ENT_QUOTES, 'UTF-8') ?>"
            >
                <div class="matches-field">
                    <label class="sr-only" for="matches-filter-q">Search opponent, competition or venue</label>
                    <input
                        id="matches-filter-q"
                        type="search"
                        name="q"
                        placeholder="Search opponent, league, or venue..."
                        value="<?= htmlspecialchars($filterQuery, ENT_QUOTES, 'UTF-8') ?>"
                        data-matches-q
                    >
                </div>

                <div class="matches-filter-compact__row">
                    <div class="matches-field">
                        <label class="sr-only" for="matches-filter-season">Season</label>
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
                        <label class="sr-only" for="matches-filter-status">Status</label>
                        <select id="matches-filter-status" name="status" data-matches-status>
                            <option value="all" <?= $filterStatus === 'all' ? 'selected' : '' ?>>All statuses</option>
                            <option value="scheduled" <?= $filterStatus === 'scheduled' ? 'selected' : '' ?>>Scheduled</option>
                            <option value="live" <?= $filterStatus === 'live' ? 'selected' : '' ?>>Live</option>
                            <option value="finished" <?= $filterStatus === 'finished' ? 'selected' : '' ?>>Finished</option>
                            <option value="cancelled" <?= $filterStatus === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        </select>
                    </div>
                </div>

                <div class="matches-filter-compact__meta">
                    <span class="matches-filter-compact__count" data-matches-subtitle>
                        <span data-matches-count><?= count($matchSummaries) ?></span> <?= count($matchSummaries) === 1 ? 'match' : 'matches' ?>
                    </span>
                    <a
                        href="<?= htmlspecialchars($routePrefix . '/matches', ENT_QUOTES, 'UTF-8') ?>"
                        class="matches-filter-compact__reset"
                        data-matches-reset
                        <?= $hasActiveFilters ? '' : 'hidden' ?>
                    >
                        Reset
                    </a>
                </div>
            </form>

            <div class="matches-feedback" role="status" aria-live="polite" data-matches-feedback hidden></div>
        </section>

        <!-- Area: List (Bottom-Left on Desktop, Bottom Stacked Cards on Mobile) -->
        <section class="matches-select-list" aria-label="Club matches list" data-matches-container>
            <?php if ($matchSummaries === []): ?>
                <div class="matches-empty">
                    <p>No club matches matched the selected filters.</p>
                </div>
            <?php else: ?>
                <?php foreach ($matchSummaries as $summary): ?>
                    <?php
                    $match = $summary->match;
                    $isSelected = $selectedMatch !== null && $selectedMatch->id === $match->id;
                    $hasVideos = $summary->videosCount > 0;
                    $eyebrowClass = $isSelected
                        ? 'match-select-card__eyebrow--selected'
                        : ($hasVideos ? 'match-select-card__eyebrow--ready' : 'match-select-card__eyebrow--muted');
                    $eyebrowText = $isSelected
                        ? ($hasVideos ? 'SELECTED · YOUTUBE FEED' : 'SELECTED · NO VIDEO')
                        : ($hasVideos ? 'YOUTUBE FEED' : 'NO VIDEO');
                    $feedLabel = $summary->videosCount === 1 ? '1 YouTube feed' : $summary->videosCount . ' YouTube feeds';
                    $statusLabel = $statusLabelMap[$match->status] ?? ucfirst($match->status);
                    ?>
                    <article class="match-select-card<?= $isSelected ? ' is-selected' : '' ?>">
                        <div class="match-select-card__top">
                            <span class="match-select-card__eyebrow <?= htmlspecialchars($eyebrowClass, ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($eyebrowText, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <span class="match-select-card__date">
                                <?= htmlspecialchars($match->matchDate->format('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>

                        <div class="match-select-card__body">
                            <h2 class="match-select-card__title">
                                <a
                                    class="match-select-card__title-link"
                                    href="<?= htmlspecialchars($buildSelectHref($match->id), ENT_QUOTES, 'UTF-8') ?>"
                                    <?= $isSelected ? 'aria-current="true"' : '' ?>
                                >
                                    <?= htmlspecialchars($resolvedClubName, ENT_QUOTES, 'UTF-8') ?> vs <?= htmlspecialchars($match->opponentName, ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </h2>
                            <p class="match-select-card__meta">
                                <?= htmlspecialchars($match->competition, ENT_QUOTES, 'UTF-8') ?>
                                · <?= htmlspecialchars($match->scoreLabel(), ENT_QUOTES, 'UTF-8') ?>
                                · <?= htmlspecialchars($feedLabel, ENT_QUOTES, 'UTF-8') ?>
                                <?php if ($match->status === 'live' || $match->status === 'cancelled'): ?>
                                    · <span class="match-select-card__status match-select-card__status--<?= htmlspecialchars($match->status, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                            </p>
                        </div>

                        <?php if ($summary->sets !== []): ?>
                            <div class="match-select-card__sets" aria-label="Set scores">
                                <?php foreach ($summary->sets as $set): ?>
                                    <span class="match-set-chip<?= $set->isClubWin() ? ' match-set-chip--win' : '' ?>">
                                        S<?= (int) $set->setNumber ?>: <?= htmlspecialchars($set->scoreLabel(), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="match-select-card__footer">
                            <div class="match-select-card__links">
                                <?php if ($canCreateAnalysis): ?>
                                    <a class="match-select-card__action-link" href="<?= htmlspecialchars(sprintf('%s/analytics/%d/studio', $routePrefix, $match->id), ENT_QUOTES, 'UTF-8') ?>">
                                        Open in Studio
                                    </a>
                                <?php else: ?>
                                    <a class="match-select-card__action-link" href="<?= htmlspecialchars(sprintf('%s/analytics/%d/report', $routePrefix, $match->id), ENT_QUOTES, 'UTF-8') ?>">
                                        View Analysis
                                    </a>
                                <?php endif; ?>
                                <a class="match-select-card__detail-link" href="<?= htmlspecialchars(sprintf('%s/matches/%d', $routePrefix, $match->id), ENT_QUOTES, 'UTF-8') ?>">
                                    Details
                                </a>
                            </div>

                            <?php if ($canManageMatches): ?>
                                <div class="match-select-card__staff-actions">
                                    <button
                                        type="button"
                                        class="match-control-btn match-control-btn--xs"
                                        data-open-edit-match
                                        data-match-payload="<?= $encodeMatchPayload($match, $summary->sets) ?>"
                                    >
                                        Edit
                                    </button>
                                    <form
                                        class="match-select-card__delete-form"
                                        method="POST"
                                        action="<?= htmlspecialchars(sprintf('%s/matches/%d/delete', $routePrefix, $match->id), ENT_QUOTES, 'UTF-8') ?>"
                                        data-confirm-delete="Delete this match along with all linked videos, events, and statistics?"
                                    >
                                        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($deleteMatchCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <button type="submit" class="match-delete-btn" aria-label="Delete match vs <?= htmlspecialchars($match->opponentName, ENT_QUOTES, 'UTF-8') ?>">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M3 6h18"/>
                                                <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/>
                                                <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                                            </svg>
                                            <span>Delete</span>
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <!-- Area: Player (Right Pane on Desktop, Video-First Top on Mobile) -->
        <section class="matches-player-pane" aria-labelledby="active-player-heading" data-video-player-section>
            <?php if ($selectedMatch === null): ?>
                <div class="matches-player-pane__empty">
                    <div class="video-empty-stage">
                        <span class="video-empty-stage__play" aria-hidden="true">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polygon points="6 3 20 12 6 21 6 3"/>
                            </svg>
                        </span>
                        <p class="video-empty-stage__title">No match selected</p>
                        <p class="video-empty-stage__sub">
                            <?= $canManageMatches ? 'Create a club match to start linking YouTube Unlisted recordings.' : 'Club matches and recordings will appear here once added by staff.' ?>
                        </p>
                    </div>
                </div>
            <?php else: ?>
                <?php
                $selectedStatusLabel = $statusLabelMap[$selectedMatch->status] ?? ucfirst($selectedMatch->status);
                $selectedStatusBadgeClass = match ($selectedMatch->status) {
                    'finished' => 'matches-badge--success',
                    'live' => 'matches-badge--action',
                    'cancelled' => 'matches-badge--danger',
                    default => 'matches-badge--muted',
                };
                ?>
                <header class="matches-player-pane__header">
                    <div class="matches-player-pane__heading-group">
                        <span class="matches-player-pane__eyebrow">YOUTUBE MATCH PLAYER</span>
                        <h2 id="active-player-heading" class="matches-player-pane__title">
                            <?= htmlspecialchars($resolvedClubName, ENT_QUOTES, 'UTF-8') ?> vs <?= htmlspecialchars($selectedMatch->opponentName, ENT_QUOTES, 'UTF-8') ?>
                        </h2>
                        <div class="matches-player-pane__meta">
                            <span class="matches-badge <?= htmlspecialchars($selectedStatusBadgeClass, ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($selectedStatusLabel, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <span class="matches-pill"><?= $selectedMatch->isHome ? 'HOME' : 'AWAY' ?></span>
                            <span class="matches-mono-tag"><?= htmlspecialchars($selectedMatch->competition, ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="matches-mono-tag"><?= htmlspecialchars($selectedMatch->season, ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="matches-mono-tag"><?= htmlspecialchars($selectedMatch->matchDate->format('Y-m-d H:i'), ENT_QUOTES, 'UTF-8') ?></span>
                            <strong class="matches-player-pane__score" aria-label="Overall set score">
                                <?= htmlspecialchars($selectedMatch->scoreLabel(), ENT_QUOTES, 'UTF-8') ?>
                            </strong>
                        </div>
                    </div>

                    <div class="matches-player-pane__actions">
                        <?php if ($canManageMatches): ?>
                            <button
                                type="button"
                                class="match-control-btn"
                                data-open-edit-match
                                data-match-payload="<?= $encodeMatchPayload($selectedMatch, $selectedMatchSets) ?>"
                            >
                                Edit Match &amp; Sets
                            </button>
                        <?php endif; ?>
                        <?php if ($canCreateAnalysis): ?>
                            <a class="matches-btn matches-btn--primary matches-btn--sm" href="<?= htmlspecialchars(sprintf('%s/analytics/%d/studio', $routePrefix, $selectedMatch->id), ENT_QUOTES, 'UTF-8') ?>">
                                Open in Studio
                            </a>
                        <?php endif; ?>
                        <a class="match-control-btn" href="<?= htmlspecialchars(sprintf('%s/analytics/%d/report', $routePrefix, $selectedMatch->id), ENT_QUOTES, 'UTF-8') ?>">
                            View Analysis
                        </a>
                        <a class="match-control-btn" href="<?= htmlspecialchars(sprintf('%s/matches/%d', $routePrefix, $selectedMatch->id), ENT_QUOTES, 'UTF-8') ?>">
                            Full Page
                        </a>
                    </div>
                </header>

                <?php if ($activeVideo === null || $activeEmbedUrl === null): ?>
                    <div class="video-empty-stage">
                        <span class="video-empty-stage__play" aria-hidden="true">
                            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polygon points="6 3 20 12 6 21 6 3"/>
                            </svg>
                        </span>
                        <p class="video-empty-stage__title">No YouTube video linked yet</p>
                        <p class="video-empty-stage__sub">
                            <?= $canManageVideos
                                ? 'Paste a YouTube Unlisted URL into the Load bar to attach this match recording.'
                                : 'No recording has been attached to this fixture yet.' ?>
                        </p>
                    </div>
                <?php else: ?>
                    <?php if (count($selectedMatchVideos) > 1): ?>
                        <div class="video-angle-tabs" role="tablist" aria-label="Camera angles">
                            <?php foreach ($selectedMatchVideos as $videoItem): ?>
                                <?php $isActiveVideo = $videoItem->id === $activeVideo->id; ?>
                                <a
                                    href="<?= htmlspecialchars(sprintf('%s/matches?match=%d&video=%d', $routePrefix, $selectedMatch->id, $videoItem->id), ENT_QUOTES, 'UTF-8') ?>"
                                    class="video-angle-tab<?= $isActiveVideo ? ' is-active' : '' ?>"
                                    role="tab"
                                    aria-selected="<?= $isActiveVideo ? 'true' : 'false' ?>"
                                    data-video-switch
                                    data-video-id="<?= (int) $videoItem->id ?>"
                                    data-embed-url="<?= htmlspecialchars($videoItem->embedUrl(), ENT_QUOTES, 'UTF-8') ?>"
                                    data-video-title="<?= htmlspecialchars($videoItem->title, ENT_QUOTES, 'UTF-8') ?>"
                                    data-video-angle="<?= htmlspecialchars($videoItem->cameraAngleLabel(), ENT_QUOTES, 'UTF-8') ?>"
                                    data-video-duration="<?= htmlspecialchars((string) ($videoItem->formattedDuration() ?? '—'), ENT_QUOTES, 'UTF-8') ?>"
                                    data-youtube-url="<?= htmlspecialchars($videoItem->youtubeUrl, ENT_QUOTES, 'UTF-8') ?>"
                                >
                                    <span class="video-angle-tab__angle"><?= htmlspecialchars($videoItem->cameraAngleLabel(), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="video-angle-tab__title"><?= htmlspecialchars($videoItem->title, ENT_QUOTES, 'UTF-8') ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="video-stage">
                        <iframe
                            src="<?= htmlspecialchars($activeEmbedUrl, ENT_QUOTES, 'UTF-8') ?>"
                            title="<?= htmlspecialchars($activeVideo->title, ENT_QUOTES, 'UTF-8') ?>"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                            referrerpolicy="strict-origin-when-cross-origin"
                            allowfullscreen
                            data-video-iframe
                        ></iframe>
                    </div>

                    <div class="video-active-meta">
                        <div class="video-active-meta__info">
                            <strong class="video-active-meta__title" data-active-video-title>
                                <?= htmlspecialchars($activeVideo->title, ENT_QUOTES, 'UTF-8') ?>
                            </strong>
                            <div class="video-active-meta__tags">
                                <span class="matches-pill" data-active-video-angle>
                                    <?= htmlspecialchars($activeVideo->cameraAngleLabel(), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <span class="matches-mono-tag">ID: <?= htmlspecialchars($activeVideo->youtubeVideoId, ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="matches-mono-tag" data-active-video-duration>
                                    Duration: <?= htmlspecialchars((string) ($activeVideo->formattedDuration() ?? '—'), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </div>
                        </div>
                        <a
                            class="match-control-btn"
                            href="<?= htmlspecialchars($activeVideo->youtubeUrl, ENT_QUOTES, 'UTF-8') ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                            data-active-video-external
                        >
                            Open on YouTube
                        </a>
                    </div>
                <?php endif; ?>

                <!-- Linked feeds list inside player pane -->
                <?php if ($selectedMatchVideos !== []): ?>
                    <div class="video-list-block">
                        <h3 class="video-list-block__heading">Linked Recordings (<?= count($selectedMatchVideos) ?>)</h3>
                        <ul class="video-list">
                            <?php foreach ($selectedMatchVideos as $videoItem): ?>
                                <li class="video-list__item">
                                    <div class="video-list__info">
                                        <a
                                            class="video-list__title"
                                            href="<?= htmlspecialchars(sprintf('%s/matches?match=%d&video=%d', $routePrefix, $selectedMatch->id, $videoItem->id), ENT_QUOTES, 'UTF-8') ?>"
                                        >
                                            <?= htmlspecialchars($videoItem->title, ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                        <div class="video-list__meta">
                                            <span class="matches-pill"><?= htmlspecialchars($videoItem->cameraAngleLabel(), ENT_QUOTES, 'UTF-8') ?></span>
                                            <span class="matches-mono-tag"><?= htmlspecialchars($videoItem->youtubeVideoId, ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php if ($videoItem->formattedDuration() !== null): ?>
                                                <span class="matches-mono-tag"><?= htmlspecialchars($videoItem->formattedDuration(), ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php if ($canManageVideos): ?>
                                        <form
                                            method="POST"
                                            action="<?= htmlspecialchars(sprintf('%s/matches/%d/videos/%d/delete', $routePrefix, $selectedMatch->id, $videoItem->id), ENT_QUOTES, 'UTF-8') ?>"
                                            data-confirm-delete="Remove this YouTube video link from the match?"
                                        >
                                            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($deleteVideoCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="return_to" value="matches">
                                            <button type="submit" class="match-delete-btn">Remove</button>
                                        </form>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <!-- Set Breakdown Strip -->
                <div class="matches-player-sets">
                    <div class="matches-player-sets__head">
                        <h3 class="video-list-block__heading">Set Breakdown</h3>
                        <?php if ($selectedMatch->location !== null && $selectedMatch->location !== ''): ?>
                            <span class="matches-mono-tag"><?= htmlspecialchars($selectedMatch->location, ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <?php if ($selectedMatchSets === []): ?>
                        <p class="matches-player-sets__empty">
                            No set scores recorded yet.
                            <?php if ($canManageMatches): ?>
                                Use <strong>Edit Match &amp; Sets</strong> to enter set results.
                            <?php endif; ?>
                        </p>
                    <?php else: ?>
                        <div class="match-sets-strip">
                            <?php foreach ($selectedMatchSets as $set): ?>
                                <div class="match-set-box<?= $set->isClubWin() ? ' match-set-box--win' : '' ?>">
                                    <span class="match-set-box__label">Set <?= (int) $set->setNumber ?></span>
                                    <strong class="match-set-box__score"><?= htmlspecialchars($set->scoreLabel(), ENT_QUOTES, 'UTF-8') ?></strong>
                                    <?php if ($set->durationMinutes !== null): ?>
                                        <span class="match-set-box__duration"><?= (int) $set->durationMinutes ?> min</span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($selectedMatch->notes !== null && $selectedMatch->notes !== ''): ?>
                        <p class="match-notes"><?= htmlspecialchars($selectedMatch->notes, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <?php if ($canManageMatches): ?>
        <?php require dirname(__DIR__) . '/partials/match-create-modal.html.php'; ?>
        <?php
        $editReturnTo = 'matches';
        $editInitialMatch = $selectedMatch;
        $editInitialSets = $selectedMatchSets;
        if ($editMatchId !== null && $selectedMatch !== null && $editMatchId !== $selectedMatch->id) {
            foreach ($matchSummaries as $summary) {
                if ($summary->match->id === $editMatchId) {
                    $editInitialMatch = $summary->match;
                    $editInitialSets = $summary->sets;
                    break;
                }
            }
        }
        require dirname(__DIR__) . '/partials/match-edit-modal.html.php';
        ?>
    <?php endif; ?>
</main>
