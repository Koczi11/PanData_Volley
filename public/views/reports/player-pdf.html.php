<?php

use App\Model\ClubPlayer;
use App\Model\MatchEntity;
use App\Model\MatchEvent;
use App\Model\PlayerMatchStat;

/** @var array<string, mixed> $reportData */
/** @var string $clubName */
/** @var \DateTimeImmutable $generatedAt */

/** @var MatchEntity $match */
$match = $reportData['match'];
/** @var array{player: ?ClubPlayer, matchStat: ?PlayerMatchStat, seasonStats: ?array<string, mixed>, events: list<MatchEvent>} $playerCard */
$playerCard = $reportData['playerCard'];

$player = $playerCard['player'];
$matchStat = $playerCard['matchStat'];
$seasonStats = $playerCard['seasonStats'];
$events = array_slice($playerCard['events'], 0, 30);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Player Card — <?= htmlspecialchars($player?->fullName() ?? 'Player', ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
            color: #172033;
            margin: 18px;
            line-height: 1.4;
        }
        h1 { font-size: 18px; margin: 0 0 4px 0; }
        h2 { font-size: 12px; margin: 16px 0 6px 0; color: #DE5035; border-bottom: 1px solid #d9e0eb; padding-bottom: 3px; }
        .meta { color: #556070; font-size: 9.5px; margin-bottom: 10px; }
        .badge { display: inline-block; padding: 2px 6px; background: #DE5035; color: #ffffff; border-radius: 3px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #d9e0eb; padding: 5px 6px; text-align: left; }
        th { background-color: #f6f7fb; font-size: 9px; text-transform: uppercase; color: #475467; }
        .num { text-align: right; }
        .footer { margin-top: 16px; font-size: 8.5px; color: #667085; text-align: right; }
    </style>
</head>
<body>
    <h1>
        <span class="badge">#<?= htmlspecialchars((string) ($player?->jerseyNumber ?? '—'), ENT_QUOTES, 'UTF-8') ?></span>
        <?= htmlspecialchars($player?->fullName() ?? 'Athlete', ENT_QUOTES, 'UTF-8') ?>
    </h1>
    <div class="meta">
        <?= htmlspecialchars($clubName . ' vs ' . $match->opponentName . ' · ' . $match->competition . ' (' . $match->season . ') · ' . $match->matchDate->format('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>
        · Final Sets: <strong><?= htmlspecialchars($match->scoreLabel(), ENT_QUOTES, 'UTF-8') ?></strong>
    </div>

    <?php if ($player !== null): ?>
        <h2>Athlete Profile</h2>
        <table>
            <tr>
                <th>Position</th>
                <td><?= htmlspecialchars($player->positionLabel(), ENT_QUOTES, 'UTF-8') ?></td>
                <th>Height</th>
                <td><?= htmlspecialchars($player->heightCm !== null ? $player->heightCm . ' cm' : '—', ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
            <tr>
                <th>Attack Reach</th>
                <td><?= htmlspecialchars($player->reachAttackCm !== null ? $player->reachAttackCm . ' cm' : '—', ENT_QUOTES, 'UTF-8') ?></td>
                <th>Block Reach</th>
                <td><?= htmlspecialchars($player->reachBlockCm !== null ? $player->reachBlockCm . ' cm' : '—', ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
        </table>
    <?php endif; ?>

    <h2>Match Performance vs Season Totals</h2>
    <table>
        <thead>
            <tr>
                <th>Statistic</th>
                <th class="num">This Match</th>
                <th class="num">Season Total</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Total Points</td>
                <td class="num"><strong><?= htmlspecialchars((string) ($matchStat?->pointsTotal ?? 0), ENT_QUOTES, 'UTF-8') ?></strong></td>
                <td class="num"><?= htmlspecialchars((string) ($seasonStats['points_total'] ?? 0), ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
            <tr>
                <td>Serves (Aces / Errors)</td>
                <td class="num"><?= htmlspecialchars(sprintf('%d (%d / %d)', $matchStat?->servesTotal ?? 0, $matchStat?->serveAces ?? 0, $matchStat?->serveErrors ?? 0), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="num"><?= htmlspecialchars(sprintf('%d (%d / %d)', (int) ($seasonStats['serves_total'] ?? 0), (int) ($seasonStats['serve_aces'] ?? 0), (int) ($seasonStats['serve_errors'] ?? 0)), ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
            <tr>
                <td>Reception (Pos % / Perf %)</td>
                <td class="num"><?= htmlspecialchars(sprintf('%d (%.1f%% / %.1f%%)', $matchStat?->receptionsTotal ?? 0, $matchStat?->receptionPositivePct() ?? 0.0, $matchStat?->receptionPerfectPct() ?? 0.0), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="num"><?= htmlspecialchars(sprintf('%d (%.1f%% / %.1f%%)', (int) ($seasonStats['receptions_total'] ?? 0), (float) ($seasonStats['positive_reception_pct'] ?? 0), (float) ($seasonStats['perfect_reception_pct'] ?? 0)), ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
            <tr>
                <td>Attack (Kills / Total / Kill %)</td>
                <td class="num"><?= htmlspecialchars(sprintf('%d / %d (%.1f%%)', $matchStat?->attackKills ?? 0, $matchStat?->attacksTotal ?? 0, $matchStat?->attackKillPct() ?? 0.0), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="num"><?= htmlspecialchars(sprintf('%d / %d (%.1f%%)', (int) ($seasonStats['attack_kills'] ?? 0), (int) ($seasonStats['attacks_total'] ?? 0), (float) ($seasonStats['attack_efficiency_pct'] ?? 0)), ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
            <tr>
                <td>Stuff Blocks</td>
                <td class="num"><?= htmlspecialchars((string) ($matchStat?->blocksKill ?? 0), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="num"><?= htmlspecialchars((string) ($seasonStats['blocks_kill'] ?? 0), ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
            <tr>
                <td>Digs</td>
                <td class="num"><?= htmlspecialchars((string) ($matchStat?->digs ?? 0), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="num"><?= htmlspecialchars((string) ($seasonStats['digs'] ?? 0), ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
        </tbody>
    </table>

    <?php if ($events !== []): ?>
        <h2>Personal Match Clips</h2>
        <table>
            <thead>
                <tr>
                    <th>Time</th>
                    <th>Set / Rally</th>
                    <th>Skill</th>
                    <th>Evaluation</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($events as $event): ?>
                    <tr>
                        <td><?= htmlspecialchars($event->formattedTimestamp(), ENT_QUOTES, 'UTF-8') ?></td>
                        <td>S<?= htmlspecialchars((string) $event->setNumber, ENT_QUOTES, 'UTF-8') ?> R<?= htmlspecialchars((string) $event->rallyNumber, ENT_QUOTES, 'UTF-8') ?></td>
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
