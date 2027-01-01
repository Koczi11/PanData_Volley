<?php

use App\Model\ClubPlayer;
use App\Model\MatchEntity;
use App\Model\MatchEvent;
use App\Model\PlayerMatchStat;

/** @var array<string, mixed> $reportData */
/** @var string $clubName */
/** @var \DateTimeImmutable $generatedAt */

$tr = isset($t) && is_callable($t) ? $t : static fn (string $k, array $p = []): string => $k;
$locale = isset($currentLocale) && is_string($currentLocale) ? $currentLocale : 'en';

/** @var MatchEntity $match */
$match = $reportData['match'];
/** @var array{player: ?ClubPlayer, matchStat: ?PlayerMatchStat, seasonStats: ?array<string, mixed>, events: list<MatchEvent>} $playerCard */
$playerCard = $reportData['playerCard'];

$player = $playerCard['player'];
$matchStat = $playerCard['matchStat'];
$seasonStats = $playerCard['seasonStats'];
$events = array_slice($playerCard['events'], 0, 30);

$localizeSkill = static fn (string $skill): string => (isset($translator) && $translator !== null && $translator->has('skill.' . $skill))
    ? $translator->trans('skill.' . $skill)
    : strtoupper($skill);
$localizeEval = static fn (string $eval): string => (isset($translator) && $translator !== null && $translator->has('eval.' . $eval))
    ? $translator->trans('eval.' . $eval)
    : $eval;
