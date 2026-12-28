<?php

declare(strict_types=1);

namespace App\Model;

final readonly class ScheduleItem
{
    public function __construct(
        public string $source,
        public int $sourceId,
        public int $clubId,
        public string $title,
        public string $eventType,
        public \DateTimeImmutable $startsAt,
        public ?\DateTimeImmutable $endsAt,
        public ?string $location,
        public ?string $notes,
        public ?string $badge,
        public ?int $matchId,
        public ?string $matchStatus,
        public ?string $scoreLabel,
        public bool $isEditable,
    ) {
    }

    public static function fromScheduleEvent(ScheduleEvent $event, \DateTimeZone $tz): self
    {
        return new self(
            source: 'schedule',
            sourceId: $event->id,
            clubId: $event->clubId,
            title: $event->title,
            eventType: $event->eventType,
            startsAt: $event->startsAt->setTimezone($tz),
            endsAt: $event->endsAt?->setTimezone($tz),
            location: $event->location,
            notes: $event->notes,
            badge: null,
            matchId: null,
            matchStatus: null,
            scoreLabel: null,
            isEditable: true,
        );
    }

    public static function fromMatch(MatchEntity $match, \DateTimeZone $tz): self
    {
        return new self(
            source: 'match',
            sourceId: $match->id,
            clubId: $match->clubId,
            title: 'vs ' . $match->opponentName,
            eventType: 'match',
            startsAt: $match->matchDate->setTimezone($tz),
            endsAt: null,
            location: $match->location,
            notes: $match->notes,
            badge: $match->competition,
            matchId: $match->id,
            matchStatus: $match->status,
            scoreLabel: $match->scoreLabel(),
            isEditable: false,
        );
    }

    public function dateKey(): string
    {
        return $this->startsAt->format('Y-m-d');
    }

    public function isMatch(): bool
    {
        return $this->source === 'match' || $this->eventType === 'match';
    }

    public function visualVariant(): string
    {
        if ($this->isMatch()) {
            return 'match';
        }

        if ($this->eventType === 'gym') {
            return 'gym';
        }

        if ($this->eventType === 'rest') {
            return 'rest';
        }

        return 'default';
    }

    public function shortTimeLabel(): string
    {
        if ($this->eventType === 'rest' && $this->endsAt === null) {
            return 'Rest';
        }

        return $this->startsAt->format('H:i');
    }

    public function timeRangeLabel(): string
    {
        if ($this->eventType === 'rest' && $this->endsAt === null) {
            return 'Rest Day';
        }

        $startLabel = $this->startsAt->format('H:i');
        if ($this->endsAt === null) {
            return $startLabel;
        }

        $endLabel = $this->endsAt->format('H:i');
        if ($endLabel === $startLabel) {
            return $startLabel;
        }

        return sprintf('%s – %s', $startLabel, $endLabel);
    }

    public function eventTypeLabel(): string
    {
        return ScheduleEvent::TYPE_LABELS[$this->eventType] ?? 'Other';
    }

    /**
     * @return array<string, mixed>
     */
    public function toClientPayload(): array
    {
        return [
            'source' => $this->source,
            'id' => $this->sourceId,
            'title' => $this->title,
            'event_type' => $this->eventType,
            'event_type_label' => $this->eventTypeLabel(),
            'event_date' => $this->startsAt->format('Y-m-d'),
            'start_time' => $this->startsAt->format('H:i'),
            'end_time' => $this->endsAt?->format('H:i') ?? '',
            'time_range' => $this->timeRangeLabel(),
            'location' => $this->location ?? '',
            'notes' => $this->notes ?? '',
            'badge' => $this->badge ?? '',
            'is_editable' => $this->isEditable,
            'match_id' => $this->matchId,
        ];
    }
}
