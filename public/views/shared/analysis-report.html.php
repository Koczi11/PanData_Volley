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
?>

<main class="app-shell matches-page studio-page" aria-label="Match telemetry report">
    <nav class="matches-breadcrumb" aria-label="Breadcrumb">
        <a href="<?= htmlspecialchars($routePrefix . '/analytics', ENT_QUOTES, 'UTF-8') ?>">Analytics</a>
        <span aria-hidden="true">/</span>
        <span>Report: vs <?= htmlspecialchars($match->opponentName, ENT_QUOTES, 'UTF-8') ?></span>
    </nav>

    <section class="matches-header" aria-labelledby="report-heading">
        <div>
            <div class="matches-header__badges">
                <span class="matches-badge matches-badge--success"><?= htmlspecialchars(ucfirst($match->status), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="matches-pill"><?= $match->isHome ? 'HOME' : 'AWAY' ?></span>
                <span class="matches-mono-tag"><?= htmlspecialchars($match->season, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <h1 id="report-heading" class="matches-header__title">
                <?= htmlspecialchars((string) ($clubName ?? 'Club'), ENT_QUOTES, 'UTF-8') ?>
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

        <div class="matches-header__stats">
            <div class="matches-mini-stat">
                <span class="matches-mini-stat__label">Final Sets</span>
                <strong class="matches-mini-stat__value"><?= htmlspecialchars($match->scoreLabel(), ENT_QUOTES, 'UTF-8') ?></strong>
            </div>
            <div class="matches-header__actions">
                <a class="matches-btn matches-btn--primary" href="<?= htmlspecialchars($routePrefix . '/analytics/' . $match->id . '/report/pdf', ENT_QUOTES, 'UTF-8') ?>">
                    <i class="fa-solid fa-file-pdf" aria-hidden="true"></i>
                    <span>Download PDF Statistics</span>
                </a>
                <?php if ($canCreateAnalysis): ?>
                    <a class="matches-btn matches-btn--secondary matches-btn--sm" href="<?= htmlspecialchars($routePrefix . '/analytics/' . $match->id . '/studio', ENT_QUOTES, 'UTF-8') ?>">
                        <i class="fa-solid fa-sliders" aria-hidden="true"></i>
                        <span>Open Studio</span>
                    </a>
                <?php endif; ?>
                <a class="matches-btn matches-btn--ghost matches-btn--sm" href="<?= htmlspecialchars($routePrefix . '/matches/' . $match->id, ENT_QUOTES, 'UTF-8') ?>">
                    <i class="fa-solid fa-play" aria-hidden="true"></i>
                    <span>Watch Video</span>
                </a>
            </div>
        </div>
    </section>

    <?php if ($sets !== []): ?>
        <section class="matches-card" aria-labelledby="report-sets-heading">
            <h2 id="report-sets-heading" class="matches-card__title">Set-by-Set Scoreboard</h2>
            <div class="match-sets-strip">
                <?php foreach ($sets as $set): ?>
                    <div class="match-set-box <?= $set->isClubWin() ? 'match-set-box--win' : '' ?>">
                        <span class="match-set-box__label">Set <?= htmlspecialchars((string) $set->setNumber, ENT_QUOTES, 'UTF-8') ?></span>
                        <strong class="match-set-box__score"><?= htmlspecialchars($set->scoreLabel(), ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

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
            <strong class="report-kpi-card__value"><?= htmlspecialchars(number_format((float) $teamKpis['attackNetEfficiencyPct'], 1), ENT_QUOTES, 'UTF-8') ?>%</strong>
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

    <div class="report-two-col">
        <section class="matches-card" aria-labelledby="setter-dist-heading">
            <header class="matches-card__header">
                <div>
                    <h2 id="setter-dist-heading" class="matches-card__title">Setter Distribution Breakdown</h2>
                    <p class="matches-card__subtitle">Share of sets and attack kill efficiency per offensive zone</p>
                </div>
            </header>

            <div class="distribution-list">
                <?php foreach ($setterDistribution as $zone): ?>
                    <div class="distribution-row">
                        <div class="distribution-row__top">
                            <span><?= htmlspecialchars((string) $zone['label'], ENT_QUOTES, 'UTF-8') ?></span>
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

        <section class="matches-card" aria-labelledby="report-video-heading">
            <header class="matches-card__header">
                <div>
                    <h2 id="report-video-heading" class="matches-card__title">Clickable Video Timeline</h2>
                    <p class="matches-card__subtitle">Click any event timestamp to seek the embedded player (-2s)</p>
                </div>
            </header>

            <?php if ($firstVideo !== null): ?>
                <div class="video-stage">
                    <iframe
                        id="report-yt-iframe"
                        src="<?= htmlspecialchars($firstVideo->embedUrl(), ENT_QUOTES, 'UTF-8') ?>"
                        title="<?= htmlspecialchars($firstVideo->title, ENT_QUOTES, 'UTF-8') ?>"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                        referrerpolicy="strict-origin-when-cross-origin"
                        allowfullscreen
                    ></iframe>
                </div>
            <?php else: ?>
                <p class="matches-empty">No YouTube recording linked to this match.</p>
            <?php endif; ?>

            <div class="timeline-filters" data-report-timeline-root data-match-id="<?= htmlspecialchars((string) $match->id, ENT_QUOTES, 'UTF-8') ?>" data-opponent-name="<?= htmlspecialchars($match->opponentName, ENT_QUOTES, 'UTF-8') ?>" data-club-name="<?= htmlspecialchars((string) ($clubName ?? 'Our Club'), ENT_QUOTES, 'UTF-8') ?>">
                <div class="matches-field">
                    <label for="report-filter-set">Set</label>
                    <select id="report-filter-set" data-report-filter-set>
                        <option value="">All sets</option>
                        <?php for ($s = 1; $s <= 5; $s++): ?>
                            <option value="<?= $s ?>">Set <?= $s ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="matches-field">
                    <label for="report-filter-skill">Skill</label>
                    <select id="report-filter-skill" data-report-filter-skill>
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
                    <label for="report-filter-player">Player</label>
                    <select id="report-filter-player" data-report-filter-player>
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
                                        <?= htmlspecialchars($event->teamSide === 'opponent' ? $match->opponentName : ($event->playerName ?? ($clubName ?? 'Club')), ENT_QUOTES, 'UTF-8') ?>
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
    </div>

    <section class="matches-card" aria-labelledby="boxscore-heading">
        <header class="matches-card__header">
            <div>
                <h2 id="boxscore-heading" class="matches-card__title">Player Match Box Score</h2>
                <p class="matches-card__subtitle">Official per-player statistics aggregated in PostgreSQL</p>
            </div>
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
                            <tr>
                                <td><?= htmlspecialchars((string) ($stat->jerseyNumber ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><strong><?= htmlspecialchars($stat->playerNameSnapshot, ENT_QUOTES, 'UTF-8') ?></strong></td>
                                <td><?= htmlspecialchars($stat->positionLabel(), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="is-num"><?= htmlspecialchars((string) $stat->setsPlayed, ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="is-num"><strong><?= htmlspecialchars((string) $stat->pointsTotal, ENT_QUOTES, 'UTF-8') ?></strong></td>
                                <td class="is-num"><?= htmlspecialchars(sprintf('%d (%d/%d)', $stat->servesTotal, $stat->serveAces, $stat->serveErrors), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="is-num"><?= htmlspecialchars(sprintf('%d (%.1f%%/%.1f%%)', $stat->receptionsTotal, $stat->receptionPositivePct(), $stat->receptionPerfectPct()), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="is-num"><?= htmlspecialchars(sprintf('%d (%d/%d/%d)', $stat->attacksTotal, $stat->attackKills, $stat->attackErrors, $stat->attackBlocked), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="is-num"><?= htmlspecialchars(number_format($stat->attackKillPct(), 1) . '%', ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="is-num"><?= htmlspecialchars(number_format($stat->attackNetEfficiencyPct(), 1) . '%', ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="is-num"><?= htmlspecialchars((string) $stat->blocksKill, ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="is-num"><?= htmlspecialchars((string) $stat->digs, ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>