?>
<!doctype html>
<html lang="<?= htmlspecialchars($locale, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($tr('pdf.player_card') . ' — ' . ($player?->fullName() ?? $tr('role.player')), ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
            color: #172033;
            margin: 18px;
            line-height: 1.4;
        }
        h1 { font-size: 18px; margin: 0 0 4px 0; }
        h2 { font-size: 12px; margin: 16px 0 6px 0; color: #C53E25; border-bottom: 1px solid #d9e0eb; padding-bottom: 3px; }
        .meta { color: #556070; font-size: 9.5px; margin-bottom: 10px; }
        .badge { display: inline-block; padding: 2px 6px; background: #C53E25; color: #ffffff; border-radius: 3px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #d9e0eb; padding: 5px 6px; text-align: left; }
        th { background-color: #f6f7fb; font-size: 9px; text-transform: uppercase; color: #475467; }
        .num { text-align: right; }
        .footer { margin-top: 16px; font-size: 8.5px; color: #596377; text-align: right; }
    </style>
</head>
<body>
    <h1>
        <span class="badge">#<?= htmlspecialchars((string) ($player?->jerseyNumber ?? '—'), ENT_QUOTES, 'UTF-8') ?></span>
        <?= htmlspecialchars($player?->fullName() ?? $tr('role.player'), ENT_QUOTES, 'UTF-8') ?>
    </h1>
    <div class="meta">
        <?= htmlspecialchars($clubName . ' vs ' . $match->opponentName . ' · ' . $match->competition . ' (' . $match->season . ') · ' . $match->matchDate->format('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>
        · <strong><?= htmlspecialchars($tr('pdf.final_score', ['score' => $match->scoreLabel()]), ENT_QUOTES, 'UTF-8') ?></strong>
    </div>

    <?php if ($player !== null): ?>
        <h2><?= htmlspecialchars($tr('pdf.athlete_profile'), ENT_QUOTES, 'UTF-8') ?></h2>
        <table>
            <tr>
                <th><?= htmlspecialchars($tr('players.position'), ENT_QUOTES, 'UTF-8') ?></th>
                <td><?= htmlspecialchars($tr('players.position.' . $player->position), ENT_QUOTES, 'UTF-8') ?></td>
                <th><?= htmlspecialchars($tr('players.height'), ENT_QUOTES, 'UTF-8') ?></th>
                <td><?= htmlspecialchars($player->heightCm !== null ? $player->heightCm . ' cm' : '—', ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
            <tr>
                <th><?= htmlspecialchars($tr('players.attack_reach'), ENT_QUOTES, 'UTF-8') ?></th>
                <td><?= htmlspecialchars($player->reachAttackCm !== null ? $player->reachAttackCm . ' cm' : '—', ENT_QUOTES, 'UTF-8') ?></td>
                <th><?= htmlspecialchars($tr('players.block_reach'), ENT_QUOTES, 'UTF-8') ?></th>
                <td><?= htmlspecialchars($player->reachBlockCm !== null ? $player->reachBlockCm . ' cm' : '—', ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
        </table>
    <?php endif; ?>

    <h2><?= htmlspecialchars($tr('pdf.match_vs_season'), ENT_QUOTES, 'UTF-8') ?></h2>
    <table>
        <thead>
            <tr>
                <th><?= htmlspecialchars($tr('pdf.col.statistic'), ENT_QUOTES, 'UTF-8') ?></th>
                <th class="num"><?= htmlspecialchars($tr('report.player.col_this_match'), ENT_QUOTES, 'UTF-8') ?></th>
                <th class="num"><?= htmlspecialchars($tr('report.player.col_season_total'), ENT_QUOTES, 'UTF-8') ?></th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><?= htmlspecialchars($tr('report.player.total_points'), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="num"><strong><?= htmlspecialchars((string) ($matchStat?->pointsTotal ?? 0), ENT_QUOTES, 'UTF-8') ?></strong></td>
                <td class="num"><?= htmlspecialchars((string) ($seasonStats['points_total'] ?? 0), ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
            <tr>
                <td><?= htmlspecialchars($tr('pdf.row.serves'), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="num"><?= htmlspecialchars(sprintf('%d (%d / %d)', $matchStat?->servesTotal ?? 0, $matchStat?->serveAces ?? 0, $matchStat?->serveErrors ?? 0), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="num"><?= htmlspecialchars(sprintf('%d (%d / %d)', (int) ($seasonStats['serves_total'] ?? 0), (int) ($seasonStats['serve_aces'] ?? 0), (int) ($seasonStats['serve_errors'] ?? 0)), ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
            <tr>
                <td><?= htmlspecialchars($tr('pdf.row.reception'), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="num"><?= htmlspecialchars(sprintf('%d (%.1f%% / %.1f%%)', $matchStat?->receptionsTotal ?? 0, $matchStat?->receptionPositivePct() ?? 0.0, $matchStat?->receptionPerfectPct() ?? 0.0), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="num"><?= htmlspecialchars(sprintf('%d (%.1f%% / %.1f%%)', (int) ($seasonStats['receptions_total'] ?? 0), (float) ($seasonStats['positive_reception_pct'] ?? 0), (float) ($seasonStats['perfect_reception_pct'] ?? 0)), ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
            <tr>
                <td><?= htmlspecialchars($tr('pdf.row.attack'), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="num"><?= htmlspecialchars(sprintf('%d / %d (%.1f%%)', $matchStat?->attackKills ?? 0, $matchStat?->attacksTotal ?? 0, $matchStat?->attackKillPct() ?? 0.0), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="num"><?= htmlspecialchars(sprintf('%d / %d (%.1f%%)', (int) ($seasonStats['attack_kills'] ?? 0), (int) ($seasonStats['attacks_total'] ?? 0), (float) ($seasonStats['attack_efficiency_pct'] ?? 0)), ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
            <tr>
                <td><?= htmlspecialchars($tr('report.player.stuff_blocks'), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="num"><?= htmlspecialchars((string) ($matchStat?->blocksKill ?? 0), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="num"><?= htmlspecialchars((string) ($seasonStats['blocks_kill'] ?? 0), ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
            <tr>
                <td><?= htmlspecialchars($tr('report.player.digs'), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="num"><?= htmlspecialchars((string) ($matchStat?->digs ?? 0), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="num"><?= htmlspecialchars((string) ($seasonStats['digs'] ?? 0), ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
        </tbody>
    </table>

    <?php if ($events !== []): ?>
        <h2><?= htmlspecialchars($tr('pdf.personal_clips'), ENT_QUOTES, 'UTF-8') ?></h2>
        <table>
            <thead>
                <tr>
                    <th><?= htmlspecialchars($tr('pdf.col.time'), ENT_QUOTES, 'UTF-8') ?></th>
                    <th><?= htmlspecialchars($tr('pdf.col.set_rally'), ENT_QUOTES, 'UTF-8') ?></th>
                    <th><?= htmlspecialchars($tr('pdf.col.skill'), ENT_QUOTES, 'UTF-8') ?></th>
                    <th><?= htmlspecialchars($tr('pdf.col.eval'), ENT_QUOTES, 'UTF-8') ?></th>
                    <th><?= htmlspecialchars($tr('pdf.col.notes'), ENT_QUOTES, 'UTF-8') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($events as $event): ?>
                    <tr>
                        <td><?= htmlspecialchars($event->formattedTimestamp(), ENT_QUOTES, 'UTF-8') ?></td>
                        <td>S<?= htmlspecialchars((string) $event->setNumber, ENT_QUOTES, 'UTF-8') ?> R<?= htmlspecialchars((string) $event->rallyNumber, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars(mb_strtoupper($localizeSkill($event->skill)), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($localizeEval($event->evaluation), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($event->description ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <div class="footer">
        <?= htmlspecialchars($tr('pdf.footer_generated', ['date' => $generatedAt->format('Y-m-d H:i:s T')]), ENT_QUOTES, 'UTF-8') ?>
    </div>
</body>
</html>
