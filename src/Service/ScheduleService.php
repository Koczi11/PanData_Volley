<?php

declare(strict_types=1);

namespace App\Service;

use App\Enum\UserRole;
use App\Http\BadRequestException;
use App\Http\ForbiddenException;
use App\Http\NotFoundException;
use App\I18n\Translator;
use App\Model\ScheduleEvent;
use App\Model\ScheduleItem;
use App\Model\User;
use App\Repository\AuditLogRepositoryInterface;
use App\Repository\MatchRepositoryInterface;
use App\Repository\ScheduleRepositoryInterface;

final class ScheduleService
{
    public const DISPLAY_TIMEZONE = 'Europe/Warsaw';
    public const ALLOWED_VIEWS = ['week', 'month'];
    public const ALLOWED_EVENT_TYPES = ['training', 'match', 'video_session', 'gym', 'rest', 'other'];
    public const EVENT_TYPE_LABELS = ScheduleEvent::TYPE_LABELS;

    public function __construct(
        private readonly \PDO $pdo,
        private readonly ScheduleRepositoryInterface $scheduleEvents,
        private readonly MatchRepositoryInterface $matches,
        private readonly AuditLogRepositoryInterface $auditLogs,
        private readonly ?Translator $translator = null,
    ) {
    }

    public function canEditSchedule(User $actor): bool
    {
        return $actor->clubId !== null && $actor->role === UserRole::Coach;
    }

    /**
     * @return array{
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
     * }
     */
    public function getScheduleViewData(
        int $clubId,
        string $view = 'week',
        ?string $dateParam = null,
    ): array {
        $normalizedView = strtolower(trim($view));
        if ($normalizedView === '') {
            $normalizedView = 'week';
        }
        if (!in_array($normalizedView, self::ALLOWED_VIEWS, true)) {
            throw new BadRequestException('Query parameter "view" must be "week" or "month".');
        }

        $tz = new \DateTimeZone(self::DISPLAY_TIMEZONE);
        $today = new \DateTimeImmutable('today', $tz);
        $hasExplicitDate = $dateParam !== null && trim($dateParam) !== '';
        $anchor = $hasExplicitDate ? $this->parseAnchorDate(trim($dateParam), $tz) : $today;

        if ($normalizedView === 'week') {
            $isoDow = (int) $anchor->format('N');
            $rangeStart = $anchor->modify(sprintf('-%d days', $isoDow - 1));
            $rangeEndExclusive = $rangeStart->modify('+7 days');
            $lastDay = $rangeStart->modify('+6 days');
            $prevDate = $rangeStart->modify('-7 days')->format('Y-m-d');
            $nextDate = $rangeStart->modify('+7 days')->format('Y-m-d');
            $rangeLabel = $this->formatWeekRangeLabel($rangeStart, $lastDay);
            $mobileRangeLabel = strtoupper($rangeLabel);
            $monthNumber = (int) $anchor->format('m');
            $monthYear = (int) $anchor->format('Y');
            $totalCells = 7;
        } else {
            $monthStart = $anchor->setDate((int) $anchor->format('Y'), (int) $anchor->format('m'), 1);
            $offset = (int) $monthStart->format('N') - 1;
            $rangeStart = $monthStart->modify(sprintf('-%d days', $offset));
            $rangeEndExclusive = $rangeStart->modify('+42 days');
            $prevDate = $monthStart->modify('-1 month')->format('Y-m-d');
            $nextDate = $monthStart->modify('+1 month')->format('Y-m-d');
            $rangeLabel = $this->translator !== null
                ? $this->translator->formatMonthYear($monthStart)
                : $monthStart->format('F Y');
            $mobileRangeLabel = $this->translator !== null
                ? $this->translator->formatShortMonthYear($monthStart)
                : strtoupper($monthStart->format('M Y'));
            $monthNumber = (int) $monthStart->format('m');
            $monthYear = (int) $monthStart->format('Y');
            $totalCells = 42;
        }

        $itemsByDate = $this->loadMergedItemsByDate($clubId, $rangeStart, $rangeEndExclusive, $tz);
        $todayKey = $today->format('Y-m-d');

        $days = [];
        $totalEventsCount = 0;
        $firstItemDateInScope = null;
        $firstDayInScope = null;

        for ($i = 0; $i < $totalCells; $i++) {
            $current = $rangeStart->modify(sprintf('+%d days', $i));
            $dateKey = $current->format('Y-m-d');
            $dayItems = $itemsByDate[$dateKey] ?? [];
            $hasMatch = false;
            foreach ($dayItems as $item) {
                if ($item->isMatch()) {
                    $hasMatch = true;
                    break;
                }
            }

            $isCurrentMonth = $normalizedView === 'week'
                ? true
                : ((int) $current->format('m') === $monthNumber && (int) $current->format('Y') === $monthYear);

            if ($isCurrentMonth && $firstDayInScope === null) {
                $firstDayInScope = $dateKey;
            }
            if ($isCurrentMonth && $dayItems !== [] && $firstItemDateInScope === null) {
                $firstItemDateInScope = $dateKey;
            }

            $totalEventsCount += count($dayItems);
            $isoDow = (int) $current->format('N');
            $dayShort = $this->translator !== null
                ? $this->translator->weekdayShort($isoDow)
                : strtoupper($current->format('D'));
            $dayLetter = $this->translator !== null
                ? $this->translator->weekdayLetter($isoDow)
                : substr($dayShort, 0, 1);
            $monthDayShort = $this->translator !== null
                ? $this->translator->formatShortMonthDay($current)
                : $current->format('M j');

            $days[] = [
                'date' => $dateKey,
                'dayShort' => $dayShort,
                'dayLetter' => $dayLetter,
                'dayNumberPadded' => $current->format('d'),
                'dayNumber' => (int) $current->format('j'),
                'monthDayShort' => $monthDayShort,
                'isCurrentMonth' => $isCurrentMonth,
                'isToday' => $dateKey === $todayKey,
                'hasMatch' => $hasMatch,
                'items' => $dayItems,
            ];
        }

        $selectedDate = $this->resolveSelectedDate(
            days: $days,
            anchorDate: $anchor->format('Y-m-d'),
            todayDate: $todayKey,
            hasExplicitDate: $hasExplicitDate,
            firstItemDateInScope: $firstItemDateInScope,
            firstDayInScope: $firstDayInScope ?? $rangeStart->format('Y-m-d'),
        );

        return [
            'view' => $normalizedView,
            'anchorDate' => $anchor->format('Y-m-d'),
            'todayDate' => $todayKey,
            'selectedDate' => $selectedDate,
            'prevDate' => $prevDate,
            'nextDate' => $nextDate,
            'rangeLabel' => $rangeLabel,
            'mobileRangeLabel' => $mobileRangeLabel,
            'days' => $days,
            'weeks' => array_chunk($days, 7),
            'totalEventsCount' => $totalEventsCount,
        ];
    }

