<?php
use App\Model\MatchEntity;
use App\Model\MatchSet;
use App\Model\MatchVideo;

/** @var MatchEntity $match */
/** @var list<MatchSet> $sets */
/** @var list<MatchVideo> $videos */
/** @var ?MatchVideo $activeVideo */
/** @var ?string $activeEmbedUrl */
/** @var string $routePrefix */
/** @var bool $canManageMatches */
/** @var bool $canManageVideos */
/** @var bool $canCreateAnalysis */
/** @var list<string> $cameraAngles */
/** @var list<string> $matchStatuses */
/** @var array<string, string> $formErrors */
/** @var array<string, string> $formValues */
/** @var bool $openEditModal */
/** @var ?int $editMatchId */
/** @var array<string, string> $editFormErrors */
/** @var array<string, string> $editFormValues */
/** @var ?string $flashSuccess */
/** @var ?string $flashError */
/** @var string $addVideoCsrfToken */
/** @var string $deleteVideoCsrfToken */
/** @var string $editMatchCsrfToken */
/** @var string $deleteMatchCsrfToken */
/** @var ?string $clubName */

$resolvedClubName = (string) ($clubName ?? 'Club');

$angleLabels = [
    'main' => 'Main Court',
    'behind_court' => 'Behind Court',
    'sideline' => 'Sideline',
    'tactical' => 'Tactical',
    'broadcast' => 'Broadcast',
    'other' => 'Other',
];

$statusBadgeClass = match ($match->status) {
    'finished' => 'matches-badge--success',
    'live' => 'matches-badge--action',
    'cancelled' => 'matches-badge--danger',
    default => 'matches-badge--muted',
};

$setsPayload = array_map(
    static fn (MatchSet $set): array => [
        'setNumber' => $set->setNumber,
        'clubPoints' => $set->clubPoints,
        'opponentPoints' => $set->opponentPoints,
        'durationMinutes' => $set->durationMinutes,
    ],
    $sets,
);

$matchEditPayloadAttr = htmlspecialchars(
    json_encode(
        [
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
        ],
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
    ),
    ENT_QUOTES,
    'UTF-8'
);
?>

