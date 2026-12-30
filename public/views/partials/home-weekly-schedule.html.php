<?php
/** @var array<string, mixed> $dashboard */
$tr = isset($t) && is_callable($t) ? $t : static fn (string $k, array $p = []): string => $k;
$weekly = is_array($dashboard['weeklySchedule'] ?? null) ? $dashboard['weeklySchedule'] : [];
$rangeLabel = (string) ($weekly['rangeLabel'] ?? '');
$scheduleClubName = (string) ($weekly['clubName'] ?? ($clubName ?? 'Club'));
$todayDisplayDate = (string) ($weekly['todayDisplayDate'] ?? '');
$days = is_array($weekly['days'] ?? null) ? $weekly['days'] : [];
$todayDay = is_array($weekly['todayDay'] ?? null) ? $weekly['todayDay'] : null;
$nextUpcomingDay = is_array($weekly['nextUpcomingDay'] ?? null) ? $weekly['nextUpcomingDay'] : null;
$prefix = (string) ($routePrefix ?? '');

$resolveItemHref = static function (\App\Model\ScheduleItem $item, string $dayDate) use ($prefix): string {
    if ($item->source === 'match' && $item->matchId !== null) {
        return sprintf('%s/matches/%d', $prefix, $item->matchId);
    }

    return sprintf('%s/schedule?view=week&date=%s', $prefix, rawurlencode($dayDate));
};
?>

