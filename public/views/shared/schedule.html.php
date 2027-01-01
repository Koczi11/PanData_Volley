<?php
/** @var array{
 *     view: string,
 *     anchorDate: string,
 *     todayDate: string,
 *     selectedDate: string,
 *     prevDate: string,
 *     nextDate: string,
 *     rangeLabel: string,
 *     mobileRangeLabel: string,
 *     days: list<array<string, mixed>>,
 *     weeks: list<list<array<string, mixed>>>,
 *     totalEventsCount: int
 * } $scheduleData */
/** @var array<string, string> $eventTypes */
/** @var array<string, string> $formValues */
/** @var array<string, string> $formErrors */

$prefix = (string) ($routePrefix ?? '/coach');
$clubLabel = (string) ($clubName ?? 'Club');
$canEdit = !empty($canEditSchedule);
$view = (string) ($scheduleData['view'] ?? 'week');
$anchorDate = (string) ($scheduleData['anchorDate'] ?? '');
$todayDate = (string) ($scheduleData['todayDate'] ?? '');
$selectedDate = (string) ($scheduleData['selectedDate'] ?? '');
$prevDate = (string) ($scheduleData['prevDate'] ?? '');
$nextDate = (string) ($scheduleData['nextDate'] ?? '');
$rangeLabel = (string) ($scheduleData['rangeLabel'] ?? '');
$mobileRangeLabel = (string) ($scheduleData['mobileRangeLabel'] ?? '');
$days = is_array($scheduleData['days'] ?? null) ? $scheduleData['days'] : [];
$weeks = is_array($scheduleData['weeks'] ?? null) ? $scheduleData['weeks'] : [];

$createCsrf = (string) ($scheduleCreateCsrfToken ?? '');
$updateCsrf = (string) ($scheduleUpdateCsrfToken ?? '');
$deleteCsrf = (string) ($scheduleDeleteCsrfToken ?? '');

$isModalOpen = $canEdit && !empty($openModal);
$activeModalMode = (string) ($modalMode ?? 'create');
$activeEditingId = isset($editingEventId) && is_int($editingEventId) ? $editingEventId : null;
$values = is_array($formValues ?? null) ? $formValues : [];
$errors = is_array($formErrors ?? null) ? $formErrors : [];

$successMessage = isset($flashSuccess) && is_string($flashSuccess) && $flashSuccess !== '' ? $flashSuccess : null;
$errorMessage = isset($flashError) && is_string($flashError) && $flashError !== '' ? $flashError : null;

$weekHref = $prefix . '/schedule?view=week&date=' . rawurlencode($anchorDate);
$monthHref = $prefix . '/schedule?view=month&date=' . rawurlencode($anchorDate);
$prevHref = $prefix . '/schedule?view=' . rawurlencode($view) . '&date=' . rawurlencode($prevDate);
$nextHref = $prefix . '/schedule?view=' . rawurlencode($view) . '&date=' . rawurlencode($nextDate);
$todayHref = $prefix . '/schedule?view=' . rawurlencode($view) . '&date=' . rawurlencode($todayDate);

$tr = isset($t) && is_callable($t) ? $t : static fn (string $k, array $p = []): string => $k;
$modalTitleText = $activeModalMode === 'edit' ? $tr('schedule.edit_event') : $tr('schedule.add_event');
$modalSubmitText = $activeModalMode === 'edit' ? $tr('schedule.save_event') : $tr('schedule.create_event');
$modalFormAction = ($activeModalMode === 'edit' && $activeEditingId !== null)
    ? sprintf('%s/schedule/%d', $prefix, $activeEditingId)
    : sprintf('%s/schedule', $prefix);
$modalDeleteAction = ($activeModalMode === 'edit' && $activeEditingId !== null)
    ? sprintf('%s/schedule/%d/delete', $prefix, $activeEditingId)
    : sprintf('%s/schedule/0/delete', $prefix);
$modalActiveCsrf = $activeModalMode === 'edit' ? $updateCsrf : $createCsrf;

$defaultEventDate = (string) ($values['event_date'] ?? $selectedDate);
$defaultStartTime = (string) ($values['start_time'] ?? '17:00');
$defaultEndTime = (string) ($values['end_time'] ?? '');
$defaultTitle = (string) ($values['title'] ?? '');
$defaultType = (string) ($values['event_type'] ?? 'training');
$defaultLocation = (string) ($values['location'] ?? '');
$defaultNotes = (string) ($values['notes'] ?? '');

$encodePayload = static function (\App\Model\ScheduleItem $item): string {
    return htmlspecialchars(
        json_encode(
            $item->toClientPayload(),
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
        ),
        ENT_QUOTES,
        'UTF-8'
    );
};
?>

