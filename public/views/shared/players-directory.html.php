<?php

use App\Model\PlayerDirectoryItem;
use App\Model\PlayerMatchHistoryEntry;

/** @var string $routePrefix */
/** @var list<PlayerDirectoryItem> $players */
/** @var int $totalClubPlayers */
/** @var ?PlayerDirectoryItem $selectedPlayer */
/** @var list<PlayerMatchHistoryEntry> $matchHistory */
/** @var string $filterQuery */
/** @var string $filterPosition */
/** @var string $filterStatus */
/** @var array<string, string> $positionLabels */
/** @var array<string, string> $statusLabels */

$tr = isset($t) && is_callable($t) ? $t : static fn (string $k, array $p = []): string => $k;
$hasActiveFilters = $filterQuery !== '' || $filterPosition !== 'all' || $filterStatus !== 'all';
$visibleCount = count($players);
$rosterCountLabel = $hasActiveFilters
    ? $tr('players.count_filtered', ['visible' => $visibleCount, 'total' => $totalClubPlayers])
    : $tr($totalClubPlayers === 1 ? 'players.count_one' : 'players.count_other', ['count' => $totalClubPlayers]);

$buildPlayerHref = static function (int $playerUserId) use ($routePrefix, $filterQuery, $filterPosition, $filterStatus): string {
    $params = [];
    if ($filterQuery !== '') {
        $params['q'] = $filterQuery;
    }
    if ($filterPosition !== 'all') {
        $params['position'] = $filterPosition;
    }
    if ($filterStatus !== 'all') {
        $params['status'] = $filterStatus;
    }
    $params['player'] = (string) $playerUserId;

    return $routePrefix . '/players?' . http_build_query($params);
};

$statusBadgeModifier = static function (string $status): string {
    return match ($status) {
        'active' => 'player-status-pill--active',
        'injured' => 'player-status-pill--injured',
        'suspended' => 'player-status-pill--suspended',
        default => 'player-status-pill--inactive',
    };
};
?>

