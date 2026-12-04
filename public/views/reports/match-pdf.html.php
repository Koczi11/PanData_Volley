<?php

use App\Model\MatchEntity;
use App\Model\MatchEvent;
use App\Model\MatchSet;
use App\Model\PlayerMatchStat;

/** @var array<string, mixed> $reportData */
/** @var string $clubName */
/** @var \DateTimeImmutable $generatedAt */

/** @var MatchEntity $match */
$match = $reportData['match'];
/** @var list<MatchSet> $sets */
$sets = $reportData['sets'];
/** @var list<PlayerMatchStat> $playerStats */
$playerStats = $reportData['playerStats'];
/** @var list<array<string, mixed>> $setterDistribution */
$setterDistribution = $reportData['setterDistribution'];
/** @var array<string, int|float> $teamKpis */
$teamKpis = $reportData['teamKpis'];
/** @var list<MatchEvent> $events */
$events = array_slice($reportData['events'], 0, 30);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Match Report — <?= htmlspecialchars($clubName . ' vs ' . $match->opponentName, ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
            color: #172033;
            margin: 18px;
            line-height: 1.4;
        }
        h1 { font-size: 18px; margin: 0 0 4px 0; color: #172033; }
        h2 { font-size: 12px; margin: 16px 0 6px 0; color: #DE5035; border-bottom: 1px solid #d9e0eb; padding-bottom: 3px; }
        .meta { color: #556070; font-size: 9.5px; margin-bottom: 12px; }
        .badge { display: inline-block; padding: 2px 6px; background: #eef2f7; border: 1px solid #d9e0eb; border-radius: 3px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #d9e0eb; padding: 5px 6px; text-align: left; }
        th { background-color: #f6f7fb; font-size: 9px; text-transform: uppercase; color: #475467; }
        .num { text-align: right; }
        .kpi-table td { text-align: center; background: #fafbfc; }
        .kpi-val { font-size: 13px; font-weight: bold; color: #172033; display: block; }
        .footer { margin-top: 16px; font-size: 8.5px; color: #667085; text-align: right; }
    </style>
</head>
<body>
    <h1><?= htmlspecialchars($clubName, ENT_QUOTES, 'UTF-8') ?> vs <?= htmlspecialchars($match->opponentName, ENT_QUOTES, 'UTF-8') ?></h1>
    <div class="meta">
        <span class="badge">Final Score: <?= htmlspecialchars($match->scoreLabel(), ENT_QUOTES, 'UTF-8') ?></span>
        &nbsp; <?= htmlspecialchars($match->competition . ' · ' . $match->season . ' · ' . $match->matchDate->format('Y-m-d H:i'), ENT_QUOTES, 'UTF-8') ?>
        <?php if ($match->location !== null && $match->location !== ''): ?>
            · <?= htmlspecialchars($match->location, ENT_QUOTES, 'UTF-8') ?>
        <?php endif; ?>
    </div>

    <?php if ($sets !== []): ?>
        <h2>Set Breakdown</h2>
        <table>
            <thead>
                <tr>
                    <?php foreach ($sets as $set): ?>
                        <th>Set <?= htmlspecialchars((string) $set->setNumber, ENT_QUOTES, 'UTF-8') ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <?php foreach ($sets as $set): ?>
                        <td><strong><?= htmlspecialchars($set->scoreLabel(), ENT_QUOTES, 'UTF-8') ?></strong></td>
                    <?php endforeach; ?>
                </tr>
            </tbody>
        </table>
    <?php endif; ?>

    <h2>Team Summary KPIs</h2>
    <table class="kpi-table">
        <thead>
            <tr>
                <th>Rec % Pos</th>
                <th>Rec % Perf</th>
                <th>Attack % Kill</th>
                <th>Attack Net Eff</th>
                <th>Aces</th>
                <th>Stuff Blocks</th>
                <th>Digs</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><span class="kpi-val"><?= htmlspecialchars(number_format((float) $teamKpis['receptionPositivePct'], 1), ENT_QUOTES, 'UTF-8') ?>%</span></td>
                <td><span class="kpi-val"><?= htmlspecialchars(number_format((float) $teamKpis['receptionPerfectPct'], 1), ENT_QUOTES, 'UTF-8') ?>%</span></td>
                <td><span class="kpi-val"><?= htmlspecialchars(number_format((float) $teamKpis['attackKillPct'], 1), ENT_QUOTES, 'UTF-8') ?>%</span></td>
                <td><span class="kpi-val"><?= htmlspecialchars(number_format((float) $teamKpis['attackNetEfficiencyPct'], 1), ENT_QUOTES, 'UTF-8') ?>%</span></td>
                <td><span class="kpi-val"><?= htmlspecialchars((string) $teamKpis['serveAces'], ENT_QUOTES, 'UTF-8') ?></span></td>
                <td><span class="kpi-val"><?= htmlspecialchars((string) $teamKpis['blocksKill'], ENT_QUOTES, 'UTF-8') ?></span></td>
                <td><span class="kpi-val"><?= htmlspecialchars((string) $teamKpis['digs'], ENT_QUOTES, 'UTF-8') ?></span></td>
            </tr>
        </tbody>
    </table>

    <h2>Setter Distribution Breakdown</h2>
    <table>
        <thead>
            <tr>
                <th>Target Zone</th>
                <th class="num">Sets</th>
                <th class="num">Share %</th>
                <th class="num">Attacks</th>
                <th class="num">Kills</th>
                <th class="num">Kill %</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($setterDistribution as $zone): ?>
                <tr>
                    <td><?= htmlspecialchars((string) $zone['label'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="num"><?= htmlspecialchars((string) $zone['setsCount'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="num"><?= htmlspecialchars(number_format((float) $zone['sharePct'], 1) . '%', ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="num"><?= htmlspecialchars((string) $zone['attacksCount'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="num"><?= htmlspecialchars((string) $zone['attackKills'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="num"><?= htmlspecialchars(number_format((float) $zone['killPct'], 1) . '%', ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h2>Player Box Score</h2>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Player</th>
                <th>Pos</th>
                <th class="num">Pts</th>
                <th class="num">Srv</th>
                <th class="num">Ace</th>
                <th class="num">Rec</th>
                <th class="num">Pos%</th>
                <th class="num">Att</th>
                <th class="num">Kill</th>
                <th class="num">Kill%</th>
                <th class="num">Blk</th>
                <th class="num">Dig</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($playerStats as $stat): ?>
                <tr>
                    <td><?= htmlspecialchars((string) ($stat->jerseyNumber ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><strong><?= htmlspecialchars($stat->playerNameSnapshot, ENT_QUOTES, 'UTF-8') ?></strong></td>
                    <td><?= htmlspecialchars($stat->positionLabel(), ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="num"><strong><?= htmlspecialchars((string) $stat->pointsTotal, ENT_QUOTES, 'UTF-8') ?></strong></td>
                    <td class="num"><?= htmlspecialchars((string) $stat->servesTotal, ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="num"><?= htmlspecialchars((string) $stat->serveAces, ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="num"><?= htmlspecialchars((string) $stat->receptionsTotal, ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="num"><?= htmlspecialchars(number_format($stat->receptionPositivePct(), 1) . '%', ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="num"><?= htmlspecialchars((string) $stat->attacksTotal, ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="num"><?= htmlspecialchars((string) $stat->attackKills, ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="num"><?= htmlspecialchars(number_format($stat->attackKillPct(), 1) . '%', ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="num"><?= htmlspecialchars((string) $stat->blocksKill, ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="num"><?= htmlspecialchars((string) $stat->digs, ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?php if ($events !== []): ?>
        <h2>Key Video Timeline Events</h2>
        <table>
            <thead>
                <tr>
                    <th>Time</th>
                    <th>Set/Rally</th>
                    <th>Player / Side</th>
                    <th>Skill</th>
                    <th>Eval</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($events as $event): ?>
                    <tr>
                        <td><?= htmlspecialchars($event->formattedTimestamp(), ENT_QUOTES, 'UTF-8') ?></td>
                        <td>S<?= htmlspecialchars((string) $event->setNumber, ENT_QUOTES, 'UTF-8') ?> R<?= htmlspecialchars((string) $event->rallyNumber, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($event->teamSide === 'opponent' ? $match->opponentName : ($event->playerName ?? $clubName), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars(strtoupper($event->skill), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($event->evaluation, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($event->description ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <div class="footer">
        Generated by PanData Volley on <?= htmlspecialchars($generatedAt->format('Y-m-d H:i:s T'), ENT_QUOTES, 'UTF-8') ?>
    </div>
</body>
</html>
