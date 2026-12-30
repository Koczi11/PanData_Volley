<?php

use App\Model\ClubPlayer;
use App\Model\MatchEntity;
use App\Model\MatchEvent;
use App\Model\MatchSet;
use App\Model\MatchVideo;
use App\Model\PlayerMatchStat;

/** @var array<string, mixed> $reportData */
/** @var string $routePrefix */
/** @var bool $canCreateAnalysis */
/** @var ?string $clubName */

/** @var MatchEntity $match */
$match = $reportData['match'];
/** @var list<MatchSet> $sets */
$sets = $reportData['sets'];
/** @var list<MatchVideo> $videos */
$videos = $reportData['videos'];
/** @var list<MatchEvent> $events */
$events = $reportData['events'];
/** @var list<PlayerMatchStat> $playerStats */
$playerStats = $reportData['playerStats'];
/** @var list<array<string, mixed>> $setterDistribution */
$setterDistribution = $reportData['setterDistribution'];
/** @var list<ClubPlayer> $players */
$players = $reportData['players'];
/** @var array<string, int|float> $teamKpis */
$teamKpis = $reportData['teamKpis'];

$firstVideo = $videos[0] ?? null;
$resolvedClubName = (string) ($clubName ?? 'Club');
$netEff = (float) $teamKpis['attackNetEfficiencyPct'];
$tr = isset($t) && is_callable($t) ? $t : static fn (string $k, array $p = []): string => $k;
?>

