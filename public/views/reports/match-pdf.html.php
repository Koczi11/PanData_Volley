<?php

use App\Model\MatchEntity;
use App\Model\MatchEvent;
use App\Model\MatchSet;
use App\Model\PlayerMatchStat;

/** @var array<string, mixed> $reportData */
/** @var string $clubName */
/** @var \DateTimeImmutable $generatedAt */

$tr = isset($t) && is_callable($t) ? $t : static fn (string $k, array $p = []): string => $k;
$locale = isset($currentLocale) && is_string($currentLocale) ? $currentLocale : 'en';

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

$localizeZone = static function (array $zone) use ($translator): string {
    $key = (string) ($zone['target'] ?? $zone['zone'] ?? '');
    if ($key !== '' && isset($translator) && $translator !== null && $translator->has('setter_zone.' . $key)) {
        return $translator->trans('setter_zone.' . $key);
    }

    return (string) ($zone['label'] ?? '');
};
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
    <title><?= htmlspecialchars($tr('pdf.match_report') . ' — ' . $clubName . ' vs ' . $match->opponentName, ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
            color: #172033;
            margin: 18px;
            line-height: 1.4;
        }
        h1 { font-size: 18px; margin: 0 0 4px 0; color: #172033; }
        h2 { font-size: 12px; margin: 16px 0 6px 0; color: #C53E25; border-bottom: 1px solid #d9e0eb; padding-bottom: 3px; }
        .meta { color: #556070; font-size: 9.5px; margin-bottom: 12px; }
        .badge { display: inline-block; padding: 2px 6px; background: #eef2f7; border: 1px solid #d9e0eb; border-radius: 3px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #d9e0eb; padding: 5px 6px; text-align: left; }
        th { background-color: #f6f7fb; font-size: 9px; text-transform: uppercase; color: #475467; }
        .num { text-align: right; }
        .kpi-table td { text-align: center; background: #fafbfc; }
        .kpi-val { font-size: 13px; font-weight: bold; color: #172033; display: block; }
        .footer { margin-top: 16px; font-size: 8.5px; color: #596377; text-align: right; }
    </style>
</head>
<body>
    <h1><?= htmlspecialchars($clubName, ENT_QUOTES, 'UTF-8') ?> vs <?= htmlspecialchars($match->opponentName, ENT_QUOTES, 'UTF-8') ?></h1>
    <div class="meta">
        <span class="badge"><?= htmlspecialchars($tr('pdf.final_score', ['score' => $match->scoreLabel()]), ENT_QUOTES, 'UTF-8') ?></span>
        &nbsp; <?= htmlspecialchars($match->competition . ' · ' . $match->season . ' · ' . $match->matchDate->format('Y-m-d H:i'), ENT_QUOTES, 'UTF-8') ?>
        <?php if ($match->location !== null && $match->location !== ''): ?>
            · <?= htmlspecialchars($match->location, ENT_QUOTES, 'UTF-8') ?>
        <?php endif; ?>
    </div>

    <?php if ($sets !== []): ?>
        <h2><?= htmlspecialchars($tr('pdf.set_breakdown'), ENT_QUOTES, 'UTF-8') ?></h2>
        <table>
            <thead>
                <tr>
                    <?php foreach ($sets as $set): ?>
                        <th><?= htmlspecialchars($tr('matches.set_label', ['n' => (int) $set->setNumber]), ENT_QUOTES, 'UTF-8') ?></th>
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

    <h2><?= htmlspecialchars($tr('pdf.team_summary'), ENT_QUOTES, 'UTF-8') ?></h2>
    <table class="kpi-table">
        <thead>
            <tr>
                <th><?= htmlspecialchars($tr('report.kpi.rec_pos'), ENT_QUOTES, 'UTF-8') ?></th>
                <th><?= htmlspecialchars($tr('report.kpi.rec_perf'), ENT_QUOTES, 'UTF-8') ?></th>
                <th><?= htmlspecialchars($tr('report.kpi.att_kill'), ENT_QUOTES, 'UTF-8') ?></th>
                <th><?= htmlspecialchars($tr('report.kpi.att_net'), ENT_QUOTES, 'UTF-8') ?></th>
                <th><?= htmlspecialchars($tr('players.kpi.aces'), ENT_QUOTES, 'UTF-8') ?></th>
                <th><?= htmlspecialchars($tr('report.player.stuff_blocks'), ENT_QUOTES, 'UTF-8') ?></th>
                <th><?= htmlspecialchars($tr('report.player.digs'), ENT_QUOTES, 'UTF-8') ?></th>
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

    <h2><?= htmlspecialchars($tr('pdf.setter_distribution'), ENT_QUOTES, 'UTF-8') ?></h2>
    <table>
        <thead>
            <tr>
                <th><?= htmlspecialchars($tr('pdf.col.target_zone'), ENT_QUOTES, 'UTF-8') ?></th>
                <th class="num"><?= htmlspecialchars($tr('pdf.col.sets'), ENT_QUOTES, 'UTF-8') ?></th>
                <th class="num"><?= htmlspecialchars($tr('pdf.col.share'), ENT_QUOTES, 'UTF-8') ?></th>
                <th class="num"><?= htmlspecialchars($tr('pdf.col.attacks'), ENT_QUOTES, 'UTF-8') ?></th>
                <th class="num"><?= htmlspecialchars($tr('pdf.col.kills'), ENT_QUOTES, 'UTF-8') ?></th>
                <th class="num"><?= htmlspecialchars($tr('pdf.col.kill_pct'), ENT_QUOTES, 'UTF-8') ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($setterDistribution as $zone): ?>
                <tr>
                    <td><?= htmlspecialchars($localizeZone($zone), ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="num"><?= htmlspecialchars((string) $zone['setsCount'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="num"><?= htmlspecialchars(number_format((float) $zone['sharePct'], 1) . '%', ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="num"><?= htmlspecialchars((string) $zone['attacksCount'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="num"><?= htmlspecialchars((string) $zone['attackKills'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="num"><?= htmlspecialchars(number_format((float) $zone['killPct'], 1) . '%', ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h2><?= htmlspecialchars($tr('pdf.player_box_score'), ENT_QUOTES, 'UTF-8') ?></h2>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th><?= htmlspecialchars($tr('pdf.col.player'), ENT_QUOTES, 'UTF-8') ?></th>
                <th><?= htmlspecialchars($tr('pdf.col.pos'), ENT_QUOTES, 'UTF-8') ?></th>
                <th class="num"><?= htmlspecialchars($tr('pdf.col.pts'), ENT_QUOTES, 'UTF-8') ?></th>
                <th class="num"><?= htmlspecialchars($tr('pdf.col.srv'), ENT_QUOTES, 'UTF-8') ?></th>
                <th class="num"><?= htmlspecialchars($tr('pdf.col.ace'), ENT_QUOTES, 'UTF-8') ?></th>
                <th class="num"><?= htmlspecialchars($tr('pdf.col.rec'), ENT_QUOTES, 'UTF-8') ?></th>
                <th class="num"><?= htmlspecialchars($tr('pdf.col.pos_pct'), ENT_QUOTES, 'UTF-8') ?></th>
                <th class="num"><?= htmlspecialchars($tr('pdf.col.att'), ENT_QUOTES, 'UTF-8') ?></th>
                <th class="num"><?= htmlspecialchars($tr('pdf.col.kills'), ENT_QUOTES, 'UTF-8') ?></th>
                <th class="num"><?= htmlspecialchars($tr('pdf.col.kill_pct'), ENT_QUOTES, 'UTF-8') ?></th>
                <th class="num"><?= htmlspecialchars($tr('pdf.col.blk'), ENT_QUOTES, 'UTF-8') ?></th>
                <th class="num"><?= htmlspecialchars($tr('pdf.col.dig'), ENT_QUOTES, 'UTF-8') ?></th>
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
        <h2><?= htmlspecialchars($tr('pdf.key_events'), ENT_QUOTES, 'UTF-8') ?></h2>
        <table>
            <thead>
                <tr>
                    <th><?= htmlspecialchars($tr('pdf.col.time'), ENT_QUOTES, 'UTF-8') ?></th>
                    <th><?= htmlspecialchars($tr('pdf.col.set_rally'), ENT_QUOTES, 'UTF-8') ?></th>
                    <th><?= htmlspecialchars($tr('pdf.col.player_side'), ENT_QUOTES, 'UTF-8') ?></th>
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
                        <td><?= htmlspecialchars($event->teamSide === 'opponent' ? $match->opponentName : ($event->playerName ?? $clubName), ENT_QUOTES, 'UTF-8') ?></td>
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
