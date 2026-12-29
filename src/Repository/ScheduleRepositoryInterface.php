<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\ScheduleEvent;

interface ScheduleRepositoryInterface
{
    /**
     * @return list<ScheduleEvent>
     */
    public function findByClubBetween(
        int $clubId,
        \DateTimeImmutable $rangeStart,
        \DateTimeImmutable $rangeEndExclusive,
    ): array;

    public function findByIdForClub(int $eventId, int $clubId): ?ScheduleEvent;

    public function findNextMatchEventForClub(int $clubId, \DateTimeImmutable $referenceTime): ?ScheduleEvent;

    public function create(
        int $clubId,
        string $title,
        string $eventType,
        \DateTimeImmutable $startsAt,
        ?\DateTimeImmutable $endsAt,
        ?string $location,
        ?string $notes,
        ?int $createdBy,
    ): ScheduleEvent;

    public function updateForClub(
        int $eventId,
        int $clubId,
        string $title,
        string $eventType,
        \DateTimeImmutable $startsAt,
        ?\DateTimeImmutable $endsAt,
        ?string $location,
        ?string $notes,
    ): ?ScheduleEvent;

    public function deleteForClub(int $eventId, int $clubId): bool;
}
