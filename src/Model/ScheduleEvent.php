<?php

declare(strict_types=1);

namespace App\Model;

final readonly class ScheduleEvent
{
    public const TYPE_LABELS = [
        'training' => 'Training',
        'match' => 'Match',
        'video_session' => 'Video Review',
        'gym' => 'Recovery / Gym',
        'rest' => 'Rest Day',
        'other' => 'Other',
    ];

    public function __construct(
        public int $id,
        public int $clubId,
        public string $title,
        public string $eventType,
        public \DateTimeImmutable $startsAt,
        public ?\DateTimeImmutable $endsAt,
        public ?string $location,
        public ?string $notes,
        public ?int $createdBy,
        public \DateTimeImmutable $createdAt,
        public \DateTimeImmutable $updatedAt,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) $row['id'],
            clubId: (int) $row['club_id'],
            title: (string) $row['title'],
            eventType: (string) ($row['event_type'] ?? 'other'),
            startsAt: new \DateTimeImmutable((string) $row['starts_at']),
            endsAt: isset($row['ends_at']) && $row['ends_at'] !== null && $row['ends_at'] !== ''
                ? new \DateTimeImmutable((string) $row['ends_at'])
                : null,
            location: isset($row['location']) && $row['location'] !== null ? (string) $row['location'] : null,
            notes: isset($row['notes']) && $row['notes'] !== null ? (string) $row['notes'] : null,
            createdBy: isset($row['created_by']) && $row['created_by'] !== null ? (int) $row['created_by'] : null,
            createdAt: new \DateTimeImmutable((string) $row['created_at']),
            updatedAt: new \DateTimeImmutable((string) $row['updated_at']),
        );
    }

    public function eventTypeLabel(): string
    {
        return self::TYPE_LABELS[$this->eventType] ?? 'Other';
    }
}
