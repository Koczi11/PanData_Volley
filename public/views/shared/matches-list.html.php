<?php
use App\Model\MatchEntity;
use App\Model\MatchSet;
use App\Model\MatchSummary;
use App\Model\MatchVideo;

/** @var list<MatchSummary> $matchSummaries */
/** @var list<string> $seasons */
/** @var ?MatchEntity $selectedMatch */
/** @var list<MatchSet> $selectedMatchSets */
/** @var array<int, MatchVideo> $videosByMatchId */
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
/** @var string $deleteVideoCsrfToken */
/** @var list<string> $matchStatuses */
/** @var array<string, string> $formErrors */
/** @var array<string, string> $formValues */
/** @var bool $openCreateForm */
/** @var bool $openEditModal */
/** @var ?int $editMatchId */
/** @var array<string, string> $editFormErrors */
/** @var array<string, string> $editFormValues */
/** @var ?string $flashSuccess */
/** @var ?string $flashError */
/** @var ?string $clubName */

$resolvedClubName = (string) ($clubName ?? 'Club');

$encodeMatchPayload = static function (MatchEntity $match, array $sets, ?MatchVideo $video = null): string {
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
        'youtubeUrl' => $video?->youtubeUrl ?? '',
        'videoTitle' => $video?->title ?? '',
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

$tr = isset($t) && is_callable($t) ? $t : static fn (string $k, array $p = []): string => $k;
$hasActiveFilters = $filterQuery !== '' || $filterSeason !== '';
$selectedMatchIdAttr = $selectedMatch !== null ? (string) $selectedMatch->id : '';
$matchCount = count($matchSummaries);
$matchCountLabel = $tr($matchCount === 1 ? 'matches.count_one' : 'matches.count_other', ['count' => $matchCount]);
?>

<main class="app-shell matches-page matches-page--p2" id="main-content" aria-label="<?= htmlspecialchars($tr('matches.title'), ENT_QUOTES, 'UTF-8') ?>">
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
        <section class="matches-controls-card" aria-labelledby="matches-heading">
            <div class="matches-controls-card__header">
                <h1 id="matches-heading" class="matches-controls-card__title"><?= htmlspecialchars($tr('matches.title'), ENT_QUOTES, 'UTF-8') ?></h1>
                <?php if ($canManageMatches): ?>
                    <button
                        type="button"
                        class="matches-btn matches-btn--primary matches-btn--sm"
                        data-open-create-match
                    >
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14"/>
                            <path d="M12 5v14"/>
                        </svg>
                        <span><?= htmlspecialchars($tr('matches.add_match'), ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
                <?php endif; ?>
            </div>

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
                <div class="matches-filter-compact__row">
                    <div class="matches-field">
                        <label class="sr-only" for="matches-filter-q"><?= htmlspecialchars($tr('matches.search_placeholder'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input
                            id="matches-filter-q"
                            type="search"
                            name="q"
                            placeholder="<?= htmlspecialchars($tr('matches.search_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                            value="<?= htmlspecialchars($filterQuery, ENT_QUOTES, 'UTF-8') ?>"
                            data-matches-q
                        >
                    </div>

                    <div class="matches-field">
                        <label class="sr-only" for="matches-filter-season"><?= htmlspecialchars($tr('matches.season'), ENT_QUOTES, 'UTF-8') ?></label>
                        <select id="matches-filter-season" name="season" data-matches-season>
                            <option value=""><?= htmlspecialchars($tr('matches.all_seasons'), ENT_QUOTES, 'UTF-8') ?></option>
                            <?php foreach ($seasons as $seasonOption): ?>
                                <option value="<?= htmlspecialchars($seasonOption, ENT_QUOTES, 'UTF-8') ?>" <?= $filterSeason === $seasonOption ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($seasonOption, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="matches-filter-compact__meta">
                    <span class="matches-filter-compact__count" data-matches-subtitle>
                        <?= htmlspecialchars($matchCountLabel, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <a
                        href="<?= htmlspecialchars($routePrefix . '/matches', ENT_QUOTES, 'UTF-8') ?>"
                        class="matches-filter-compact__reset"
                        data-matches-reset
                        <?= $hasActiveFilters ? '' : 'hidden' ?>
                    >
                        <?= htmlspecialchars($tr('common.reset'), ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </div>
            </form>

            <div class="matches-feedback" role="status" aria-live="polite" data-matches-feedback hidden></div>
        </section>

        <section class="matches-select-list" aria-label="<?= htmlspecialchars($tr('matches.list_aria'), ENT_QUOTES, 'UTF-8') ?>" data-matches-container>
            <?php if ($matchSummaries === []): ?>
                <div class="matches-empty">
                    <p><?= htmlspecialchars($tr('matches.no_matches'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            <?php else: ?>
                <?php foreach ($matchSummaries as $summary): ?>
                    <?php
                    $match = $summary->match;
                    $matchVideo = $videosByMatchId[$match->id] ?? null;
                    $isSelected = $selectedMatch !== null && $selectedMatch->id === $match->id;
                    $hasVideos = $matchVideo !== null;
                    $eyebrowClass = $isSelected
                        ? 'match-select-card__eyebrow--selected'
                        : ($hasVideos ? 'match-select-card__eyebrow--ready' : 'match-select-card__eyebrow--muted');
                    $eyebrowText = $isSelected
                        ? ($hasVideos ? $tr('matches.selected_youtube') : $tr('matches.selected_no_video'))
                        : ($hasVideos ? $tr('matches.youtube_badge') : $tr('matches.no_video_badge'));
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
                            </p>
                        </div>

                        <?php if ($summary->sets !== []): ?>
                            <div class="match-select-card__sets" aria-label="<?= htmlspecialchars($tr('matches.set_scores_aria'), ENT_QUOTES, 'UTF-8') ?>">
                                <?php foreach ($summary->sets as $set): ?>
                                    <span class="match-set-chip<?= $set->isClubWin() ? ' match-set-chip--win' : '' ?>">
                                        S<?= (int) $set->setNumber ?>: <?= htmlspecialchars($set->scoreLabel(), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($canManageMatches): ?>
                            <div class="match-select-card__footer">
                                <div class="match-select-card__staff-actions">
                                    <button
                                        type="button"
                                        class="match-control-btn match-control-btn--xs"
                                        data-open-edit-match
                                        data-match-payload="<?= $encodeMatchPayload($match, $summary->sets, $matchVideo) ?>"
                                    >
                                        <?= htmlspecialchars($tr('common.edit'), ENT_QUOTES, 'UTF-8') ?>
                                    </button>
                                    <form
                                        class="match-select-card__delete-form"
                                        method="POST"
                                        action="<?= htmlspecialchars(sprintf('%s/matches/%d/delete', $routePrefix, $match->id), ENT_QUOTES, 'UTF-8') ?>"
                                        data-confirm-delete="<?= htmlspecialchars($tr('matches.delete_confirm_match'), ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($deleteMatchCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <button type="submit" class="match-delete-btn" aria-label="<?= htmlspecialchars($tr('matches.delete_aria', ['opponent' => $match->opponentName]), ENT_QUOTES, 'UTF-8') ?>">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M3 6h18"/>
                                                <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/>
                                                <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                                            </svg>
                                            <span><?= htmlspecialchars($tr('common.delete'), ENT_QUOTES, 'UTF-8') ?></span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <section class="matches-player-pane" aria-labelledby="active-player-heading" data-video-player-section>
            <?php if ($selectedMatch === null): ?>
                <div class="matches-player-pane__empty">
                    <div class="video-empty-stage">
                        <span class="video-empty-stage__play" aria-hidden="true">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polygon points="6 3 20 12 6 21 6 3"/>
                            </svg>
                        </span>
                        <p class="video-empty-stage__title"><?= htmlspecialchars($tr('matches.no_match_selected'), ENT_QUOTES, 'UTF-8') ?></p>
                        <p class="video-empty-stage__sub">
                            <?= htmlspecialchars($canManageMatches ? $tr('matches.no_match_selected_staff') : $tr('matches.no_match_selected_player'), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    </div>
                </div>
            <?php else: ?>
                <header class="matches-player-pane__header">
                    <div class="matches-player-pane__heading-group">
                        <span class="matches-player-pane__eyebrow"><?= htmlspecialchars($tr('matches.player_eyebrow'), ENT_QUOTES, 'UTF-8') ?></span>
                        <h2 id="active-player-heading" class="matches-player-pane__title">
                            <?= htmlspecialchars($resolvedClubName, ENT_QUOTES, 'UTF-8') ?> vs <?= htmlspecialchars($selectedMatch->opponentName, ENT_QUOTES, 'UTF-8') ?>
                        </h2>
                        <div class="matches-player-pane__meta">
                            <span class="matches-pill"><?= htmlspecialchars($selectedMatch->isHome ? $tr('matches.home_upper') : $tr('matches.away_upper'), ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="matches-mono-tag"><?= htmlspecialchars($selectedMatch->competition, ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="matches-mono-tag"><?= htmlspecialchars($selectedMatch->season, ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="matches-mono-tag"><?= htmlspecialchars($selectedMatch->matchDate->format('Y-m-d H:i'), ENT_QUOTES, 'UTF-8') ?></span>
                            <strong class="matches-player-pane__score" aria-label="<?= htmlspecialchars($tr('matches.overall_score_aria'), ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($selectedMatch->scoreLabel(), ENT_QUOTES, 'UTF-8') ?>
                            </strong>
                        </div>
                    </div>

                    <?php if ($canManageMatches): ?>
                        <div class="matches-player-pane__actions">
                            <button
                                type="button"
                                class="match-control-btn"
                                data-open-edit-match
                                data-match-payload="<?= $encodeMatchPayload($selectedMatch, $selectedMatchSets, $activeVideo) ?>"
                            >
                                <?= htmlspecialchars($tr('matches.edit_match_sets'), ENT_QUOTES, 'UTF-8') ?>
                            </button>
                        </div>
                    <?php endif; ?>
                </header>

                <?php if ($activeVideo === null || $activeEmbedUrl === null): ?>
                    <div class="video-empty-stage">
                        <span class="video-empty-stage__play" aria-hidden="true">
                            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polygon points="6 3 20 12 6 21 6 3"/>
                            </svg>
                        </span>
                        <p class="video-empty-stage__title"><?= htmlspecialchars($tr('matches.no_video'), ENT_QUOTES, 'UTF-8') ?></p>
                        <p class="video-empty-stage__sub">
                            <?= htmlspecialchars($canManageVideos ? $tr('matches.no_video_staff') : $tr('matches.no_video_player'), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    </div>
                <?php else: ?>
                    <div class="video-stage">
                        <iframe
                            src="<?= htmlspecialchars($activeEmbedUrl, ENT_QUOTES, 'UTF-8') ?>"
                            title="<?= htmlspecialchars($activeVideo->title, ENT_QUOTES, 'UTF-8') ?>"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share; fullscreen"
                            referrerpolicy="strict-origin-when-cross-origin"
                            allowfullscreen
                            data-video-iframe
                        ></iframe>
                    </div>

                    <div class="video-active-meta">
                        <div class="video-active-meta__info">
                            <strong class="video-active-meta__title">
                                <?= htmlspecialchars($activeVideo->title, ENT_QUOTES, 'UTF-8') ?>
                            </strong>
                        </div>
                        <div class="video-active-meta__actions">
                            <a
                                class="match-control-btn"
                                href="<?= htmlspecialchars($activeVideo->youtubeUrl, ENT_QUOTES, 'UTF-8') ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                <?= htmlspecialchars($tr('matches.open_youtube'), ENT_QUOTES, 'UTF-8') ?>
                            </a>
                            <?php if ($canManageVideos): ?>
                                <form
                                    class="video-active-meta__delete-form"
                                    method="POST"
                                    action="<?= htmlspecialchars(sprintf('%s/matches/%d/videos/%d/delete', $routePrefix, $selectedMatch->id, $activeVideo->id), ENT_QUOTES, 'UTF-8') ?>"
                                    data-confirm-delete="<?= htmlspecialchars($tr('matches.delete_confirm_video'), ENT_QUOTES, 'UTF-8') ?>"
                                >
                                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($deleteVideoCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="return_to" value="matches">
                                    <button type="submit" class="match-delete-btn"><?= htmlspecialchars($tr('common.remove'), ENT_QUOTES, 'UTF-8') ?></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="matches-player-sets">
                    <div class="matches-player-sets__head">
                        <h3 class="video-list-block__heading"><?= htmlspecialchars($tr('matches.set_breakdown'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <?php if ($selectedMatch->location !== null && $selectedMatch->location !== ''): ?>
                            <span class="matches-mono-tag"><?= htmlspecialchars($selectedMatch->location, ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <?php if ($selectedMatchSets === []): ?>
                        <p class="matches-player-sets__empty">
                            <?= htmlspecialchars($tr('matches.no_sets_recorded'), ENT_QUOTES, 'UTF-8') ?>
                            <?php if ($canManageMatches): ?>
                                <?= htmlspecialchars($tr('matches.no_sets_hint'), ENT_QUOTES, 'UTF-8') ?>
                            <?php endif; ?>
                        </p>
                    <?php else: ?>
                        <div class="match-sets-strip">
                            <?php foreach ($selectedMatchSets as $set): ?>
                                <div class="match-set-box<?= $set->isClubWin() ? ' match-set-box--win' : '' ?>">
                                    <span class="match-set-box__label"><?= htmlspecialchars($tr('matches.set_label', ['n' => (int) $set->setNumber]), ENT_QUOTES, 'UTF-8') ?></span>
                                    <strong class="match-set-box__score"><?= htmlspecialchars($set->scoreLabel(), ENT_QUOTES, 'UTF-8') ?></strong>
                                    <?php if ($set->durationMinutes !== null): ?>
                                        <span class="match-set-box__duration"><?= (int) $set->durationMinutes ?> min</span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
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
        $editInitialVideo = $activeVideo;
        if ($editMatchId !== null && $selectedMatch !== null && $editMatchId !== $selectedMatch->id) {
            foreach ($matchSummaries as $summary) {
                if ($summary->match->id === $editMatchId) {
                    $editInitialMatch = $summary->match;
                    $editInitialSets = $summary->sets;
                    $editInitialVideo = $videosByMatchId[$editMatchId] ?? null;
                    break;
                }
            }
        }
        require dirname(__DIR__) . '/partials/match-edit-modal.html.php';
        ?>
    <?php endif; ?>
</main>