    /**
     * Reusable helper returning Monday–Sunday schedule data for the given anchor date (used by Stage 9.5 Home dashboards).
     *
     * @return list<array<string, mixed>>
     */
    public function getWeekDays(int $clubId, ?\DateTimeImmutable $anchorDate = null): array
    {
        $dateParam = $anchorDate?->setTimezone(new \DateTimeZone(self::DISPLAY_TIMEZONE))->format('Y-m-d');
        $data = $this->getScheduleViewData($clubId, 'week', $dateParam);

        return $data['days'];
    }

    /**
     * @param array<string, mixed> $input
     */
    public function createEvent(
        array $input,
        User $actor,
        ?string $ipAddress = null,
    ): ScheduleEvent {
        if (!$this->canEditSchedule($actor)) {
            throw new ForbiddenException('Only club coaches can modify the team schedule.');
        }

        assert($actor->clubId !== null);

        $validated = $this->validateEventInput($input);

        $this->pdo->beginTransaction();

        try {
            $event = $this->scheduleEvents->create(
                clubId: $actor->clubId,
                title: $validated['title'],
                eventType: $validated['event_type'],
                startsAt: $validated['starts_at'],
                endsAt: $validated['ends_at'],
                location: $validated['location'],
                notes: $validated['notes'],
                createdBy: $actor->id,
            );

            $this->auditLogs->log(
                userId: $actor->id,
                clubId: $actor->clubId,
                action: 'schedule_event.created',
                entityType: 'club_schedule_events',
                entityId: $event->id,
                ipAddress: $ipAddress,
                metadata: [
                    'title' => $event->title,
                    'event_type' => $event->eventType,
                    'starts_at' => $event->startsAt->format(\DateTimeInterface::ATOM),
                ],
            );

            $this->pdo->commit();

            return $event;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * @param array<string, mixed> $input
     */
    public function updateEvent(
        int $eventId,
        array $input,
        User $actor,
        ?string $ipAddress = null,
    ): ScheduleEvent {
        if (!$this->canEditSchedule($actor)) {
            throw new ForbiddenException('Only club coaches can modify the team schedule.');
        }

        assert($actor->clubId !== null);

        $existing = $this->scheduleEvents->findByIdForClub($eventId, $actor->clubId);
        if ($existing === null) {
            throw new NotFoundException('Schedule event not found.');
        }

        $validated = $this->validateEventInput($input);

        $this->pdo->beginTransaction();

        try {
            $updated = $this->scheduleEvents->updateForClub(
                eventId: $existing->id,
                clubId: $actor->clubId,
                title: $validated['title'],
                eventType: $validated['event_type'],
                startsAt: $validated['starts_at'],
                endsAt: $validated['ends_at'],
                location: $validated['location'],
                notes: $validated['notes'],
            );
            if ($updated === null) {
                throw new NotFoundException('Schedule event not found.');
            }

            $this->auditLogs->log(
                userId: $actor->id,
                clubId: $actor->clubId,
                action: 'schedule_event.updated',
                entityType: 'club_schedule_events',
                entityId: $updated->id,
                ipAddress: $ipAddress,
                metadata: [
                    'title' => $updated->title,
                    'event_type' => $updated->eventType,
                    'starts_at' => $updated->startsAt->format(\DateTimeInterface::ATOM),
                ],
            );

            $this->pdo->commit();

            return $updated;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    public function deleteEvent(
        int $eventId,
        User $actor,
        ?string $ipAddress = null,
    ): ScheduleEvent {
        if (!$this->canEditSchedule($actor)) {
            throw new ForbiddenException('Only club coaches can modify the team schedule.');
        }

        assert($actor->clubId !== null);

        $existing = $this->scheduleEvents->findByIdForClub($eventId, $actor->clubId);
        if ($existing === null) {
            throw new NotFoundException('Schedule event not found.');
        }

        $this->pdo->beginTransaction();

        try {
            $deleted = $this->scheduleEvents->deleteForClub($existing->id, $actor->clubId);
            if (!$deleted) {
                throw new NotFoundException('Schedule event not found.');
            }

            $this->auditLogs->log(
                userId: $actor->id,
                clubId: $actor->clubId,
                action: 'schedule_event.deleted',
                entityType: 'club_schedule_events',
                entityId: $existing->id,
                ipAddress: $ipAddress,
                metadata: [
                    'title' => $existing->title,
                    'event_type' => $existing->eventType,
                ],
            );

            $this->pdo->commit();

            return $existing;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * @param array<string, mixed> $input
     * @return array{
     *     title: string,
     *     event_type: string,
     *     starts_at: \DateTimeImmutable,
     *     ends_at: ?\DateTimeImmutable,
     *     location: ?string,
     *     notes: ?string
     * }
     */
    private function validateEventInput(array $input): array
    {
        $tz = new \DateTimeZone(self::DISPLAY_TIMEZONE);
        $errors = [];

        $title = trim((string) ($input['title'] ?? ''));
        $titleLen = mb_strlen($title);
        if ($titleLen < 2 || $titleLen > 160) {
            $errors['title'] = 'Session title must be between 2 and 160 characters.';
        }

        $eventType = strtolower(trim((string) ($input['event_type'] ?? '')));
        if (!in_array($eventType, self::ALLOWED_EVENT_TYPES, true)) {
            $errors['event_type'] = 'Select a valid session type.';
        }

        $rawDate = trim((string) ($input['event_date'] ?? ''));
        $parsedDate = $rawDate !== '' ? \DateTimeImmutable::createFromFormat('!Y-m-d', $rawDate, $tz) : false;
        if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $rawDate) {
            $errors['event_date'] = 'Provide a valid date (YYYY-MM-DD).';
            $parsedDate = null;
        }

        $rawStartTime = trim((string) ($input['start_time'] ?? ''));
        $startsAt = null;
        if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $rawStartTime)) {
            $errors['start_time'] = 'Provide a valid start time (HH:MM).';
        } elseif ($parsedDate !== null) {
            $startsAt = \DateTimeImmutable::createFromFormat('!Y-m-d H:i', $rawDate . ' ' . $rawStartTime, $tz);
            if ($startsAt === false) {
                $errors['start_time'] = 'Provide a valid start time (HH:MM).';
                $startsAt = null;
            }
        }

        $rawEndTime = trim((string) ($input['end_time'] ?? ''));
        $endsAt = null;
        if ($rawEndTime !== '') {
            if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $rawEndTime)) {
                $errors['end_time'] = 'Provide a valid end time (HH:MM).';
            } elseif ($parsedDate !== null) {
                $candidateEnd = \DateTimeImmutable::createFromFormat('!Y-m-d H:i', $rawDate . ' ' . $rawEndTime, $tz);
                if ($candidateEnd === false) {
                    $errors['end_time'] = 'Provide a valid end time (HH:MM).';
                } elseif ($startsAt !== null && $candidateEnd < $startsAt) {
                    $errors['end_time'] = 'End time cannot be earlier than start time.';
                } else {
                    $endsAt = $candidateEnd;
                }
            }
        }

        $rawLocation = trim((string) ($input['location'] ?? ''));
        $location = $rawLocation !== '' ? $rawLocation : null;
        if ($location !== null && mb_strlen($location) > 160) {
            $errors['location'] = 'Location must not exceed 160 characters.';
        }

        $rawNotes = trim((string) ($input['notes'] ?? ''));
        $notes = $rawNotes !== '' ? $rawNotes : null;
        if ($notes !== null && mb_strlen($notes) > 2000) {
            $errors['notes'] = 'Notes must not exceed 2000 characters.';
        }

        if ($errors !== []) {
            throw new ScheduleValidationException('Please correct the highlighted schedule fields.', $errors);
        }

        assert($startsAt !== null);

        return [
            'title' => $title,
            'event_type' => $eventType,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'location' => $location,
            'notes' => $notes,
        ];
    }

    /**
     * @return array<string, list<ScheduleItem>>
     */
    private function loadMergedItemsByDate(
        int $clubId,
        \DateTimeImmutable $rangeStart,
        \DateTimeImmutable $rangeEndExclusive,
        \DateTimeZone $tz,
    ): array {
        $itemsByDate = [];

        foreach ($this->scheduleEvents->findByClubBetween($clubId, $rangeStart, $rangeEndExclusive) as $event) {
            $item = ScheduleItem::fromScheduleEvent($event, $tz);
            $itemsByDate[$item->dateKey()][] = $item;
        }

        foreach ($this->matches->findByClubBetween($clubId, $rangeStart, $rangeEndExclusive) as $match) {
            $item = ScheduleItem::fromMatch($match, $tz);
            $itemsByDate[$item->dateKey()][] = $item;
        }

        foreach ($itemsByDate as $dateKey => $dayItems) {
            usort(
                $dayItems,
                static function (ScheduleItem $a, ScheduleItem $b): int {
                    $tsDiff = $a->startsAt->getTimestamp() <=> $b->startsAt->getTimestamp();
                    if ($tsDiff !== 0) {
                        return $tsDiff;
                    }

                    $matchDiff = ($b->isMatch() ? 1 : 0) <=> ($a->isMatch() ? 1 : 0);
                    if ($matchDiff !== 0) {
                        return $matchDiff;
                    }

                    return $a->sourceId <=> $b->sourceId;
                }
            );
            $itemsByDate[$dateKey] = $dayItems;
        }

        return $itemsByDate;
    }

    private function parseAnchorDate(string $rawDate, \DateTimeZone $tz): \DateTimeImmutable
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $rawDate, $tz);
        if ($parsed === false || $parsed->format('Y-m-d') !== $rawDate) {
            throw new BadRequestException('Query parameter "date" must be a valid YYYY-MM-DD date.');
        }

        return $parsed;
    }

    private function formatWeekRangeLabel(\DateTimeImmutable $start, \DateTimeImmutable $end): string
    {
        if ($this->translator !== null) {
            return $this->translator->formatWeekRange($start, $end);
        }

        if ($start->format('Y') !== $end->format('Y')) {
            return sprintf('%s – %s', $start->format('M j, Y'), $end->format('M j, Y'));
        }

        return sprintf('%s – %s, %s', $start->format('M j'), $end->format('M j'), $end->format('Y'));
    }

    /**
     * @param list<array<string, mixed>> $days
     */
    private function resolveSelectedDate(
        array $days,
        string $anchorDate,
        string $todayDate,
        bool $hasExplicitDate,
        ?string $firstItemDateInScope,
        string $firstDayInScope,
    ): string {
        $datesInRange = [];
        foreach ($days as $day) {
            $datesInRange[] = (string) $day['date'];
        }

        if ($hasExplicitDate && in_array($anchorDate, $datesInRange, true)) {
            return $anchorDate;
        }

        if (in_array($todayDate, $datesInRange, true)) {
            return $todayDate;
        }

        if ($firstItemDateInScope !== null) {
            return $firstItemDateInScope;
        }

        return $firstDayInScope;
    }
}