<main class="app-shell report-page--p2" id="main-content" aria-label="<?= htmlspecialchars($tr('report.mobile_title'), ENT_QUOTES, 'UTF-8') ?>">
    <!-- 1. Match Header Card -->
    <section class="report-header" aria-labelledby="report-heading">
        <div class="report-header__info">
            <div class="report-header__badges">
                <span class="studio-tag"><?= $match->isHome ? 'HOME' : 'AWAY' ?></span>
                <span class="studio-tag"><?= htmlspecialchars($match->season, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <h1 id="report-heading" class="report-header__title">
                <?= htmlspecialchars($resolvedClubName, ENT_QUOTES, 'UTF-8') ?>
                vs <?= htmlspecialchars($match->opponentName, ENT_QUOTES, 'UTF-8') ?>
            </h1>
            <p class="report-header__meta">
                <?= htmlspecialchars($match->competition, ENT_QUOTES, 'UTF-8') ?>
                · <?= htmlspecialchars($match->matchDate->format('Y-m-d H:i'), ENT_QUOTES, 'UTF-8') ?>
                <?php if ($match->location !== null && $match->location !== ''): ?>
                    · <?= htmlspecialchars($match->location, ENT_QUOTES, 'UTF-8') ?>
                <?php endif; ?>
            </p>
        </div>

        <div class="report-header__right">
            <div class="report-final-sets">
                <span class="report-final-sets__label">FINAL SETS</span>
                <strong class="report-final-sets__value"><?= htmlspecialchars($match->scoreLabel(), ENT_QUOTES, 'UTF-8') ?></strong>
            </div>

            <div class="report-header__actions<?= $canCreateAnalysis ? '' : ' report-header__actions--single' ?>">
                <a class="report-btn report-btn--primary report-btn--pdf" href="<?= htmlspecialchars($routePrefix . '/analytics/' . $match->id . '/report/pdf', ENT_QUOTES, 'UTF-8') ?>">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="12" y1="18" x2="12" y2="12"/>
                        <polyline points="9 15 12 18 15 15"/>
                    </svg>
                    <span><?= htmlspecialchars($tr('report.download_pdf'), ENT_QUOTES, 'UTF-8') ?></span>
                </a>
                <?php if ($canCreateAnalysis): ?>
                    <a class="report-btn report-btn--control" href="<?= htmlspecialchars($routePrefix . '/analytics/' . $match->id . '/studio', ENT_QUOTES, 'UTF-8') ?>">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="4" y1="21" x2="4" y2="14"/>
                            <line x1="4" y1="10" x2="4" y2="3"/>
                            <line x1="12" y1="21" x2="12" y2="12"/>
                            <line x1="12" y1="8" x2="12" y2="3"/>
                            <line x1="20" y1="21" x2="20" y2="16"/>
                            <line x1="20" y1="12" x2="20" y2="3"/>
                            <line x1="1" y1="14" x2="7" y2="14"/>
                            <line x1="9" y1="8" x2="15" y2="8"/>
                            <line x1="17" y1="16" x2="23" y2="16"/>
                        </svg>
                        <span><?= htmlspecialchars($tr('report.open_studio'), ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                <?php endif; ?>
                <a class="report-btn report-btn--control" href="<?= htmlspecialchars($routePrefix . '/matches/' . $match->id, ENT_QUOTES, 'UTF-8') ?>">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polygon points="6 3 20 12 6 21 6 3"/>
                    </svg>
                    <span><?= htmlspecialchars($tr('report.watch_video'), ENT_QUOTES, 'UTF-8') ?></span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Set-by-Set Scoreboard -->
    <?php if ($sets !== []): ?>
        <section class="report-card" aria-labelledby="report-sets-heading">
            <h2 id="report-sets-heading" class="report-card__title">Set-by-Set Scoreboard</h2>
            <div class="report-sets-grid">
                <?php foreach ($sets as $set): ?>
                    <div class="report-set-box<?= $set->isClubWin() ? ' report-set-box--win' : '' ?>">
                        <span class="report-set-box__label">SET <?= (int) $set->setNumber ?></span>
                        <strong class="report-set-box__score"><?= htmlspecialchars($set->scoreLabel(), ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- 3. 6-Metric KPI Grid -->
    <section class="report-kpi-grid" aria-label="Team summary KPIs">
        <article class="report-kpi-card">
            <span class="report-kpi-card__label">Reception % Pos</span>
            <strong class="report-kpi-card__value"><?= htmlspecialchars(number_format((float) $teamKpis['receptionPositivePct'], 1), ENT_QUOTES, 'UTF-8') ?>%</strong>
            <span class="report-kpi-card__sub"><?= htmlspecialchars((string) $teamKpis['receptionPositive'], ENT_QUOTES, 'UTF-8') ?> / <?= htmlspecialchars((string) $teamKpis['receptionsTotal'], ENT_QUOTES, 'UTF-8') ?></span>
        </article>
        <article class="report-kpi-card">
            <span class="report-kpi-card__label">Reception % Perf</span>
            <strong class="report-kpi-card__value"><?= htmlspecialchars(number_format((float) $teamKpis['receptionPerfectPct'], 1), ENT_QUOTES, 'UTF-8') ?>%</strong>
            <span class="report-kpi-card__sub"><?= htmlspecialchars((string) $teamKpis['receptionPerfect'], ENT_QUOTES, 'UTF-8') ?> perfect</span>
        </article>
        <article class="report-kpi-card">
            <span class="report-kpi-card__label">Attack % Kill</span>
            <strong class="report-kpi-card__value"><?= htmlspecialchars(number_format((float) $teamKpis['attackKillPct'], 1), ENT_QUOTES, 'UTF-8') ?>%</strong>
            <span class="report-kpi-card__sub"><?= htmlspecialchars((string) $teamKpis['attackKills'], ENT_QUOTES, 'UTF-8') ?> / <?= htmlspecialchars((string) $teamKpis['attacksTotal'], ENT_QUOTES, 'UTF-8') ?></span>
        </article>
        <article class="report-kpi-card">
            <span class="report-kpi-card__label">Attack % Net Eff</span>
            <strong class="report-kpi-card__value<?= $netEff < 0 ? ' report-kpi-card__value--negative' : '' ?>"><?= htmlspecialchars(number_format($netEff, 1), ENT_QUOTES, 'UTF-8') ?>%</strong>
            <span class="report-kpi-card__sub">Err <?= htmlspecialchars((string) $teamKpis['attackErrors'], ENT_QUOTES, 'UTF-8') ?> · Blk <?= htmlspecialchars((string) $teamKpis['attackBlocked'], ENT_QUOTES, 'UTF-8') ?></span>
        </article>
        <article class="report-kpi-card">
            <span class="report-kpi-card__label">Service Aces</span>
            <strong class="report-kpi-card__value"><?= htmlspecialchars((string) $teamKpis['serveAces'], ENT_QUOTES, 'UTF-8') ?></strong>
            <span class="report-kpi-card__sub"><?= htmlspecialchars((string) $teamKpis['servesTotal'], ENT_QUOTES, 'UTF-8') ?> serves (<?= htmlspecialchars((string) $teamKpis['serveErrors'], ENT_QUOTES, 'UTF-8') ?> err)</span>
        </article>
        <article class="report-kpi-card">
            <span class="report-kpi-card__label">Blocks &amp; Digs</span>
            <strong class="report-kpi-card__value"><?= htmlspecialchars((string) $teamKpis['blocksKill'], ENT_QUOTES, 'UTF-8') ?> / <?= htmlspecialchars((string) $teamKpis['digs'], ENT_QUOTES, 'UTF-8') ?></strong>
            <span class="report-kpi-card__sub">Stuff blocks / Digs</span>
        </article>
    </section>

    <!-- 4. Full-Width Setter Distribution Breakdown -->
    <section class="report-card" aria-labelledby="setter-dist-heading">
        <header class="report-card__header">
            <h2 id="setter-dist-heading" class="report-card__title">Setter Distribution Breakdown</h2>
            <p class="report-card__subtitle">Share of sets and attack kill efficiency per offensive zone</p>
        </header>

        <div class="distribution-list">
            <?php foreach ($setterDistribution as $zone): ?>
                <div class="distribution-row">
                    <div class="distribution-row__top">
                        <span class="distribution-row__label"><?= htmlspecialchars((string) $zone['label'], ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="distribution-row__stats">
                            <?= htmlspecialchars((string) $zone['setsCount'], ENT_QUOTES, 'UTF-8') ?> set(s)
                            (<?= htmlspecialchars(number_format((float) $zone['sharePct'], 1), ENT_QUOTES, 'UTF-8') ?>%)
                            · Kill <?= htmlspecialchars(number_format((float) $zone['killPct'], 1), ENT_QUOTES, 'UTF-8') ?>%
                        </span>
                    </div>
                    <progress class="report-meter" max="100" value="<?= htmlspecialchars((string) $zone['sharePct'], ENT_QUOTES, 'UTF-8') ?>"></progress>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- 5. Full-Width Player Match Box Score (above Video Timeline per Figma) -->
    <section class="report-card" aria-labelledby="boxscore-heading">
        <header class="report-card__header">
            <h2 id="boxscore-heading" class="report-card__title">Player Match Box Score</h2>
            <p class="report-card__subtitle">Official per-player match statistics</p>
        </header>

        <?php if ($playerStats === []): ?>
            <p class="matches-empty">No player box score statistics recorded yet.</p>
        <?php else: ?>
            <div class="report-table-wrap">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Player</th>
                            <th>Pos</th>
                            <th class="is-num">Sets</th>
                            <th class="is-num">Pts</th>
                            <th class="is-num">Srv (Ace/Err)</th>
                            <th class="is-num">Rec (Pos%/Perf%)</th>
                            <th class="is-num">Att (Kill/Err/Blk)</th>
                            <th class="is-num">Att %</th>
                            <th class="is-num">Net Eff</th>
                            <th class="is-num">Blk</th>
                            <th class="is-num">Dig</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($playerStats as $stat): ?>
                            <?php $statNetEff = $stat->attackNetEfficiencyPct(); ?>
                            <tr>
                                <td class="report-cell-muted"><?= htmlspecialchars((string) ($stat->jerseyNumber ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><strong><?= htmlspecialchars($stat->playerNameSnapshot, ENT_QUOTES, 'UTF-8') ?></strong></td>
                                <td class="report-cell-muted"><?= htmlspecialchars($stat->positionLabel(), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="is-num"><?= htmlspecialchars((string) $stat->setsPlayed, ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="is-num"><strong><?= htmlspecialchars((string) $stat->pointsTotal, ENT_QUOTES, 'UTF-8') ?></strong></td>
                                <td class="is-num"><?= htmlspecialchars(sprintf('%d (%d/%d)', $stat->servesTotal, $stat->serveAces, $stat->serveErrors), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="is-num"><?= htmlspecialchars(sprintf('%d (%.1f%%/%.1f%%)', $stat->receptionsTotal, $stat->receptionPositivePct(), $stat->receptionPerfectPct()), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="is-num"><?= htmlspecialchars(sprintf('%d (%d/%d/%d)', $stat->attacksTotal, $stat->attackKills, $stat->attackErrors, $stat->attackBlocked), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="is-num"><?= htmlspecialchars(number_format($stat->attackKillPct(), 1) . '%', ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="is-num<?= $statNetEff < 0 ? ' report-val--negative' : '' ?>"><?= htmlspecialchars(number_format($statNetEff, 1) . '%', ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="is-num"><?= htmlspecialchars((string) $stat->blocksKill, ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="is-num"><?= htmlspecialchars((string) $stat->digs, ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <!-- 6. Full-Width Clickable Video Timeline -->
    <section class="report-card" aria-labelledby="report-video-heading">
        <header class="report-card__header">
            <h2 id="report-video-heading" class="report-card__title">Clickable Video Timeline</h2>
            <p class="report-card__subtitle">Click any event timestamp to seek the embedded player (-2s)</p>
        </header>

        <?php if ($firstVideo !== null): ?>
            <div class="video-stage">
                <iframe
                    id="report-yt-iframe"
                    src="<?= htmlspecialchars($firstVideo->embedUrl(), ENT_QUOTES, 'UTF-8') ?>"
                    title="<?= htmlspecialchars($firstVideo->title, ENT_QUOTES, 'UTF-8') ?>"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share; fullscreen"
                    referrerpolicy="strict-origin-when-cross-origin"
                    allowfullscreen
                ></iframe>
            </div>
        <?php else: ?>
            <div class="video-empty-stage">
                <span class="video-empty-stage__play" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polygon points="6 3 20 12 6 21 6 3"/>
                    </svg>
                </span>
                <p class="video-empty-stage__title">No YouTube recording linked yet</p>
                <p class="video-empty-stage__sub">Attach a video in Matches to enable interactive timeline playback.</p>
            </div>
        <?php endif; ?>

        <div
            class="report-timeline-filters"
            data-report-timeline-root
            data-match-id="<?= htmlspecialchars((string) $match->id, ENT_QUOTES, 'UTF-8') ?>"
            data-opponent-name="<?= htmlspecialchars($match->opponentName, ENT_QUOTES, 'UTF-8') ?>"
            data-club-name="<?= htmlspecialchars($resolvedClubName, ENT_QUOTES, 'UTF-8') ?>"
        >
            <div class="report-filter-field">
                <label class="report-filter-label" for="report-filter-set">Set</label>
                <select id="report-filter-set" class="analytics-select" data-report-filter-set>
                    <option value="">All sets</option>
                    <?php for ($s = 1; $s <= 5; $s++): ?>
                        <option value="<?= $s ?>">Set <?= $s ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="report-filter-field">
                <label class="report-filter-label" for="report-filter-skill">Skill</label>
                <select id="report-filter-skill" class="analytics-select" data-report-filter-skill>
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
            <div class="report-filter-field">
                <label class="report-filter-label" for="report-filter-player">Player</label>
                <select id="report-filter-player" class="analytics-select" data-report-filter-player>
                    <option value="">All players</option>
                    <?php foreach ($players as $player): ?>
                        <option value="<?= htmlspecialchars((string) $player->userId, ENT_QUOTES, 'UTF-8') ?>">
                            #<?= htmlspecialchars((string) ($player->jerseyNumber ?? '?'), ENT_QUOTES, 'UTF-8') ?>
                            <?= htmlspecialchars($player->fullName(), ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <ul class="timeline-list" data-report-timeline-list>
            <?php if ($events === []): ?>
                <li class="matches-empty">No rally events recorded for this match yet.</li>
            <?php else: ?>
                <?php foreach ($events as $event): ?>
                    <li class="timeline-item">
                        <div class="timeline-item__left">
                            <button
                                type="button"
                                class="timeline-seek-btn"
                                data-seek-sec="<?= htmlspecialchars((string) $event->videoTimestampSec, ENT_QUOTES, 'UTF-8') ?>"
                            >
                                <?= htmlspecialchars($event->formattedTimestamp(), ENT_QUOTES, 'UTF-8') ?>
                            </button>
                            <div class="timeline-item__body">
                                <strong class="timeline-item__title">
                                    S<?= htmlspecialchars((string) $event->setNumber, ENT_QUOTES, 'UTF-8') ?>
                                    R<?= htmlspecialchars((string) $event->rallyNumber, ENT_QUOTES, 'UTF-8') ?>
                                    · <?= htmlspecialchars(strtoupper($event->skill), ENT_QUOTES, 'UTF-8') ?>
                                    (<?= htmlspecialchars($event->evaluation, ENT_QUOTES, 'UTF-8') ?>)
                                </strong>
                                <span class="timeline-item__meta">
                                    <?= htmlspecialchars($event->teamSide === 'opponent' ? $match->opponentName : ($event->playerName ?? $resolvedClubName), ENT_QUOTES, 'UTF-8') ?>
                                    <?php if ($event->description !== null && $event->description !== ''): ?>
                                        · <?= htmlspecialchars($event->description, ENT_QUOTES, 'UTF-8') ?>
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>
                    </li>
                <?php endforeach; ?>
            <?php endif; ?>
        </ul>
    </section>
</main>
