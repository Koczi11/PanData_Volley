<?php

use App\Model\ClubPlayer;
use App\Model\MatchEntity;
use App\Model\MatchEvent;
use App\Model\MatchVideo;
use App\Model\PlayerMatchStat;
use App\Model\User;

/** @var array<string, mixed> $reportData */
/** @var string $routePrefix */
/** @var User $currentUser */
/** @var ?string $clubName */

/** @var MatchEntity $match */
$match = $reportData['match'];
/** @var list<MatchVideo> $videos */
$videos = $reportData['videos'];
/** @var array{player: ?ClubPlayer, matchStat: ?PlayerMatchStat, seasonStats: ?array<string, mixed>, events: list<MatchEvent>} $playerCard */
$playerCard = $reportData['playerCard'];

$player = $playerCard['player'];
$matchStat = $playerCard['matchStat'];
$seasonStats = $playerCard['seasonStats'];
$playerEvents = $playerCard['events'];
$firstVideo = $videos[0] ?? null;
$tr = isset($t) && is_callable($t) ? $t : static fn (string $k, array $p = []): string => $k;
$resolvedClubName = (string) ($clubName ?? 'Club');
$attackNetEff = $matchStat?->attackNetEfficiencyPct() ?? 0.0;
?>

<main class="app-shell report-page--p2" id="main-content" aria-label="<?= htmlspecialchars($tr('report.mobile_player_title'), ENT_QUOTES, 'UTF-8') ?>">
    <!-- 1. Player Hero Card -->
    <section class="report-header" aria-labelledby="player-card-heading">
        <div class="player-hero">
            <div class="player-jersey-badge">
                <span class="player-jersey-badge__num">#<?= htmlspecialchars((string) ($player?->jerseyNumber ?? '—'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="player-jersey-badge__pos"><?= htmlspecialchars($player?->positionShort() ?? 'PL', ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="report-header__info">
                <div class="report-header__badges">
                    <span class="studio-tag studio-tag--accent"><?= htmlspecialchars($tr('report.mobile_player_title'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="studio-tag"><?= htmlspecialchars($match->season, ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="studio-tag">Final <?= htmlspecialchars($match->scoreLabel(), ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <h1 id="player-card-heading" class="report-header__title">
                    <?= htmlspecialchars($player?->fullName() ?? $currentUser->fullName(), ENT_QUOTES, 'UTF-8') ?>
                </h1>
                <p class="report-header__meta">
                    <?= htmlspecialchars($resolvedClubName, ENT_QUOTES, 'UTF-8') ?>
                    vs <?= htmlspecialchars($match->opponentName, ENT_QUOTES, 'UTF-8') ?>
                    · <?= htmlspecialchars($match->competition, ENT_QUOTES, 'UTF-8') ?>
                    · <?= htmlspecialchars($match->matchDate->format('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>
                </p>
                <?php if ($player !== null): ?>
                    <div class="player-bio-grid">
                        <span class="studio-tag">Position: <?= htmlspecialchars($player->positionLabel(), ENT_QUOTES, 'UTF-8') ?></span>
                        <?php if ($player->heightCm !== null): ?>
                            <span class="studio-tag">Height: <?= htmlspecialchars((string) $player->heightCm, ENT_QUOTES, 'UTF-8') ?> cm</span>
                        <?php endif; ?>
                        <?php if ($player->reachAttackCm !== null): ?>
                            <span class="studio-tag">Attack Reach: <?= htmlspecialchars((string) $player->reachAttackCm, ENT_QUOTES, 'UTF-8') ?> cm</span>
                        <?php endif; ?>
                        <?php if ($player->reachBlockCm !== null): ?>
                            <span class="studio-tag">Block Reach: <?= htmlspecialchars((string) $player->reachBlockCm, ENT_QUOTES, 'UTF-8') ?> cm</span>
                        <?php endif; ?>
                        <span class="studio-tag">Hand: <?= htmlspecialchars(ucfirst($player->dominantHand), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="report-header__right">
            <div class="report-header__actions report-header__actions--single">
                <a class="report-btn report-btn--primary report-btn--pdf" href="<?= htmlspecialchars($routePrefix . '/analytics/' . $match->id . '/report/pdf', ENT_QUOTES, 'UTF-8') ?>">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="12" y1="18" x2="12" y2="12"/>
                        <polyline points="9 15 12 18 15 15"/>
                    </svg>
                    <span>Download My PDF Stats</span>
                </a>
                <a class="report-btn report-btn--control" href="<?= htmlspecialchars($routePrefix . '/matches/' . $match->id, ENT_QUOTES, 'UTF-8') ?>">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polygon points="6 3 20 12 6 21 6 3"/>
                    </svg>
                    <span>Watch Full Match</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. 6-Metric Personal KPI Grid -->
    <section class="report-kpi-grid" aria-label="Match personal KPIs">
        <article class="report-kpi-card">
            <span class="report-kpi-card__label">Total Points</span>
            <strong class="report-kpi-card__value"><?= htmlspecialchars((string) ($matchStat?->pointsTotal ?? 0), ENT_QUOTES, 'UTF-8') ?></strong>
            <span class="report-kpi-card__sub"><?= htmlspecialchars((string) ($matchStat?->setsPlayed ?? 0), ENT_QUOTES, 'UTF-8') ?> sets played</span>
        </article>
        <article class="report-kpi-card">
            <span class="report-kpi-card__label">Attacks</span>
            <strong class="report-kpi-card__value<?= $attackNetEff < 0 ? ' report-kpi-card__value--negative' : '' ?>"><?= htmlspecialchars((string) ($matchStat?->attackKills ?? 0), ENT_QUOTES, 'UTF-8') ?> / <?= htmlspecialchars((string) ($matchStat?->attacksTotal ?? 0), ENT_QUOTES, 'UTF-8') ?></strong>
            <span class="report-kpi-card__sub">Kill <?= htmlspecialchars(number_format($matchStat?->attackKillPct() ?? 0.0, 1), ENT_QUOTES, 'UTF-8') ?>% · Net <?= htmlspecialchars(number_format($attackNetEff, 1), ENT_QUOTES, 'UTF-8') ?>%</span>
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

    <!-- 3. Full-Width Match vs Season Comparison -->
    <section class="report-card" aria-labelledby="season-comp-heading">
        <header class="report-card__header">
            <h2 id="season-comp-heading" class="report-card__title">Match vs Season Comparison</h2>
            <p class="report-card__subtitle">Season <?= htmlspecialchars($match->season, ENT_QUOTES, 'UTF-8') ?> match totals compared with seasonal averages</p>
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

    <!-- 4. Full-Width My Video Clips -->
    <section class="report-card" aria-labelledby="player-clips-heading">
        <header class="report-card__header">
            <h2 id="player-clips-heading" class="report-card__title">My Video Clips (<?= htmlspecialchars((string) count($playerEvents), ENT_QUOTES, 'UTF-8') ?>)</h2>
            <p class="report-card__subtitle">Click any timestamp to watch your action in the embedded video (-2s lead-in)</p>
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
                <p class="video-empty-stage__sub">Your match video clips will appear here once linked by club staff.</p>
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
</main>
