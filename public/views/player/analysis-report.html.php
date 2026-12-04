<?php

use App\Model\ClubPlayer;
use App\Model\MatchEntity;
use App\Model\MatchEvent;
use App\Model\MatchSet;
use App\Model\MatchVideo;
use App\Model\PlayerMatchStat;
use App\Model\User;

/** @var array<string, mixed> $reportData */
/** @var string $routePrefix */
/** @var User $currentUser */
/** @var ?string $clubName */

/** @var MatchEntity $match */
$match = $reportData['match'];
/** @var list<MatchSet> $sets */
$sets = $reportData['sets'];
/** @var list<MatchVideo> $videos */
$videos = $reportData['videos'];
/** @var array{player: ?ClubPlayer, matchStat: ?PlayerMatchStat, seasonStats: ?array<string, mixed>, events: list<MatchEvent>} $playerCard */
$playerCard = $reportData['playerCard'];

$player = $playerCard['player'];
$matchStat = $playerCard['matchStat'];
$seasonStats = $playerCard['seasonStats'];
$playerEvents = $playerCard['events'];
$firstVideo = $videos[0] ?? null;
?>

<main class="app-shell matches-page studio-page" aria-label="Personal Player Card">
    <nav class="matches-breadcrumb" aria-label="Breadcrumb">
        <a href="<?= htmlspecialchars($routePrefix . '/analytics', ENT_QUOTES, 'UTF-8') ?>">Analytics</a>
        <span aria-hidden="true">/</span>
        <span>Player Card: vs <?= htmlspecialchars($match->opponentName, ENT_QUOTES, 'UTF-8') ?></span>
    </nav>

    <section class="matches-header" aria-labelledby="player-card-heading">
        <div class="player-hero">
            <div class="player-jersey-badge">
                <span class="player-jersey-badge__num">#<?= htmlspecialchars((string) ($player?->jerseyNumber ?? '—'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="player-jersey-badge__pos"><?= htmlspecialchars($player?->positionShort() ?? 'PL', ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div>
                <div class="matches-header__badges">
                    <span class="matches-badge matches-badge--action">Personal Player Card</span>
                    <span class="matches-mono-tag"><?= htmlspecialchars($match->season, ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="matches-pill">Final <?= htmlspecialchars($match->scoreLabel(), ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <h1 id="player-card-heading" class="matches-header__title">
                    <?= htmlspecialchars($player?->fullName() ?? $currentUser->fullName(), ENT_QUOTES, 'UTF-8') ?>
                </h1>
                <p class="matches-header__desc">
                    <?= htmlspecialchars((string) ($clubName ?? 'Club'), ENT_QUOTES, 'UTF-8') ?>
                    vs <?= htmlspecialchars($match->opponentName, ENT_QUOTES, 'UTF-8') ?>
                    · <?= htmlspecialchars($match->competition, ENT_QUOTES, 'UTF-8') ?>
                    · <?= htmlspecialchars($match->matchDate->format('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>
                </p>
                <?php if ($player !== null): ?>
                    <div class="player-bio-grid">
                        <span class="matches-mono-tag">Position: <?= htmlspecialchars($player->positionLabel(), ENT_QUOTES, 'UTF-8') ?></span>
                        <?php if ($player->heightCm !== null): ?>
                            <span class="matches-mono-tag">Height: <?= htmlspecialchars((string) $player->heightCm, ENT_QUOTES, 'UTF-8') ?> cm</span>
                        <?php endif; ?>
                        <?php if ($player->reachAttackCm !== null): ?>
                            <span class="matches-mono-tag">Attack Reach: <?= htmlspecialchars((string) $player->reachAttackCm, ENT_QUOTES, 'UTF-8') ?> cm</span>
                        <?php endif; ?>
                        <?php if ($player->reachBlockCm !== null): ?>
                            <span class="matches-mono-tag">Block Reach: <?= htmlspecialchars((string) $player->reachBlockCm, ENT_QUOTES, 'UTF-8') ?> cm</span>
                        <?php endif; ?>
                        <span class="matches-mono-tag">Hand: <?= htmlspecialchars(ucfirst($player->dominantHand), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="matches-header__actions">
            <a class="matches-btn matches-btn--primary" href="<?= htmlspecialchars($routePrefix . '/analytics/' . $match->id . '/report/pdf', ENT_QUOTES, 'UTF-8') ?>">
                <i class="fa-solid fa-file-pdf" aria-hidden="true"></i>
                <span>Download My PDF Stats</span>
            </a>
            <a class="matches-btn matches-btn--ghost matches-btn--sm" href="<?= htmlspecialchars($routePrefix . '/matches/' . $match->id, ENT_QUOTES, 'UTF-8') ?>">
                <i class="fa-solid fa-play" aria-hidden="true"></i>
                <span>Watch Full Match</span>
            </a>
        </div>
    </section>

    <section class="report-kpi-grid" aria-label="Match personal KPIs">
        <article class="report-kpi-card">
            <span class="report-kpi-card__label">Total Points</span>
            <strong class="report-kpi-card__value"><?= htmlspecialchars((string) ($matchStat?->pointsTotal ?? 0), ENT_QUOTES, 'UTF-8') ?></strong>
            <span class="report-kpi-card__sub"><?= htmlspecialchars((string) ($matchStat?->setsPlayed ?? 0), ENT_QUOTES, 'UTF-8') ?> sets played</span>
        </article>
        <article class="report-kpi-card">
            <span class="report-kpi-card__label">Attacks</span>
            <strong class="report-kpi-card__value"><?= htmlspecialchars((string) ($matchStat?->attackKills ?? 0), ENT_QUOTES, 'UTF-8') ?> / <?= htmlspecialchars((string) ($matchStat?->attacksTotal ?? 0), ENT_QUOTES, 'UTF-8') ?></strong>
            <span class="report-kpi-card__sub">Kill <?= htmlspecialchars(number_format($matchStat?->attackKillPct() ?? 0.0, 1), ENT_QUOTES, 'UTF-8') ?>% · Net <?= htmlspecialchars(number_format($matchStat?->attackNetEfficiencyPct() ?? 0.0, 1), ENT_QUOTES, 'UTF-8') ?>%</span>
        </article>
        <article class="report-kpi-card">
            <span class="report-kpi-card__label">Reception</span>
            <strong class="report-kpi-card__value"><?= htmlspecialchars(number_format($matchStat?->receptionPositivePct() ?? 0.0, 1), ENT_QUOTES, 'UTF-8') ?>%</strong>
            <span class="report-kpi-card__sub">Perf <?= htmlspecialchars(number_format($matchStat?->receptionPerfectPct() ?? 0.0, 1), ENT_QUOTES, 'UTF-8') ?>% (<?= htmlspecialchars((string) ($matchStat?->receptionsTotal ?? 0), ENT_QUOTES, 'UTF-8') ?> total)</span>
        </article>
        <article class="report-kpi-card">
            <span class="report-kpi-card__label">Serves</span>
            <strong class="report-kpi-card__value"><?= htmlspecialchars((string) ($matchStat?->serveAces ?? 0), ENT_QUOTES, 'UTF-8') ?> Ace(s)</strong>
            <span class="report-kpi-card__sub"><?= htmlspecialchars((string) ($matchStat?->servesTotal ?? 0), ENT_QUOTES, 'UTF-8') ?> total · <?= htmlspecialchars((string) ($matchStat?->serveErrors ?? 0), ENT_QUOTES, 'UTF-8') ?> err</span>
        </article>
        <article class="report-kpi-card">
            <span class="report-kpi-card__label">Stuff Blocks</span>
            <strong class="report-kpi-card__value"><?= htmlspecialchars((string) ($matchStat?->blocksKill ?? 0), ENT_QUOTES, 'UTF-8') ?></strong>
            <span class="report-kpi-card__sub">Direct block points</span>
        </article>
        <article class="report-kpi-card">
            <span class="report-kpi-card__label">Digs</span>
            <strong class="report-kpi-card__value"><?= htmlspecialchars((string) ($matchStat?->digs ?? 0), ENT_QUOTES, 'UTF-8') ?></strong>
            <span class="report-kpi-card__sub">Defensive saves</span>
        </article>
    </section>

    <div class="report-two-col">
        <section class="matches-card" aria-labelledby="season-comp-heading">
            <header class="matches-card__header">
                <div>
                    <h2 id="season-comp-heading" class="matches-card__title">Match vs Season Comparison</h2>
                    <p class="matches-card__subtitle">Season <?= htmlspecialchars($match->season, ENT_QUOTES, 'UTF-8') ?> totals from PostgreSQL <code>v_player_season_stats</code></p>
                </div>
            </header>

            <div class="report-table-wrap">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Metric</th>
                            <th class="is-num">This Match</th>
                            <th class="is-num">Season Total</th>
                            <th class="is-num">Season Avg / Match</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $matchesPlayed = max(1, (int) ($seasonStats['matches_played'] ?? 0));
                        $rows = [
                            ['Points', $matchStat?->pointsTotal ?? 0, (int) ($seasonStats['points_total'] ?? 0)],
                            ['Service Aces', $matchStat?->serveAces ?? 0, (int) ($seasonStats['serve_aces'] ?? 0)],
                            ['Attack Kills', $matchStat?->attackKills ?? 0, (int) ($seasonStats['attack_kills'] ?? 0)],
                            ['Stuff Blocks', $matchStat?->blocksKill ?? 0, (int) ($seasonStats['blocks_kill'] ?? 0)],
                            ['Digs', $matchStat?->digs ?? 0, (int) ($seasonStats['digs'] ?? 0)],
                        ];
                        ?>
                        <?php foreach ($rows as [$label, $matchVal, $seasonTotal]): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></strong></td>
                                <td class="is-num"><?= htmlspecialchars((string) $matchVal, ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="is-num"><?= htmlspecialchars((string) $seasonTotal, ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="is-num"><?= htmlspecialchars($seasonStats !== null ? number_format($seasonTotal / $matchesPlayed, 1) : '—', ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr>
                            <td><strong>Positive Reception %</strong></td>
                            <td class="is-num"><?= htmlspecialchars(number_format($matchStat?->receptionPositivePct() ?? 0.0, 1) . '%', ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="is-num" colspan="2"><?= htmlspecialchars($seasonStats !== null ? number_format((float) $seasonStats['positive_reception_pct'], 1) . '% season' : '—', ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                        <tr>
                            <td><strong>Attack Efficiency %</strong></td>
                            <td class="is-num"><?= htmlspecialchars(number_format($matchStat?->attackKillPct() ?? 0.0, 1) . '%', ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="is-num" colspan="2"><?= htmlspecialchars($seasonStats !== null ? number_format((float) $seasonStats['attack_efficiency_pct'], 1) . '% season' : '—', ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="matches-card" aria-labelledby="player-clips-heading">
            <header class="matches-card__header">
                <div>
                    <h2 id="player-clips-heading" class="matches-card__title">My Video Clips (<?= htmlspecialchars((string) count($playerEvents), ENT_QUOTES, 'UTF-8') ?>)</h2>
                    <p class="matches-card__subtitle">Click any timestamp to watch your action in the embedded video (-2s lead-in)</p>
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
            <?php endif; ?>

            <ul class="timeline-list" data-report-timeline-list>
                <?php if ($playerEvents === []): ?>
                    <li class="matches-empty">No individual video clips tagged for your profile in this match yet.</li>
                <?php else: ?>
                    <?php foreach ($playerEvents as $event): ?>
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
                                    <?php if ($event->description !== null && $event->description !== ''): ?>
                                        <span class="timeline-item__meta"><?= htmlspecialchars($event->description, ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </section>
    </div>
</main>