<main class="app-shell matches-page matches-page--p2" id="main-content" aria-label="Match video and details">
    <nav class="matches-breadcrumb" aria-label="Breadcrumb">
        <a href="<?= htmlspecialchars($routePrefix . '/matches?match=' . $match->id, ENT_QUOTES, 'UTF-8') ?>">Matches</a>
        <span aria-hidden="true">/</span>
        <span>vs <?= htmlspecialchars($match->opponentName, ENT_QUOTES, 'UTF-8') ?></span>
    </nav>

    <section class="matches-detail-header" aria-labelledby="match-detail-heading">
        <div class="matches-detail-header__body">
            <div class="matches-header__badges">
                <span class="matches-badge <?= htmlspecialchars($statusBadgeClass, ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars(ucfirst($match->status), ENT_QUOTES, 'UTF-8') ?>
                </span>
                <span class="matches-pill"><?= $match->isHome ? 'HOME' : 'AWAY' ?></span>
                <span class="matches-mono-tag"><?= htmlspecialchars($match->season, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <h1 id="match-detail-heading" class="matches-detail-header__title">
                <?= htmlspecialchars($resolvedClubName, ENT_QUOTES, 'UTF-8') ?>
                vs <?= htmlspecialchars($match->opponentName, ENT_QUOTES, 'UTF-8') ?>
            </h1>
            <p class="matches-header__desc">
                <?= htmlspecialchars($match->competition, ENT_QUOTES, 'UTF-8') ?>
                · <?= htmlspecialchars($match->matchDate->format('Y-m-d H:i'), ENT_QUOTES, 'UTF-8') ?>
                <?php if ($match->location !== null && $match->location !== ''): ?>
                    · <?= htmlspecialchars($match->location, ENT_QUOTES, 'UTF-8') ?>
                <?php endif; ?>
            </p>
        </div>

        <div class="matches-detail-header__side">
            <div class="matches-header__stats">
                <div class="matches-mini-stat">
                    <span class="matches-mini-stat__label">Sets</span>
                    <strong class="matches-mini-stat__value"><?= htmlspecialchars($match->scoreLabel(), ENT_QUOTES, 'UTF-8') ?></strong>
                </div>
                <div class="matches-mini-stat">
                    <span class="matches-mini-stat__label">Videos</span>
                    <strong class="matches-mini-stat__value"><?= count($videos) ?></strong>
                </div>
            </div>

            <div class="matches-header__actions">
                <?php if ($canManageMatches): ?>
                    <button
                        type="button"
                        class="match-control-btn"
                        data-open-edit-match
                        data-match-payload="<?= $matchEditPayloadAttr ?>"
                    >
                        Edit Match &amp; Sets
                    </button>
                <?php endif; ?>
                <?php if ($canCreateAnalysis): ?>
                    <a class="matches-btn matches-btn--primary matches-btn--sm" href="<?= htmlspecialchars($routePrefix . '/analytics/' . $match->id . '/studio', ENT_QUOTES, 'UTF-8') ?>">
                        Analysis Studio
                    </a>
                <?php endif; ?>
                <a class="match-control-btn" href="<?= htmlspecialchars($routePrefix . '/analytics/' . $match->id . '/report', ENT_QUOTES, 'UTF-8') ?>">
                    View Analysis
                </a>
                <?php if ($canManageMatches): ?>
                    <form
                        method="POST"
                        action="<?= htmlspecialchars($routePrefix . '/matches/' . $match->id . '/delete', ENT_QUOTES, 'UTF-8') ?>"
                        data-confirm-delete="Delete this match along with all linked videos, events, and statistics?"
                    >
                        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($deleteMatchCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="match-delete-btn">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 6h18"/>
                                <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/>
                                <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                            </svg>
                            <span>Delete Match</span>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </section>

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

    <section class="matches-card matches-card--p2" aria-labelledby="match-sets-heading">
        <header class="matches-card__header">
            <div>
                <h2 id="match-sets-heading" class="matches-card__title">Set Breakdown</h2>
                <p class="matches-card__subtitle">Official set-by-set scoring stored in PostgreSQL</p>
            </div>
            <?php if ($canManageMatches && $sets === []): ?>
                <button
                    type="button"
                    class="match-control-btn"
                    data-open-edit-match
                    data-match-payload="<?= $matchEditPayloadAttr ?>"
                >
                    Add Set Scores
                </button>
            <?php endif; ?>
        </header>

        <?php if ($sets === []): ?>
            <p class="matches-player-sets__empty">No set scores have been recorded for this fixture yet.</p>
        <?php else: ?>
            <div class="match-sets-strip">
                <?php foreach ($sets as $set): ?>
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

        <?php if ($match->notes !== null && $match->notes !== ''): ?>
            <p class="match-notes"><?= htmlspecialchars($match->notes, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
    </section>

    <div class="match-video-layout<?= $canManageVideos ? '' : ' match-video-layout--single' ?>">
        <section class="matches-card matches-card--p2" aria-labelledby="video-player-heading" data-video-player-section>
            <header class="matches-card__header">
                <div>
                    <span class="matches-player-pane__eyebrow">YOUTUBE MATCH PLAYER</span>
                    <h2 id="video-player-heading" class="matches-card__title">YouTube Unlisted Match Player</h2>
                    <p class="matches-card__subtitle">
                        Privacy-enhanced embed via <code>youtube-nocookie.com</code>
                    </p>
                </div>
                <?php if ($activeVideo !== null): ?>
                    <a
                        class="match-control-btn"
                        href="<?= htmlspecialchars($activeVideo->youtubeUrl, ENT_QUOTES, 'UTF-8') ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                        data-active-video-external
                    >
                        Open on YouTube
                    </a>
                <?php endif; ?>
            </header>

            <?php if ($activeVideo === null || $activeEmbedUrl === null): ?>
                <div class="video-empty-stage">
                    <span class="video-empty-stage__play" aria-hidden="true">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polygon points="6 3 20 12 6 21 6 3"/>
                        </svg>
                    </span>
                    <p class="video-empty-stage__title">No YouTube Unlisted video linked yet</p>
                    <p class="video-empty-stage__sub">
                        <?= $canManageVideos ? 'Use the "Link YouTube Unlisted Video" form to attach the match recording.' : 'A recording will appear here once linked by club staff.' ?>
                    </p>
                </div>
            <?php else: ?>
                <?php if (count($videos) > 1): ?>
                    <div class="video-angle-tabs" role="tablist" aria-label="Camera angles">
                        <?php foreach ($videos as $videoItem): ?>
                            <?php $isActive = $videoItem->id === $activeVideo->id; ?>
                            <a
                                href="<?= htmlspecialchars($routePrefix . '/matches/' . $match->id . '?video=' . $videoItem->id, ENT_QUOTES, 'UTF-8') ?>"
                                class="video-angle-tab<?= $isActive ? ' is-active' : '' ?>"
                                role="tab"
                                aria-selected="<?= $isActive ? 'true' : 'false' ?>"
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
                </div>
            <?php endif; ?>

            <?php if ($videos !== []): ?>
                <div class="video-list-block">
                    <h3 class="video-list-block__heading">Linked Recordings (<?= count($videos) ?>)</h3>
                    <ul class="video-list">
                        <?php foreach ($videos as $videoItem): ?>
                            <li class="video-list__item">
                                <div class="video-list__info">
                                    <a
                                        class="video-list__title"
                                        href="<?= htmlspecialchars($routePrefix . '/matches/' . $match->id . '?video=' . $videoItem->id, ENT_QUOTES, 'UTF-8') ?>"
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
                                        action="<?= htmlspecialchars($routePrefix . '/matches/' . $match->id . '/videos/' . $videoItem->id . '/delete', ENT_QUOTES, 'UTF-8') ?>"
                                        data-confirm-delete="Remove this YouTube video link from the match?"
                                    >
                                        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($deleteVideoCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <button type="submit" class="match-delete-btn">Remove</button>
                                    </form>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </section>

        <?php if ($canManageVideos): ?>
            <section class="matches-card matches-card--p2" aria-labelledby="add-video-heading">
                <header class="matches-card__header">
                    <div>
                        <h2 id="add-video-heading" class="matches-card__title">Link YouTube Unlisted Video</h2>
                        <p class="matches-card__subtitle">
                            Paste an Unlisted YouTube link (<code>watch?v=</code>, <code>youtu.be/</code>, <code>embed/</code>, or <code>shorts/</code>).
                        </p>
                    </div>
                </header>

                <form
                    class="matches-form"
                    method="POST"
                    action="<?= htmlspecialchars($routePrefix . '/matches/' . $match->id . '/videos', ENT_QUOTES, 'UTF-8') ?>"
                >
                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($addVideoCsrfToken, ENT_QUOTES, 'UTF-8') ?>">

                    <div class="matches-field">
                        <label for="video-title">Recording Title *</label>
                        <input
                            id="video-title"
                            type="text"
                            name="title"
                            required
                            maxlength="200"
                            placeholder="e.g. Behind-Court Tactical Feed"
                            value="<?= htmlspecialchars((string) ($formValues['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <?php if (!empty($formErrors['title'])): ?>
                            <span class="matches-field__error"><?= htmlspecialchars($formErrors['title'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="matches-field">
                        <label for="video-youtube-url">YouTube Unlisted URL *</label>
                        <input
                            id="video-youtube-url"
                            type="url"
                            name="youtube_url"
                            required
                            maxlength="255"
                            placeholder="https://www.youtube.com/watch?v=dQw4w9WgXcQ"
                            value="<?= htmlspecialchars((string) ($formValues['youtube_url'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <?php if (!empty($formErrors['youtube_url'])): ?>
                            <span class="matches-field__error"><?= htmlspecialchars($formErrors['youtube_url'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="matches-field">
                        <label for="video-camera-angle">Camera Angle *</label>
                        <?php $selectedAngle = (string) ($formValues['camera_angle'] ?? 'main'); ?>
                        <select id="video-camera-angle" name="camera_angle">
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

                    <div class="matches-field">
                        <label for="video-duration-seconds">Duration in seconds (optional)</label>
                        <input
                            id="video-duration-seconds"
                            type="number"
                            name="duration_seconds"
                            min="1"
                            max="43200"
                            placeholder="e.g. 5400"
                            value="<?= htmlspecialchars((string) ($formValues['duration_seconds'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <?php if (!empty($formErrors['duration_seconds'])): ?>
                            <span class="matches-field__error"><?= htmlspecialchars($formErrors['duration_seconds'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="matches-form__footer">
                        <button type="submit" class="matches-btn matches-btn--primary">Link YouTube Video</button>
                    </div>
                </form>
            </section>
        <?php endif; ?>
    </div>

    <?php if ($canManageMatches): ?>
        <?php
        $editReturnTo = 'detail';
        $editInitialMatch = $match;
        $editInitialSets = $sets;
        require dirname(__DIR__) . '/partials/match-edit-modal.html.php';
        ?>
    <?php endif; ?>
</main>
