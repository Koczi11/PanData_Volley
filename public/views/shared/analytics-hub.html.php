<?php
use App\Model\MatchSummary;

/** @var list<MatchSummary> $matchSummaries */
/** @var list<string> $seasons */
/** @var string $filterQuery */
/** @var string $filterSeason */
/** @var string $filterStatus */
/** @var string $routePrefix */
/** @var bool $canCreateAnalysis */
/** @var string $sectionTitle */
$tr = isset($t) && is_callable($t) ? $t : static fn (string $k, array $p = []): string => $k;
?>

<main class="app-shell analytics-hub-page" id="main-content" aria-label="<?= htmlspecialchars($sectionTitle, ENT_QUOTES, 'UTF-8') ?>">
    <section class="analytics-hub-card" aria-labelledby="analytics-hub-heading">
        <header class="analytics-hub-card__header">
            <h1 id="analytics-hub-heading" class="analytics-hub-card__title"><?= htmlspecialchars($tr('analytics.title'), ENT_QUOTES, 'UTF-8') ?></h1>
            <div class="analytics-hub-card__actions">
                <?php if ($canCreateAnalysis): ?>
                    <a class="analytics-btn analytics-btn--primary" href="<?= htmlspecialchars($routePrefix . '/matches#add-match', ENT_QUOTES, 'UTF-8') ?>">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14"/>
                            <path d="M12 5v14"/>
                        </svg>
                        <span><?= htmlspecialchars($tr('matches.add_match'), ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                <?php endif; ?>
                <a class="analytics-btn analytics-btn--control" href="<?= htmlspecialchars($routePrefix . '/matches', ENT_QUOTES, 'UTF-8') ?>">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="2" y="4" width="20" height="16" rx="2"/>
                        <polygon points="10 9 15 12 10 15 10 9"/>
                    </svg>
                    <span><?= htmlspecialchars($tr('matches.title'), ENT_QUOTES, 'UTF-8') ?></span>
                </a>
            </div>
        </header>

        <form
            class="analytics-filter-bar"
            method="GET"
            action="<?= htmlspecialchars($routePrefix . '/analytics', ENT_QUOTES, 'UTF-8') ?>"
            data-matches-filter-form
            data-api-url="/api/matches"
            data-view-mode="analytics"
            data-route-prefix="<?= htmlspecialchars($routePrefix, ENT_QUOTES, 'UTF-8') ?>"
        >
            <div class="analytics-filter-field analytics-filter-field--search">
                <label class="analytics-filter-label" for="analytics-filter-q"><?= htmlspecialchars($tr('matches.search_placeholder'), ENT_QUOTES, 'UTF-8') ?></label>
                <input
                    id="analytics-filter-q"
                    class="analytics-input"
                    type="search"
                    name="q"
                    placeholder="<?= htmlspecialchars($tr('matches.search_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                    value="<?= htmlspecialchars($filterQuery, ENT_QUOTES, 'UTF-8') ?>"
                    data-matches-q
                >
            </div>

            <div class="analytics-filter-field analytics-filter-field--season">
                <label class="analytics-filter-label" for="analytics-filter-season"><?= htmlspecialchars($tr('matches.season'), ENT_QUOTES, 'UTF-8') ?></label>
                <select id="analytics-filter-season" class="analytics-select" name="season" data-matches-season>
                    <option value=""><?= htmlspecialchars($tr('matches.all_seasons'), ENT_QUOTES, 'UTF-8') ?></option>
                    <?php foreach ($seasons as $seasonOption): ?>
                        <option value="<?= htmlspecialchars($seasonOption, ENT_QUOTES, 'UTF-8') ?>" <?= $filterSeason === $seasonOption ? 'selected' : '' ?>>
                            <?= htmlspecialchars($seasonOption, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="analytics-filter-field analytics-filter-field--status">
                <label class="analytics-filter-label" for="analytics-filter-status"><?= htmlspecialchars($tr('common.status'), ENT_QUOTES, 'UTF-8') ?></label>
                <select id="analytics-filter-status" class="analytics-select" name="status" data-matches-status>
                    <option value="all" <?= $filterStatus === 'all' ? 'selected' : '' ?>><?= htmlspecialchars($tr('matches.all_statuses'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="scheduled" <?= $filterStatus === 'scheduled' ? 'selected' : '' ?>><?= htmlspecialchars($tr('matches.status.scheduled'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="live" <?= $filterStatus === 'live' ? 'selected' : '' ?>><?= htmlspecialchars($tr('matches.status.live'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="finished" <?= $filterStatus === 'finished' ? 'selected' : '' ?>><?= htmlspecialchars($tr('matches.status.finished'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="cancelled" <?= $filterStatus === 'cancelled' ? 'selected' : '' ?>><?= htmlspecialchars($tr('matches.status.cancelled'), ENT_QUOTES, 'UTF-8') ?></option>
                </select>
            </div>

            <div class="analytics-filter-actions">
                <button type="submit" class="analytics-btn analytics-btn--control analytics-btn--filter"><?= htmlspecialchars($tr('common.filter'), ENT_QUOTES, 'UTF-8') ?></button>
                <a
                    href="<?= htmlspecialchars($routePrefix . '/analytics', ENT_QUOTES, 'UTF-8') ?>"
                    class="analytics-btn analytics-btn--control analytics-btn--filter"
                    data-matches-reset
                >
                    <?= htmlspecialchars($tr('common.reset'), ENT_QUOTES, 'UTF-8') ?>
                </a>
            </div>
        </form>

        <div class="matches-feedback" role="status" aria-live="polite" data-matches-feedback hidden></div>

        <div class="analytics-grid" data-matches-container>
            <?php if ($matchSummaries === []): ?>
                <div class="matches-empty analytics-empty">
                    <p><?= htmlspecialchars($tr('analytics.no_matches'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            <?php else: ?>
                <?php foreach ($matchSummaries as $summary): ?>
                    <?php
                    $match = $summary->match;
                    $isClubWin = $match->clubSetsWon > $match->opponentSetsWon;
                    ?>
                    <article class="analytics-match-card">
                        <div class="analytics-match-card__head">
                            <div class="analytics-match-card__info">
                                <h2 class="analytics-match-card__title">
                                    vs <?= htmlspecialchars($match->opponentName, ENT_QUOTES, 'UTF-8') ?>
                                </h2>
                                <p class="analytics-match-card__meta">
                                    <span><?= htmlspecialchars($match->competition, ENT_QUOTES, 'UTF-8') ?></span>
                                    ·
                                    <span class="analytics-match-card__date-full"><?= htmlspecialchars($match->matchDate->format('Y-m-d H:i'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="analytics-match-card__date-short"><?= htmlspecialchars($match->matchDate->format('Y-m-d'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php if ($match->location !== null && $match->location !== ''): ?>
                                        <span class="analytics-match-card__venue"> · <?= htmlspecialchars($match->location, ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <span
                                class="analytics-match-card__score<?= $isClubWin ? ' analytics-match-card__score--win' : '' ?>"
                                aria-label="<?= htmlspecialchars($tr('matches.score_aria'), ENT_QUOTES, 'UTF-8') ?>"
                            >
                                <?= htmlspecialchars($match->scoreLabel(), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>

                        <?php if ($summary->sets !== []): ?>
                            <div class="analytics-match-card__sets" aria-label="<?= htmlspecialchars($tr('matches.set_scores_aria'), ENT_QUOTES, 'UTF-8') ?>">
                                <?php foreach ($summary->sets as $set): ?>
                                    <span class="analytics-set-chip<?= $set->isClubWin() ? ' analytics-set-chip--win' : '' ?>">
                                        S<?= (int) $set->setNumber ?>: <?= htmlspecialchars($set->scoreLabel(), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="analytics-match-card__actions">
                            <?php if ($canCreateAnalysis): ?>
                                <a class="analytics-btn analytics-btn--primary analytics-btn--card" href="<?= htmlspecialchars($routePrefix . '/analytics/' . $match->id . '/studio', ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($tr('analytics.create_analysis'), ENT_QUOTES, 'UTF-8') ?></a>
                                <a class="analytics-btn analytics-btn--control analytics-btn--card" href="<?= htmlspecialchars($routePrefix . '/analytics/' . $match->id . '/report', ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($tr('analytics.view_analysis'), ENT_QUOTES, 'UTF-8') ?></a>
                                <a class="analytics-btn analytics-btn--control analytics-btn--card analytics-btn--desktop-only" href="<?= htmlspecialchars($routePrefix . '/matches/' . $match->id, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($tr('analytics.watch_video'), ENT_QUOTES, 'UTF-8') ?></a>
                            <?php else: ?>
                                <a class="analytics-btn analytics-btn--primary analytics-btn--card" href="<?= htmlspecialchars($routePrefix . '/analytics/' . $match->id . '/report', ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($tr('analytics.view_analysis'), ENT_QUOTES, 'UTF-8') ?></a>
                                <a class="analytics-btn analytics-btn--control analytics-btn--card" href="<?= htmlspecialchars($routePrefix . '/matches/' . $match->id, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($tr('analytics.watch_video'), ENT_QUOTES, 'UTF-8') ?></a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
</main>