<main class="app-shell schedule-page" id="main-content">
    <?php if ($successMessage !== null): ?>
        <div class="schedule-alert schedule-alert--success" role="status">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"/>
                <path d="m9 12 2 2 4-4"/>
            </svg>
            <span><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    <?php endif; ?>

    <?php if ($errorMessage !== null): ?>
        <div class="schedule-alert schedule-alert--error" role="alert">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"/>
                <line x1="12" y1="8" x2="12" y2="12"/>
                <line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            <span><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    <?php endif; ?>

    <!-- Desktop Toolbar Card -->
    <section class="schedule-toolbar" aria-label="<?= htmlspecialchars($tr('schedule.title'), ENT_QUOTES, 'UTF-8') ?>">
        <div class="schedule-toolbar__info">
            <h1 class="schedule-toolbar__title"><?= htmlspecialchars($tr('schedule.title'), ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="schedule-toolbar__subtitle">
                <?= htmlspecialchars($rangeLabel . ' · ' . $clubLabel, ENT_QUOTES, 'UTF-8') ?>
                <?php if (!$canEdit): ?>
                    <span class="schedule-readonly-badge"><?= htmlspecialchars($tr('schedule.view_only'), ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </p>
        </div>

        <div class="schedule-toolbar__controls">
            <div class="schedule-nav-group" role="group" aria-label="<?= htmlspecialchars($tr('schedule.nav_aria'), ENT_QUOTES, 'UTF-8') ?>">
                <a class="schedule-icon-btn" href="<?= htmlspecialchars($prevHref, ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars($tr('schedule.prev_aria'), ENT_QUOTES, 'UTF-8') ?>" title="<?= htmlspecialchars($tr('common.prev'), ENT_QUOTES, 'UTF-8') ?>">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m15 18-6-6 6-6"/>
                    </svg>
                </a>
                <a class="schedule-nav-today" href="<?= htmlspecialchars($todayHref, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($tr('common.today'), ENT_QUOTES, 'UTF-8') ?></a>
                <a class="schedule-icon-btn" href="<?= htmlspecialchars($nextHref, ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars($tr('schedule.next_aria'), ENT_QUOTES, 'UTF-8') ?>" title="<?= htmlspecialchars($tr('common.next'), ENT_QUOTES, 'UTF-8') ?>">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m9 18 6-6-6-6"/>
                    </svg>
                </a>
            </div>

            <nav class="schedule-view-switch" aria-label="<?= htmlspecialchars($tr('schedule.view_switch_aria'), ENT_QUOTES, 'UTF-8') ?>">
                <a
                    class="schedule-view-switch__link<?= $view === 'week' ? ' is-active' : '' ?>"
                    href="<?= htmlspecialchars($weekHref, ENT_QUOTES, 'UTF-8') ?>"
                    <?= $view === 'week' ? 'aria-current="page"' : '' ?>
                ><?= htmlspecialchars($tr('schedule.view_week'), ENT_QUOTES, 'UTF-8') ?></a>
                <a
                    class="schedule-view-switch__link<?= $view === 'month' ? ' is-active' : '' ?>"
                    href="<?= htmlspecialchars($monthHref, ENT_QUOTES, 'UTF-8') ?>"
                    <?= $view === 'month' ? 'aria-current="page"' : '' ?>
                ><?= htmlspecialchars($tr('schedule.view_month'), ENT_QUOTES, 'UTF-8') ?></a>
            </nav>

            <?php if ($canEdit): ?>
                <button type="button" class="schedule-btn schedule-btn--primary" data-schedule-open-create>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 5v14"/>
                        <path d="M5 12h14"/>
                    </svg>
                    <span><?= htmlspecialchars($tr('schedule.add_event'), ENT_QUOTES, 'UTF-8') ?></span>
                </button>
            <?php endif; ?>
        </div>
    </section>

    <!-- Mobile Compact Toolbar -->
    <section class="schedule-mobile-bar" aria-label="<?= htmlspecialchars($tr('schedule.nav_aria'), ENT_QUOTES, 'UTF-8') ?>">
        <div class="schedule-mobile-bar__top">
            <div class="schedule-mobile-bar__range-wrap">
                <span class="schedule-mobile-bar__range"><?= htmlspecialchars($mobileRangeLabel, ENT_QUOTES, 'UTF-8') ?></span>
                <div class="schedule-mobile-nav-btns">
                    <a class="schedule-icon-btn schedule-icon-btn--sm" href="<?= htmlspecialchars($prevHref, ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars($tr('schedule.prev_aria'), ENT_QUOTES, 'UTF-8') ?>">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m15 18-6-6 6-6"/>
                        </svg>
                    </a>
                    <a class="schedule-icon-btn schedule-icon-btn--sm" href="<?= htmlspecialchars($nextHref, ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars($tr('schedule.next_aria'), ENT_QUOTES, 'UTF-8') ?>">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m9 18 6-6-6-6"/>
                        </svg>
                    </a>
                </div>
            </div>

            <div class="schedule-mobile-bar__actions">
                <nav class="schedule-view-switch schedule-view-switch--sm" aria-label="<?= htmlspecialchars($tr('schedule.view_switch_aria'), ENT_QUOTES, 'UTF-8') ?>">
                    <a
                        class="schedule-view-switch__link<?= $view === 'week' ? ' is-active' : '' ?>"
                        href="<?= htmlspecialchars($weekHref, ENT_QUOTES, 'UTF-8') ?>"
                        <?= $view === 'week' ? 'aria-current="page"' : '' ?>
                    ><?= htmlspecialchars($tr('schedule.view_week'), ENT_QUOTES, 'UTF-8') ?></a>
                    <a
                        class="schedule-view-switch__link<?= $view === 'month' ? ' is-active' : '' ?>"
                        href="<?= htmlspecialchars($monthHref, ENT_QUOTES, 'UTF-8') ?>"
                        <?= $view === 'month' ? 'aria-current="page"' : '' ?>
                    ><?= htmlspecialchars($tr('schedule.view_month'), ENT_QUOTES, 'UTF-8') ?></a>
                </nav>

                <?php if ($canEdit): ?>
                    <button type="button" class="schedule-btn schedule-btn--primary schedule-btn--sm" data-schedule-open-create>
                        <span>+ <?= htmlspecialchars($tr('schedule.add_short'), ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Desktop Calendar Surface -->
    <div class="schedule-desktop-view">
        <?php if ($view === 'week'): ?>
            <section class="schedule-week-grid" aria-label="<?= htmlspecialchars($tr('schedule.week_grid_aria'), ENT_QUOTES, 'UTF-8') ?>">
                <?php foreach ($days as $day): ?>
                    <?php
                    /** @var list<\App\Model\ScheduleItem> $dayItems */
                    $dayItems = $day['items'];
                    $dayDate = (string) $day['date'];
                    $isToday = !empty($day['isToday']);
                    $hasMatch = !empty($day['hasMatch']);
                    ?>
                    <article class="schedule-day-col<?= $isToday ? ' is-today' : '' ?>">
                        <header class="schedule-day-col__head">
                            <span class="schedule-day-col__label">
                                <?= htmlspecialchars((string) $day['dayShort'] . ' ' . (string) $day['dayNumberPadded'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <div class="schedule-day-col__head-end">
                                <?php if ($hasMatch): ?>
                                    <span class="schedule-match-tag"><?= htmlspecialchars($tr('schedule.match_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                                <?php if ($canEdit): ?>
                                    <button
                                        type="button"
                                        class="schedule-day-add-btn"
                                        data-schedule-open-create-date="<?= htmlspecialchars($dayDate, ENT_QUOTES, 'UTF-8') ?>"
                                        aria-label="<?= htmlspecialchars($tr('schedule.add_on_date_aria', ['date' => $dayDate]), ENT_QUOTES, 'UTF-8') ?>"
                                        title="<?= htmlspecialchars($tr('schedule.add_on_date_aria', ['date' => $dayDate]), ENT_QUOTES, 'UTF-8') ?>"
                                    >+</button>
                                <?php endif; ?>
                            </div>
                        </header>

                        <div class="schedule-day-col__events">
                            <?php if ($dayItems === []): ?>
                                <p class="schedule-day-col__empty"><?= htmlspecialchars($tr('schedule.no_events_day'), ENT_QUOTES, 'UTF-8') ?></p>
                            <?php else: ?>
                                <?php foreach ($dayItems as $item): ?>
                                    <?php
                                    $variant = $item->visualVariant();
                                    $itemTypeLabel = $tr('schedule.type.' . $item->eventType);
                                    $metaLine = $item->location !== null && $item->location !== ''
                                        ? $item->location
                                        : ($item->badge !== null && $item->badge !== '' ? $item->badge : $itemTypeLabel);
                                    ?>
                                    <?php if ($item->source === 'match' && $item->matchId !== null): ?>
                                        <a
                                            class="schedule-event-card schedule-event-card--match"
                                            href="<?= htmlspecialchars(sprintf('%s/matches/%d', $prefix, $item->matchId), ENT_QUOTES, 'UTF-8') ?>"
                                        >
                                            <span class="schedule-event-card__time"><?= htmlspecialchars($item->shortTimeLabel(), ENT_QUOTES, 'UTF-8') ?></span>
                                            <span class="schedule-event-card__title"><?= htmlspecialchars($item->title, ENT_QUOTES, 'UTF-8') ?></span>
                                            <span class="schedule-event-card__meta"><?= htmlspecialchars($metaLine, ENT_QUOTES, 'UTF-8') ?></span>
                                        </a>
                                    <?php else: ?>
                                        <button
                                            type="button"
                                            class="schedule-event-card schedule-event-card--<?= htmlspecialchars($variant, ENT_QUOTES, 'UTF-8') ?>"
                                            <?= $canEdit ? 'data-schedule-edit' : 'data-schedule-view' ?>
                                            data-event-json="<?= $encodePayload($item) ?>"
                                        >
                                            <span class="schedule-event-card__time"><?= htmlspecialchars($item->shortTimeLabel(), ENT_QUOTES, 'UTF-8') ?></span>
                                            <span class="schedule-event-card__title"><?= htmlspecialchars($item->title, ENT_QUOTES, 'UTF-8') ?></span>
                                            <span class="schedule-event-card__meta"><?= htmlspecialchars($metaLine, ENT_QUOTES, 'UTF-8') ?></span>
                                        </button>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php else: ?>
            <section class="schedule-month" aria-label="<?= htmlspecialchars($tr('schedule.month_grid_aria'), ENT_QUOTES, 'UTF-8') ?>">
                <div class="schedule-month__weekdays" aria-hidden="true">
                    <?php for ($wd = 1; $wd <= 7; $wd++): ?>
                        <div class="schedule-month__weekday"><?= htmlspecialchars(isset($translator) && $translator !== null ? $translator->weekdayShort($wd) : (string) $wd, ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endfor; ?>
                </div>

                <div class="schedule-month__grid">
                    <?php foreach ($weeks as $weekRow): ?>
                        <?php foreach ($weekRow as $day): ?>
                            <?php
                            /** @var list<\App\Model\ScheduleItem> $dayItems */
                            $dayItems = $day['items'];
                            $dayDate = (string) $day['date'];
                            $isCurrentMonth = !empty($day['isCurrentMonth']);
                            $isToday = !empty($day['isToday']);
                            $hasMatch = !empty($day['hasMatch']);
                            $dateLabel = $isCurrentMonth
                                ? (string) $day['dayNumber']
                                : (string) $day['monthDayShort'];
                            ?>
                            <article class="schedule-month-cell<?= $isCurrentMonth ? '' : ' is-outside' ?><?= $isToday ? ' is-today' : '' ?>">
                                <header class="schedule-month-cell__head">
                                    <span class="schedule-month-cell__date"><?= htmlspecialchars($dateLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                    <div class="schedule-month-cell__head-end">
                                        <?php if ($hasMatch): ?>
                                            <span class="schedule-match-tag"><?= htmlspecialchars($tr('schedule.match_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                        <?php if ($canEdit): ?>
                                            <button
                                                type="button"
                                                class="schedule-day-add-btn"
                                                data-schedule-open-create-date="<?= htmlspecialchars($dayDate, ENT_QUOTES, 'UTF-8') ?>"
                                                aria-label="<?= htmlspecialchars($tr('schedule.add_on_date_aria', ['date' => $dayDate]), ENT_QUOTES, 'UTF-8') ?>"
                                                title="<?= htmlspecialchars($tr('schedule.add_on_date_aria', ['date' => $dayDate]), ENT_QUOTES, 'UTF-8') ?>"
                                            >+</button>
                                        <?php endif; ?>
                                    </div>
                                </header>

                                <div class="schedule-month-cell__events">
                                    <?php foreach ($dayItems as $item): ?>
                                        <?php
                                        $variant = $item->visualVariant();
                                        $metaParts = [];
                                        if ($item->eventType === 'rest' && $item->endsAt === null) {
                                            $metaParts[] = $tr('schedule.type.rest');
                                        } else {
                                            $metaParts[] = $item->startsAt->format('H:i');
                                        }
                                        if ($item->location !== null && $item->location !== '') {
                                            $metaParts[] = $item->location;
                                        }
                                        $pillMeta = implode(' · ', $metaParts);
                                        ?>
                                        <?php if ($item->source === 'match' && $item->matchId !== null): ?>
                                            <a
                                                class="schedule-month-pill schedule-month-pill--match"
                                                href="<?= htmlspecialchars(sprintf('%s/matches/%d', $prefix, $item->matchId), ENT_QUOTES, 'UTF-8') ?>"
                                            >
                                                <span class="schedule-month-pill__title"><?= htmlspecialchars($item->title, ENT_QUOTES, 'UTF-8') ?></span>
                                                <span class="schedule-month-pill__meta"><?= htmlspecialchars($pillMeta, ENT_QUOTES, 'UTF-8') ?></span>
                                            </a>
                                        <?php else: ?>
                                            <button
                                                type="button"
                                                class="schedule-month-pill schedule-month-pill--<?= htmlspecialchars($variant, ENT_QUOTES, 'UTF-8') ?>"
                                                <?= $canEdit ? 'data-schedule-edit' : 'data-schedule-view' ?>
                                                data-event-json="<?= $encodePayload($item) ?>"
                                            >
                                                <span class="schedule-month-pill__title"><?= htmlspecialchars($item->title, ENT_QUOTES, 'UTF-8') ?></span>
                                                <span class="schedule-month-pill__meta"><?= htmlspecialchars($pillMeta, ENT_QUOTES, 'UTF-8') ?></span>
                                            </button>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>

    <!-- Mobile Schedule View -->
    <div class="schedule-mobile-view">
        <?php if ($view === 'week'): ?>
            <div class="schedule-day-strip" role="group" aria-label="<?= htmlspecialchars($tr('schedule.mobile_days_aria'), ENT_QUOTES, 'UTF-8') ?>">
                <?php foreach ($days as $day): ?>
                    <?php
                    $dayDate = (string) $day['date'];
                    $isSelected = $dayDate === $selectedDate;
                    $hasEvents = !empty($day['items']);
                    $hasMatch = !empty($day['hasMatch']);
                    ?>
                    <button
                        type="button"
                        class="schedule-day-strip__btn<?= $isSelected ? ' is-selected' : '' ?><?= !empty($day['isToday']) ? ' is-today' : '' ?>"
                        data-mobile-day-btn="<?= htmlspecialchars($dayDate, ENT_QUOTES, 'UTF-8') ?>"
                        aria-pressed="<?= $isSelected ? 'true' : 'false' ?>"
                        aria-label="<?= htmlspecialchars($day['dayShort'] . ' ' . $day['monthDayShort'], ENT_QUOTES, 'UTF-8') ?>"
                    >
                        <span class="schedule-day-strip__letter"><?= htmlspecialchars((string) $day['dayLetter'], ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="schedule-day-strip__num"><?= htmlspecialchars((string) $day['dayNumberPadded'], ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="schedule-day-strip__dots" aria-hidden="true">
                            <?php if ($hasMatch): ?>
                                <span class="schedule-dot schedule-dot--match"></span>
                            <?php elseif ($hasEvents): ?>
                                <span class="schedule-dot"></span>
                            <?php endif; ?>
                        </span>
                    </button>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <section class="schedule-mini-month" aria-label="<?= htmlspecialchars($tr('schedule.mobile_days_aria'), ENT_QUOTES, 'UTF-8') ?>">
                <div class="schedule-mini-month__weekdays" aria-hidden="true">
                    <?php for ($wd = 1; $wd <= 7; $wd++): ?>
                        <span><?= htmlspecialchars(isset($translator) && $translator !== null ? $translator->weekdayLetter($wd) : (string) $wd, ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endfor; ?>
                </div>
                <div class="schedule-mini-month__grid">
                    <?php foreach ($days as $day): ?>
                        <?php
                        $dayDate = (string) $day['date'];
                        $isSelected = $dayDate === $selectedDate;
                        $isCurrentMonth = !empty($day['isCurrentMonth']);
                        $hasEvents = !empty($day['items']);
                        $hasMatch = !empty($day['hasMatch']);
                        ?>
                        <button
                            type="button"
                            class="schedule-mini-month__btn<?= $isSelected ? ' is-selected' : '' ?><?= $isCurrentMonth ? '' : ' is-outside' ?><?= !empty($day['isToday']) ? ' is-today' : '' ?>"
                            data-mobile-day-btn="<?= htmlspecialchars($dayDate, ENT_QUOTES, 'UTF-8') ?>"
                            aria-pressed="<?= $isSelected ? 'true' : 'false' ?>"
                            aria-label="<?= htmlspecialchars((string) $day['monthDayShort'], ENT_QUOTES, 'UTF-8') ?>"
                        >
                            <span><?= htmlspecialchars((string) $day['dayNumber'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?php if ($hasMatch): ?>
                                <span class="schedule-dot schedule-dot--match" aria-hidden="true"></span>
                            <?php elseif ($hasEvents): ?>
                                <span class="schedule-dot" aria-hidden="true"></span>
                            <?php endif; ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <div class="schedule-mobile-panels">
            <?php foreach ($days as $day): ?>
                <?php
                /** @var list<\App\Model\ScheduleItem> $dayItems */
                $dayItems = $day['items'];
                $dayDate = (string) $day['date'];
                $isSelected = $dayDate === $selectedDate;
                ?>
                <section
                    class="schedule-mobile-day-panel"
                    data-mobile-day-panel="<?= htmlspecialchars($dayDate, ENT_QUOTES, 'UTF-8') ?>"
                    aria-label="<?= htmlspecialchars('Sessions for ' . (string) $day['monthDayShort'], ENT_QUOTES, 'UTF-8') ?>"
                    <?= $isSelected ? '' : 'hidden' ?>
                >
                    <?php if ($dayItems === []): ?>
                        <div class="schedule-mobile-empty">
                            <p class="schedule-mobile-empty__title"><?= htmlspecialchars($tr('schedule.no_events_period'), ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="schedule-mobile-empty__meta"><?= htmlspecialchars((string) $day['dayShort'] . ', ' . (string) $day['monthDayShort'], ENT_QUOTES, 'UTF-8') ?></p>
                            <?php if ($canEdit): ?>
                                <button
                                    type="button"
                                    class="schedule-btn schedule-btn--secondary schedule-btn--sm"
                                    data-schedule-open-create-date="<?= htmlspecialchars($dayDate, ENT_QUOTES, 'UTF-8') ?>"
                                >+ <?= htmlspecialchars($tr('schedule.add_event'), ENT_QUOTES, 'UTF-8') ?></button>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <?php foreach ($dayItems as $item): ?>
                            <?php
                            $variant = $item->visualVariant();
                            $itemTypeLabel = $tr('schedule.type.' . $item->eventType);
                            $topLeft = $item->isMatch()
                                ? $item->startsAt->format('H:i') . ' · ' . $tr('schedule.matchday_label')
                                : $item->timeRangeLabel();
                            $topRight = $item->isMatch()
                                ? ($item->badge !== null && $item->badge !== '' ? $item->badge : $tr('schedule.match_badge'))
                                : ($item->location !== null && $item->location !== '' ? $item->location : $itemTypeLabel);
                            $bodyDesc = $item->isMatch()
                                ? ($item->location ?? $item->notes ?? '')
                                : ($item->notes !== null && $item->notes !== '' ? $item->notes : ($item->location ?? ''));
                            ?>
                            <?php if ($item->source === 'match' && $item->matchId !== null): ?>
                                <a
                                    class="schedule-mobile-card schedule-mobile-card--match"
                                    href="<?= htmlspecialchars(sprintf('%s/matches/%d', $prefix, $item->matchId), ENT_QUOTES, 'UTF-8') ?>"
                                >
                                    <div class="schedule-mobile-card__top">
                                        <span class="schedule-mobile-card__time"><?= htmlspecialchars($topLeft, ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="schedule-mobile-card__tag"><?= htmlspecialchars($topRight, ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <h2 class="schedule-mobile-card__title"><?= htmlspecialchars($item->title, ENT_QUOTES, 'UTF-8') ?></h2>
                                    <?php if ($bodyDesc !== ''): ?>
                                        <p class="schedule-mobile-card__desc"><?= htmlspecialchars($bodyDesc, ENT_QUOTES, 'UTF-8') ?></p>
                                    <?php endif; ?>
                                </a>
                            <?php else: ?>
                                <button
                                    type="button"
                                    class="schedule-mobile-card schedule-mobile-card--<?= htmlspecialchars($variant, ENT_QUOTES, 'UTF-8') ?>"
                                    <?= $canEdit ? 'data-schedule-edit' : 'data-schedule-view' ?>
                                    data-event-json="<?= $encodePayload($item) ?>"
                                >
                                    <div class="schedule-mobile-card__top">
                                        <span class="schedule-mobile-card__time"><?= htmlspecialchars($topLeft, ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="schedule-mobile-card__tag"><?= htmlspecialchars($topRight, ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <span class="schedule-mobile-card__title"><?= htmlspecialchars($item->title, ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php if ($bodyDesc !== ''): ?>
                                        <span class="schedule-mobile-card__desc"><?= htmlspecialchars($bodyDesc, ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </button>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>
        </div>
    </div>
</main>

<?php if ($canEdit): ?>
    <!-- Coach Create / Edit Modal -->
    <div
        class="schedule-modal"
        id="schedule-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="schedule-modal-title"
        data-create-action="<?= htmlspecialchars($prefix . '/schedule', ENT_QUOTES, 'UTF-8') ?>"
        data-update-action-template="<?= htmlspecialchars($prefix . '/schedule/__ID__', ENT_QUOTES, 'UTF-8') ?>"
        data-delete-action-template="<?= htmlspecialchars($prefix . '/schedule/__ID__/delete', ENT_QUOTES, 'UTF-8') ?>"
        data-create-csrf="<?= htmlspecialchars($createCsrf, ENT_QUOTES, 'UTF-8') ?>"
        data-update-csrf="<?= htmlspecialchars($updateCsrf, ENT_QUOTES, 'UTF-8') ?>"
        data-default-date="<?= htmlspecialchars($selectedDate, ENT_QUOTES, 'UTF-8') ?>"
        data-initial-mode="<?= htmlspecialchars($activeModalMode, ENT_QUOTES, 'UTF-8') ?>"
        data-open-on-load="<?= $isModalOpen ? 'true' : 'false' ?>"
        <?= $isModalOpen ? '' : 'hidden' ?>
    >
        <div class="schedule-modal__backdrop" data-schedule-modal-close></div>
        <div class="schedule-modal__dialog">
            <header class="schedule-modal__header">
                <h2 class="schedule-modal__title" id="schedule-modal-title" data-modal-title>
                    <?= htmlspecialchars($modalTitleText, ENT_QUOTES, 'UTF-8') ?>
                </h2>
                <button type="button" class="schedule-modal__close" data-schedule-modal-close aria-label="<?= htmlspecialchars($tr('common.close'), ENT_QUOTES, 'UTF-8') ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 6 6 18"/>
                        <path d="m6 6 12 12"/>
                    </svg>
                </button>
            </header>

            <form
                id="schedule-event-form"
                class="schedule-modal__form"
                method="POST"
                action="<?= htmlspecialchars($modalFormAction, ENT_QUOTES, 'UTF-8') ?>"
                novalidate
            >
                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($modalActiveCsrf, ENT_QUOTES, 'UTF-8') ?>" data-field-csrf>
                <input type="hidden" name="return_view" value="<?= htmlspecialchars($view, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="return_date" value="<?= htmlspecialchars($anchorDate, ENT_QUOTES, 'UTF-8') ?>">

                <div class="schedule-field">
                    <label class="schedule-label" for="schedule-title"><?= htmlspecialchars($tr('schedule.event_title'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        id="schedule-title"
                        class="schedule-input<?= isset($errors['title']) ? ' is-invalid' : '' ?>"
                        type="text"
                        name="title"
                        maxlength="160"
                        placeholder="<?= htmlspecialchars($tr('schedule.placeholder.title'), ENT_QUOTES, 'UTF-8') ?>"
                        value="<?= htmlspecialchars($defaultTitle, ENT_QUOTES, 'UTF-8') ?>"
                        required
                        data-field-title
                        <?= isset($errors['title']) ? 'aria-invalid="true" aria-describedby="schedule-title-error"' : '' ?>
                    >
                    <?php if (isset($errors['title'])): ?>
                        <p class="schedule-field__error" id="schedule-title-error" role="alert"><?= htmlspecialchars($errors['title'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </div>

                <div class="schedule-field-row">
                    <div class="schedule-field">
                        <label class="schedule-label" for="schedule-type"><?= htmlspecialchars($tr('schedule.event_type'), ENT_QUOTES, 'UTF-8') ?></label>
                        <select
                            id="schedule-type"
                            class="schedule-input<?= isset($errors['event_type']) ? ' is-invalid' : '' ?>"
                            name="event_type"
                            required
                            data-field-type
                            <?= isset($errors['event_type']) ? 'aria-invalid="true" aria-describedby="schedule-type-error"' : '' ?>
                        >
                            <?php foreach ($eventTypes as $typeKey => $typeLabel): ?>
                                <option value="<?= htmlspecialchars($typeKey, ENT_QUOTES, 'UTF-8') ?>"<?= $defaultType === $typeKey ? ' selected' : '' ?>>
                                    <?= htmlspecialchars($typeLabel, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['event_type'])): ?>
                            <p class="schedule-field__error" id="schedule-type-error" role="alert"><?= htmlspecialchars($errors['event_type'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="schedule-field">
                        <label class="schedule-label" for="schedule-date"><?= htmlspecialchars($tr('schedule.date'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input
                            id="schedule-date"
                            class="schedule-input<?= isset($errors['event_date']) ? ' is-invalid' : '' ?>"
                            type="date"
                            name="event_date"
                            value="<?= htmlspecialchars($defaultEventDate, ENT_QUOTES, 'UTF-8') ?>"
                            required
                            data-field-date
                            <?= isset($errors['event_date']) ? 'aria-invalid="true" aria-describedby="schedule-date-error"' : '' ?>
                        >
                        <?php if (isset($errors['event_date'])): ?>
                            <p class="schedule-field__error" id="schedule-date-error" role="alert"><?= htmlspecialchars($errors['event_date'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="schedule-field-row">
                    <div class="schedule-field">
                        <label class="schedule-label" for="schedule-start-time"><?= htmlspecialchars($tr('schedule.start_time'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input
                            id="schedule-start-time"
                            class="schedule-input<?= isset($errors['start_time']) ? ' is-invalid' : '' ?>"
                            type="time"
                            name="start_time"
                            value="<?= htmlspecialchars($defaultStartTime, ENT_QUOTES, 'UTF-8') ?>"
                            required
                            data-field-start-time
                            <?= isset($errors['start_time']) ? 'aria-invalid="true" aria-describedby="schedule-start-error"' : '' ?>
                        >
                        <?php if (isset($errors['start_time'])): ?>
                            <p class="schedule-field__error" id="schedule-start-error" role="alert"><?= htmlspecialchars($errors['start_time'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="schedule-field">
                        <label class="schedule-label" for="schedule-end-time"><?= htmlspecialchars($tr('schedule.optional_end'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input
                            id="schedule-end-time"
                            class="schedule-input<?= isset($errors['end_time']) ? ' is-invalid' : '' ?>"
                            type="time"
                            name="end_time"
                            value="<?= htmlspecialchars($defaultEndTime, ENT_QUOTES, 'UTF-8') ?>"
                            data-field-end-time
                            <?= isset($errors['end_time']) ? 'aria-invalid="true" aria-describedby="schedule-end-error"' : '' ?>
                        >
                        <?php if (isset($errors['end_time'])): ?>
                            <p class="schedule-field__error" id="schedule-end-error" role="alert"><?= htmlspecialchars($errors['end_time'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="schedule-field">
                    <label class="schedule-label" for="schedule-location"><?= htmlspecialchars($tr('schedule.location'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        id="schedule-location"
                        class="schedule-input<?= isset($errors['location']) ? ' is-invalid' : '' ?>"
                        type="text"
                        name="location"
                        maxlength="160"
                        placeholder="<?= htmlspecialchars($tr('schedule.placeholder.location'), ENT_QUOTES, 'UTF-8') ?>"
                        value="<?= htmlspecialchars($defaultLocation, ENT_QUOTES, 'UTF-8') ?>"
                        data-field-location
                        <?= isset($errors['location']) ? 'aria-invalid="true" aria-describedby="schedule-location-error"' : '' ?>
                    >
                    <?php if (isset($errors['location'])): ?>
                        <p class="schedule-field__error" id="schedule-location-error" role="alert"><?= htmlspecialchars($errors['location'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </div>

                <div class="schedule-field">
                    <label class="schedule-label" for="schedule-notes"><?= htmlspecialchars($tr('schedule.notes'), ENT_QUOTES, 'UTF-8') ?></label>
                    <textarea
                        id="schedule-notes"
                        class="schedule-input schedule-textarea<?= isset($errors['notes']) ? ' is-invalid' : '' ?>"
                        name="notes"
                        rows="3"
                        maxlength="2000"
                        placeholder="<?= htmlspecialchars($tr('schedule.placeholder.notes'), ENT_QUOTES, 'UTF-8') ?>"
                        data-field-notes
                        <?= isset($errors['notes']) ? 'aria-invalid="true" aria-describedby="schedule-notes-error"' : '' ?>
                    ><?= htmlspecialchars($defaultNotes, ENT_QUOTES, 'UTF-8') ?></textarea>
                    <?php if (isset($errors['notes'])): ?>
                        <p class="schedule-field__error" id="schedule-notes-error" role="alert"><?= htmlspecialchars($errors['notes'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </div>

                <div class="schedule-modal__footer-actions">
                    <button type="button" class="schedule-btn schedule-btn--secondary" data-schedule-modal-close><?= htmlspecialchars($tr('common.cancel'), ENT_QUOTES, 'UTF-8') ?></button>
                    <button type="submit" class="schedule-btn schedule-btn--primary" data-modal-submit>
                        <?= htmlspecialchars($modalSubmitText, ENT_QUOTES, 'UTF-8') ?>
                    </button>
                </div>
            </form>

            <form
                id="schedule-delete-form"
                class="schedule-modal__delete-form"
                method="POST"
                action="<?= htmlspecialchars($modalDeleteAction, ENT_QUOTES, 'UTF-8') ?>"
                data-delete-form
                <?= ($activeModalMode === 'edit' && $activeEditingId !== null) ? '' : 'hidden' ?>
            >
                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($deleteCsrf, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="return_view" value="<?= htmlspecialchars($view, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="return_date" value="<?= htmlspecialchars($anchorDate, ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" class="schedule-btn schedule-btn--danger"><?= htmlspecialchars($tr('schedule.delete_event'), ENT_QUOTES, 'UTF-8') ?></button>
            </form>
        </div>
    </div>
<?php else: ?>
    <!-- Read-Only Session Detail Modal (Analyst & Player) -->
    <div
        class="schedule-modal"
        id="schedule-detail-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="schedule-detail-title"
        hidden
    >
        <div class="schedule-modal__backdrop" data-detail-modal-close></div>
        <div class="schedule-modal__dialog">
            <header class="schedule-modal__header">
                <span class="schedule-detail-type" data-detail-type><?= htmlspecialchars($tr('schedule.view_event'), ENT_QUOTES, 'UTF-8') ?></span>
                <button type="button" class="schedule-modal__close" data-detail-modal-close aria-label="<?= htmlspecialchars($tr('common.close'), ENT_QUOTES, 'UTF-8') ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 6 6 18"/>
                        <path d="m6 6 12 12"/>
                    </svg>
                </button>
            </header>

            <div class="schedule-detail-body">
                <h2 class="schedule-detail-title" id="schedule-detail-title" data-detail-title><?= htmlspecialchars($tr('schedule.event_title'), ENT_QUOTES, 'UTF-8') ?></h2>

                <dl class="schedule-detail-meta">
                    <div class="schedule-detail-meta__row">
                        <dt><?= htmlspecialchars($tr('schedule.date'), ENT_QUOTES, 'UTF-8') ?></dt>
                        <dd data-detail-date>—</dd>
                    </div>
                    <div class="schedule-detail-meta__row">
                        <dt><?= htmlspecialchars($tr('schedule.start_time'), ENT_QUOTES, 'UTF-8') ?></dt>
                        <dd data-detail-time>—</dd>
                    </div>
                    <div class="schedule-detail-meta__row">
                        <dt><?= htmlspecialchars($tr('schedule.location'), ENT_QUOTES, 'UTF-8') ?></dt>
                        <dd data-detail-location>—</dd>
                    </div>
                </dl>

                <div class="schedule-detail-notes-wrap" data-detail-notes-wrap hidden>
                    <h3 class="schedule-label"><?= htmlspecialchars($tr('schedule.notes'), ENT_QUOTES, 'UTF-8') ?></h3>
                    <p class="schedule-detail-notes" data-detail-notes></p>
                </div>

                <div class="schedule-modal__footer-actions">
                    <button type="button" class="schedule-btn schedule-btn--secondary" data-detail-modal-close><?= htmlspecialchars($tr('common.close'), ENT_QUOTES, 'UTF-8') ?></button>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