<section class="home-schedule" aria-label="Team schedule">
    <!-- Desktop 7-column Weekly Strip -->
    <div class="home-schedule-desktop">
        <header class="home-schedule__header">
            <h2 class="home-schedule__title"><?= htmlspecialchars($tr('schedule.title'), ENT_QUOTES, 'UTF-8') ?></h2>
            <p class="home-schedule__subtitle">
                <?= htmlspecialchars($rangeLabel . ' · ' . $scheduleClubName, ENT_QUOTES, 'UTF-8') ?>
            </p>
        </header>

        <div class="home-week-grid">
            <?php foreach ($days as $day): ?>
                <?php
                /** @var list<\App\Model\ScheduleItem> $dayItems */
                $dayItems = is_array($day['items'] ?? null) ? $day['items'] : [];
                $dayDate = (string) ($day['date'] ?? '');
                $dayShort = (string) ($day['dayShort'] ?? '');
                $dayNumPadded = (string) ($day['dayNumberPadded'] ?? '');
                $isToday = !empty($day['isToday']);
                $hasMatch = !empty($day['hasMatch']);
                ?>
                <article class="home-day-col<?= $isToday ? ' is-today' : '' ?>">
                    <header class="home-day-col__head">
                        <span class="home-day-col__label">
                            <?= htmlspecialchars($dayShort . ' ' . $dayNumPadded, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <?php if ($hasMatch): ?>
                            <span class="home-match-tag"><?= htmlspecialchars($tr('schedule.match_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </header>

                    <div class="home-day-col__events">
                        <?php if ($dayItems === []): ?>
                            <p class="home-day-col__empty"><?= htmlspecialchars($tr('schedule.no_events_day'), ENT_QUOTES, 'UTF-8') ?></p>
                        <?php else: ?>
                            <?php foreach ($dayItems as $item): ?>
                                <?php
                                $variant = $item->visualVariant();
                                $metaLine = $item->location !== null && $item->location !== ''
                                    ? $item->location
                                    : ($item->badge !== null && $item->badge !== '' ? $item->badge : $item->eventTypeLabel());
                                ?>
                                <a
                                    class="home-event-card home-event-card--<?= htmlspecialchars($variant, ENT_QUOTES, 'UTF-8') ?>"
                                    href="<?= htmlspecialchars($resolveItemHref($item, $dayDate), ENT_QUOTES, 'UTF-8') ?>"
                                >
                                    <span class="home-event-card__time"><?= htmlspecialchars($item->shortTimeLabel(), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="home-event-card__title"><?= htmlspecialchars($item->title, ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="home-event-card__meta"><?= htmlspecialchars($metaLine, ENT_QUOTES, 'UTF-8') ?></span>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Mobile Today / Next Event View -->
    <div class="home-schedule-mobile">
        <header class="home-schedule__header">
            <h2 class="home-schedule__title"><?= htmlspecialchars($tr('common.today'), ENT_QUOTES, 'UTF-8') ?></h2>
            <p class="home-schedule__subtitle">
                <?= htmlspecialchars($todayDisplayDate . ' · ' . $scheduleClubName, ENT_QUOTES, 'UTF-8') ?>
            </p>
        </header>

        <?php
        /** @var list<\App\Model\ScheduleItem> $todayItems */
        $todayItems = is_array($todayDay['items'] ?? null) ? $todayDay['items'] : [];
        $todayDateKey = (string) ($todayDay['date'] ?? '');
        $todayLabel = trim((string) ($todayDay['dayShort'] ?? '') . ' ' . (string) ($todayDay['dayNumberPadded'] ?? ''));
        $todayHasMatch = !empty($todayDay['hasMatch']);
        ?>
        <div class="home-today-box">
            <div class="home-today-box__head">
                <span class="home-today-box__date"><?= htmlspecialchars($todayLabel, ENT_QUOTES, 'UTF-8') ?></span>
                <?php if ($todayHasMatch): ?>
                    <span class="home-match-tag">Match</span>
                <?php endif; ?>
            </div>

            <?php if ($todayItems !== []): ?>
                <div class="home-today-box__events">
                    <?php foreach ($todayItems as $item): ?>
                        <?php
                        $variant = $item->visualVariant();
                        $topLeft = $item->isMatch()
                            ? $item->startsAt->format('H:i') . ' · MATCHDAY'
                            : $item->timeRangeLabel();
                        $topRight = $item->isMatch()
                            ? ($item->badge !== null && $item->badge !== '' ? $item->badge : 'Match')
                            : $item->eventTypeLabel();
                        $desc = $item->location !== null && $item->location !== ''
                            ? $item->location
                            : ($item->notes ?? '');
                        ?>
                        <a
                            class="home-today-event home-today-event--<?= htmlspecialchars($variant, ENT_QUOTES, 'UTF-8') ?>"
                            href="<?= htmlspecialchars($resolveItemHref($item, $todayDateKey), ENT_QUOTES, 'UTF-8') ?>"
                        >
                            <div class="home-today-event__top">
                                <span class="home-today-event__time"><?= htmlspecialchars($topLeft, ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="home-today-event__tag"><?= htmlspecialchars($topRight, ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <span class="home-today-event__title"><?= htmlspecialchars($item->title, ENT_QUOTES, 'UTF-8') ?></span>
                            <?php if ($desc !== ''): ?>
                                <span class="home-today-event__desc"><?= htmlspecialchars($desc, ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="home-today-empty">
                    <p class="home-today-empty__text"><?= htmlspecialchars($tr('home.no_events_today'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>

                <?php if ($nextUpcomingDay !== null): ?>
                    <?php
                    /** @var list<\App\Model\ScheduleItem> $nextItems */
                    $nextItems = is_array($nextUpcomingDay['items'] ?? null) ? $nextUpcomingDay['items'] : [];
                    $firstNextItem = $nextItems[0] ?? null;
                    $nextDateKey = (string) ($nextUpcomingDay['date'] ?? '');
                    $nextLabel = trim((string) ($nextUpcomingDay['dayShort'] ?? '') . ' ' . (string) ($nextUpcomingDay['dayNumberPadded'] ?? ''));
                    ?>
                    <?php if ($firstNextItem instanceof \App\Model\ScheduleItem): ?>
                        <?php
                        $nextVariant = $firstNextItem->visualVariant();
                        $nextMeta = $firstNextItem->location !== null && $firstNextItem->location !== ''
                            ? $firstNextItem->location
                            : $firstNextItem->eventTypeLabel();
                        ?>
                        <a
                            class="home-today-event home-today-event--<?= htmlspecialchars($nextVariant, ENT_QUOTES, 'UTF-8') ?>"
                            href="<?= htmlspecialchars($resolveItemHref($firstNextItem, $nextDateKey), ENT_QUOTES, 'UTF-8') ?>"
                        >
                            <div class="home-today-event__top">
                                <span class="home-today-event__time">
                                    <?= htmlspecialchars('NEXT UP · ' . $nextLabel . ' · ' . $firstNextItem->shortTimeLabel(), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <span class="home-today-event__tag">
                                    <?= htmlspecialchars($firstNextItem->isMatch() ? ($firstNextItem->badge ?: 'Match') : $firstNextItem->eventTypeLabel(), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </div>
                            <span class="home-today-event__title"><?= htmlspecialchars($firstNextItem->title, ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="home-today-event__desc"><?= htmlspecialchars($nextMeta, ENT_QUOTES, 'UTF-8') ?></span>
                        </a>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</section>
