<?php
use App\Model\MatchSummary;

/** @var list<MatchSummary> $matchSummaries */
/** @var list<string> $seasons */
/** @var string $filterQuery */
/** @var string $filterSeason */
/** @var string $filterStatus */
/** @var string $routePrefix */
/** @var bool $canManageVideos */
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

    <section class="matches-card" aria-labelledby="matches-directory-heading">
        <header class="matches-card__header">
            <div>
                <h2 id="matches-directory-heading" class="matches-card__title">Club Fixtures &amp; Video Archive</h2>
                <p class="matches-card__subtitle" data-matches-subtitle>
                    Showing <?= htmlspecialchars((string) count($matchSummaries), ENT_QUOTES, 'UTF-8') ?> match(es) for <?= htmlspecialchars((string) ($clubName ?? 'your club'), ENT_QUOTES, 'UTF-8') ?>
                </p>
            </div>
            <a class="matches-btn matches-btn--ghost matches-btn--sm" href="<?= htmlspecialchars($routePrefix . '/analytics', ENT_QUOTES, 'UTF-8') ?>">
                <i class="fa-solid fa-chart-line" aria-hidden="true"></i>
                <span>Open Analytics Hub</span>
            </a>
        </header>

        <form
            class="matches-filter-bar"
            method="GET"
            action="<?= htmlspecialchars($routePrefix . '/matches', ENT_QUOTES, 'UTF-8') ?>"
            data-matches-filter-form
            data-api-url="/api/matches"
            data-view-mode="matches"
            data-route-prefix="<?= htmlspecialchars($routePrefix, ENT_QUOTES, 'UTF-8') ?>"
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

                        <div class="match-card__footer">
                            <div class="match-card__counts">
                                <span class="matches-mono-tag">
                                    <i class="fa-brands fa-youtube" aria-hidden="true"></i>
                                    <?= htmlspecialchars((string) $summary->videosCount, ENT_QUOTES, 'UTF-8') ?> video(s)
                                </span>
                                <span class="matches-mono-tag">
                                    <?= htmlspecialchars((string) $summary->eventsCount, ENT_QUOTES, 'UTF-8') ?> event(s)
                                </span>
                            </div>
                            <a class="matches-btn matches-btn--primary matches-btn--sm" href="<?= htmlspecialchars($routePrefix . '/matches/' . $match->id, ENT_QUOTES, 'UTF-8') ?>">
                                <i class="fa-solid fa-play" aria-hidden="true"></i>
                                <span><?= $canManageVideos ? 'Watch &amp; Manage' : 'Watch Match' ?></span>
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
</main>