<main class="app-shell players-page" id="main-content" aria-label="<?= htmlspecialchars($tr('players.aria.directory'), ENT_QUOTES, 'UTF-8') ?>">
    <div class="players-layout">
        <!-- Left Master Pane: Squad Roster -->
        <aside class="players-roster" aria-label="<?= htmlspecialchars($tr('players.aria.roster'), ENT_QUOTES, 'UTF-8') ?>">
            <header class="players-roster__header">
                <h2 class="players-roster__title"><?= htmlspecialchars($tr('players.title'), ENT_QUOTES, 'UTF-8') ?></h2>
                <span
                    class="players-roster__count"
                    data-roster-count
                    data-total-players="<?= (int) $totalClubPlayers ?>"
                    data-has-server-filter="<?= $hasActiveFilters ? 'true' : 'false' ?>"
                ><?= htmlspecialchars($rosterCountLabel, ENT_QUOTES, 'UTF-8') ?></span>
            </header>

            <form
                class="players-roster__filters"
                method="GET"
                action="<?= htmlspecialchars($routePrefix . '/players', ENT_QUOTES, 'UTF-8') ?>"
                data-players-filter-form
            >
                <div class="players-search-wrap">
                    <label class="sr-only" for="players-search"><?= htmlspecialchars($tr('players.search_aria'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        id="players-search"
                        class="players-input players-input--search"
                        type="search"
                        name="q"
                        value="<?= htmlspecialchars($filterQuery, ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="<?= htmlspecialchars($tr('players.search_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                        autocomplete="off"
                        data-players-search
                    >
                </div>

                <div class="players-filter-row">
                    <div class="players-filter-field">
                        <label class="sr-only" for="players-position-filter"><?= htmlspecialchars($tr('players.filter_position_aria'), ENT_QUOTES, 'UTF-8') ?></label>
                        <select
                            id="players-position-filter"
                            class="players-select"
                            name="position"
                            data-players-filter-select
                        >
                            <option value="all"<?= $filterPosition === 'all' ? ' selected' : '' ?>><?= htmlspecialchars($tr('players.all_positions'), ENT_QUOTES, 'UTF-8') ?></option>
                            <?php foreach ($positionLabels as $positionKey => $positionName): ?>
                                <option value="<?= htmlspecialchars($positionKey, ENT_QUOTES, 'UTF-8') ?>"<?= $filterPosition === $positionKey ? ' selected' : '' ?>>
                                    <?= htmlspecialchars($tr('players.position.' . $positionKey), ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="players-filter-field">
                        <label class="sr-only" for="players-status-filter"><?= htmlspecialchars($tr('players.filter_status_aria'), ENT_QUOTES, 'UTF-8') ?></label>
                        <select
                            id="players-status-filter"
                            class="players-select"
                            name="status"
                            data-players-filter-select
                        >
                            <option value="all"<?= $filterStatus === 'all' ? ' selected' : '' ?>><?= htmlspecialchars($tr('matches.all_statuses'), ENT_QUOTES, 'UTF-8') ?></option>
                            <?php foreach ($statusLabels as $statusKey => $statusName): ?>
                                <option value="<?= htmlspecialchars($statusKey, ENT_QUOTES, 'UTF-8') ?>"<?= $filterStatus === $statusKey ? ' selected' : '' ?>>
                                    <?= htmlspecialchars($tr('players.status.' . $statusKey), ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <?php if ($hasActiveFilters): ?>
                    <div class="players-filter-meta">
                        <a class="players-reset-link" href="<?= htmlspecialchars($routePrefix . '/players', ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($tr('players.reset_filters'), ENT_QUOTES, 'UTF-8') ?></a>
                    </div>
                <?php endif; ?>
            </form>

            <?php if ($players === []): ?>
                <div class="players-roster__empty">
                    <p class="players-roster__empty-text"><?= htmlspecialchars($tr('players.no_players'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            <?php else: ?>
                <ul class="players-roster__list" data-players-list>
                    <?php foreach ($players as $player): ?>
                        <?php
                        $isSelected = $selectedPlayer !== null && $selectedPlayer->userId === $player->userId;
                        $showRosterStatus = $player->status !== 'active' || !$player->isAccountActive;
                        $rosterStatusLabel = !$player->isAccountActive
                            ? $tr('players.disabled')
                            : $tr('players.status.' . $player->status);
                        $rosterStatusModifier = !$player->isAccountActive ? 'player-status-pill--inactive' : $statusBadgeModifier($player->status);
                        ?>
                        <li
                            class="players-roster__item"
                            data-player-item
                            data-search-text="<?= htmlspecialchars($player->searchText(), ENT_QUOTES, 'UTF-8') ?>"
                        >
                            <a
                                class="players-roster__card<?= $isSelected ? ' is-selected' : '' ?>"
                                href="<?= htmlspecialchars($buildPlayerHref($player->userId), ENT_QUOTES, 'UTF-8') ?>"
                                <?= $isSelected ? 'aria-current="true"' : '' ?>
                            >
                                <span class="players-roster__card-main">
                                    <span class="players-roster__name">
                                        <?= htmlspecialchars($player->jerseyLabel() . ' ' . $player->fullName(), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <span class="players-roster__sub">
                                        <span class="players-roster__position"><?= htmlspecialchars($tr('players.position.' . $player->position), ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php if ($showRosterStatus): ?>
                                            <span class="player-status-pill <?= htmlspecialchars($rosterStatusModifier, ENT_QUOTES, 'UTF-8') ?>">
                                                <?= htmlspecialchars($rosterStatusLabel, ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        <?php endif; ?>
                                    </span>
                                </span>
                                <svg class="players-roster__chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m9 18 6-6-6-6"/>
                                </svg>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="players-roster__empty" data-players-empty-live hidden>
                    <p class="players-roster__empty-text"><?= htmlspecialchars($tr('players.no_search_match'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            <?php endif; ?>
        </aside>

        <!-- Right Detail Pane: Selected Player Card & Match History -->
        <section class="players-detail" aria-label="<?= htmlspecialchars($tr('players.aria.detail'), ENT_QUOTES, 'UTF-8') ?>">
            <?php if ($selectedPlayer === null): ?>
                <div class="players-empty-card">
                    <h1 class="players-empty-card__title"><?= htmlspecialchars($tr('players.empty_title'), ENT_QUOTES, 'UTF-8') ?></h1>
                    <p class="players-empty-card__text">
                        <?= htmlspecialchars($hasActiveFilters ? $tr('players.empty_filtered') : $tr('players.empty_club'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <?php if ($hasActiveFilters): ?>
                        <a class="players-empty-card__btn" href="<?= htmlspecialchars($routePrefix . '/players', ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($tr('players.reset_filters'), ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <?php
                $attackEffLabel = PlayerDirectoryItem::formatPercent($selectedPlayer->attackEfficiencyPct());
                $receptionLabel = PlayerDirectoryItem::formatPercent($selectedPlayer->receptionPositivePct());
                $hasAttackEff = $selectedPlayer->attackEfficiencyPct() !== null;
                $showDetailStatus = $selectedPlayer->status !== 'active' || !$selectedPlayer->isAccountActive;
                $detailStatusLabel = !$selectedPlayer->isAccountActive
                    ? $tr('players.account_disabled')
                    : $tr('players.status.' . $selectedPlayer->status);
                $detailStatusModifier = !$selectedPlayer->isAccountActive ? 'player-status-pill--inactive' : $statusBadgeModifier($selectedPlayer->status);

                $bioMetrics = [];
                if ($selectedPlayer->heightCm !== null) {
                    $bioMetrics[] = ['label' => $tr('players.height'), 'value' => $selectedPlayer->heightCm . ' cm'];
                }
                if ($selectedPlayer->reachAttackCm !== null) {
                    $bioMetrics[] = ['label' => $tr('players.attack_reach'), 'value' => $selectedPlayer->reachAttackCm . ' cm'];
                }
                if ($selectedPlayer->reachBlockCm !== null) {
                    $bioMetrics[] = ['label' => $tr('players.block_reach'), 'value' => $selectedPlayer->reachBlockCm . ' cm'];
                }
                $bioMetrics[] = ['label' => $tr('players.hand_short'), 'value' => $tr('players.hand.' . $selectedPlayer->dominantHand)];
                ?>

                <!-- Identity Header Card -->
                <article class="player-identity-card">
                    <div class="player-identity-card__top">
                        <div class="player-jersey-tile" aria-hidden="true">
                            <?= htmlspecialchars($selectedPlayer->jerseyLabel(), ENT_QUOTES, 'UTF-8') ?>
                        </div>
                        <div class="player-identity-card__info">
                            <div class="player-identity-card__heading-row">
                                <h1 class="player-identity-card__name">
                                    <?= htmlspecialchars($selectedPlayer->fullName(), ENT_QUOTES, 'UTF-8') ?>
                                </h1>
                                <?php if ($showDetailStatus): ?>
                                    <span class="player-status-pill <?= htmlspecialchars($detailStatusModifier, ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($detailStatusLabel, ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <p class="player-identity-card__position">
                                <?= htmlspecialchars($tr('players.position.' . $selectedPlayer->position), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>
                    </div>

                    <?php if ($bioMetrics !== []): ?>
                        <dl class="player-bio-strip" aria-label="<?= htmlspecialchars($tr('players.aria.physical'), ENT_QUOTES, 'UTF-8') ?>">
                            <?php foreach ($bioMetrics as $metric): ?>
                                <div class="player-bio-strip__item">
                                    <dt class="player-bio-strip__label"><?= htmlspecialchars($metric['label'], ENT_QUOTES, 'UTF-8') ?></dt>
                                    <dd class="player-bio-strip__value"><?= htmlspecialchars($metric['value'], ENT_QUOTES, 'UTF-8') ?></dd>
                                </div>
                            <?php endforeach; ?>
                        </dl>
                    <?php endif; ?>
                </article>

                <!-- 4 Season KPI Tiles -->
                <dl class="player-kpi-grid" aria-label="<?= htmlspecialchars($tr('players.aria.season_stats'), ENT_QUOTES, 'UTF-8') ?>">
                    <div class="player-kpi-tile">
                        <dt class="player-kpi-tile__label"><?= htmlspecialchars($tr('players.kpi.attack_eff'), ENT_QUOTES, 'UTF-8') ?></dt>
                        <dd class="player-kpi-tile__value<?= $hasAttackEff ? ' player-kpi-tile__value--green' : '' ?>">
                            <?= htmlspecialchars($attackEffLabel, ENT_QUOTES, 'UTF-8') ?>
                        </dd>
                    </div>

                    <div class="player-kpi-tile">
                        <dt class="player-kpi-tile__label"><?= htmlspecialchars($tr('players.kpi.reception'), ENT_QUOTES, 'UTF-8') ?></dt>
                        <dd class="player-kpi-tile__value">
                            <?= htmlspecialchars($receptionLabel, ENT_QUOTES, 'UTF-8') ?>
                        </dd>
                    </div>

                    <div class="player-kpi-tile">
                        <dt class="player-kpi-tile__label"><?= htmlspecialchars($tr('players.kpi.aces'), ENT_QUOTES, 'UTF-8') ?></dt>
                        <dd class="player-kpi-tile__value player-kpi-tile__value--accent">
                            <?= (int) $selectedPlayer->serveAces ?>
                        </dd>
                    </div>

                    <div class="player-kpi-tile">
                        <dt class="player-kpi-tile__label"><?= htmlspecialchars($tr('players.kpi.blocks'), ENT_QUOTES, 'UTF-8') ?></dt>
                        <dd class="player-kpi-tile__value">
                            <?= (int) $selectedPlayer->blocksKill ?>
                        </dd>
                    </div>
                </dl>

                <!-- Per-Match Analysis History Table -->
                <section class="player-history-card" aria-labelledby="player-history-heading">
                    <header class="player-history-card__header">
                        <h2 id="player-history-heading" class="player-history-card__title"><?= htmlspecialchars($tr('players.history_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                    </header>

                    <div class="player-history-scroll">
                        <table class="player-history-table">
                            <thead>
                                <tr>
                                    <th scope="col" class="player-history-col-match"><?= htmlspecialchars($tr('players.col.match'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <th scope="col" class="player-history-col-num"><?= htmlspecialchars($tr('players.col.pts'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <th scope="col" class="player-history-col-num"><?= htmlspecialchars($tr('players.col.atk_pct'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <th scope="col" class="player-history-col-num"><?= htmlspecialchars($tr('players.col.rec_pct'), ENT_QUOTES, 'UTF-8') ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($matchHistory === []): ?>
                                    <tr class="player-history-empty-row">
                                        <td colspan="4"><?= htmlspecialchars($tr('players.no_history'), ENT_QUOTES, 'UTF-8') ?></td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($matchHistory as $entry): ?>
                                        <?php
                                        $entryAtkPct = $entry->attackEfficiencyPct();
                                        $entryRecPct = $entry->receptionPositivePct();
                                        $reportHref = sprintf('%s/analytics/%d/report', $routePrefix, $entry->matchId);
                                        ?>
                                        <tr>
                                            <td class="player-history-col-match">
                                                <a class="player-history-match-link" href="<?= htmlspecialchars($reportHref, ENT_QUOTES, 'UTF-8') ?>">
                                                    <span class="player-history-match-link__title">
                                                        <?= htmlspecialchars($entry->matchTitle(), ENT_QUOTES, 'UTF-8') ?>
                                                    </span>
                                                    <span class="player-history-match-link__meta">
                                                        <?= htmlspecialchars(sprintf('%s · %s', $entry->matchDate->format('Y-m-d'), $entry->scoreLabel()), ENT_QUOTES, 'UTF-8') ?>
                                                    </span>
                                                </a>
                                            </td>
                                            <td class="player-history-col-num player-history-val">
                                                <?= (int) $entry->pointsTotal ?>
                                            </td>
                                            <td class="player-history-col-num player-history-val<?= $entryAtkPct !== null ? ' player-history-val--green' : '' ?>">
                                                <?= htmlspecialchars(PlayerDirectoryItem::formatPercent($entryAtkPct), ENT_QUOTES, 'UTF-8') ?>
                                            </td>
                                            <td class="player-history-col-num player-history-val">
                                                <?= htmlspecialchars(PlayerDirectoryItem::formatPercent($entryRecPct), ENT_QUOTES, 'UTF-8') ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php endif; ?>
        </section>
    </div>
</main>
