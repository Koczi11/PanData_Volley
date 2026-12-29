<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\ScheduleEvent;

final class PdoScheduleRepository implements ScheduleRepositoryInterface
{
    private const COLUMNS = <<<'SQL'
        id,
        club_id,
        title,
        event_type,
        starts_at,
        ends_at,
        location,
        notes,
        created_by,
        created_at,
        updated_at
        SQL;

    public function __construct(private readonly \PDO $pdo)
    {
    }

    /**
     * @return list<ScheduleEvent>
     */
    public function findByClubBetween(
        int $clubId,
        \DateTimeImmutable $rangeStart,
        \DateTimeImmutable $rangeEndExclusive,
    ): array {
        $statement = $this->pdo->prepare(
            'SELECT ' . self::COLUMNS . '
             FROM club_schedule_events
             WHERE club_id = :club_id
               AND starts_at >= :range_start
               AND starts_at < :range_end
             ORDER BY starts_at ASC, id ASC'
        );
        $statement->bindValue(':club_id', $clubId, \PDO::PARAM_INT);
        $statement->bindValue(':range_start', $rangeStart->format(\DateTimeInterface::ATOM), \PDO::PARAM_STR);
        $statement->bindValue(':range_end', $rangeEndExclusive->format(\DateTimeInterface::ATOM), \PDO::PARAM_STR);
        $statement->execute();

        $rows = $statement->fetchAll();
        if (!is_array($rows) || $rows === []) {
            return [];
        }

        return array_map(
            static fn (array $row): ScheduleEvent => ScheduleEvent::fromRow($row),
            $rows,
        );
    }

    public function findByIdForClub(int $eventId, int $clubId): ?ScheduleEvent
    {
        $statement = $this->pdo->prepare(
            'SELECT ' . self::COLUMNS . '
             FROM club_schedule_events
             WHERE id = :id AND club_id = :club_id
             LIMIT 1'
        );
        $statement->bindValue(':id', $eventId, \PDO::PARAM_INT);
        $statement->bindValue(':club_id', $clubId, \PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            return null;
        }

        return ScheduleEvent::fromRow($row);
    }

    public function findNextMatchEventForClub(int $clubId, \DateTimeImmutable $referenceTime): ?ScheduleEvent
    {
        $statement = $this->pdo->prepare(
            'SELECT ' . self::COLUMNS . '
             FROM club_schedule_events
             WHERE club_id = :club_id
               AND event_type = \'match\'
               AND starts_at >= :reference_time
             ORDER BY starts_at ASC, id ASC
             LIMIT 1'
        );
        $statement->bindValue(':club_id', $clubId, \PDO::PARAM_INT);
        $statement->bindValue(':reference_time', $referenceTime->format(\DateTimeInterface::ATOM), \PDO::PARAM_STR);
        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            return null;
        }

        return ScheduleEvent::fromRow($row);
    }

    public function create(
        int $clubId,
        string $title,
        string $eventType,
        \DateTimeImmutable $startsAt,
        ?\DateTimeImmutable $endsAt,
        ?string $location,
        ?string $notes,
        ?int $createdBy,
    ): ScheduleEvent {
        $statement = $this->pdo->prepare(
            'INSERT INTO club_schedule_events (
                club_id, title, event_type, starts_at, ends_at, location, notes, created_by
             ) VALUES (
                :club_id, :title, :event_type, :starts_at, :ends_at, :location, :notes, :created_by
             )
             RETURNING ' . self::COLUMNS
        );

        $statement->bindValue(':club_id', $clubId, \PDO::PARAM_INT);
        $statement->bindValue(':title', $title, \PDO::PARAM_STR);
        $statement->bindValue(':event_type', $eventType, \PDO::PARAM_STR);
        $statement->bindValue(':starts_at', $startsAt->format(\DateTimeInterface::ATOM), \PDO::PARAM_STR);

        if ($endsAt === null) {
            $statement->bindValue(':ends_at', null, \PDO::PARAM_NULL);
        } else {
            $statement->bindValue(':ends_at', $endsAt->format(\DateTimeInterface::ATOM), \PDO::PARAM_STR);
        }

        if ($location === null) {
            $statement->bindValue(':location', null, \PDO::PARAM_NULL);
        } else {
            $statement->bindValue(':location', $location, \PDO::PARAM_STR);
        }

        if ($notes === null) {
            $statement->bindValue(':notes', null, \PDO::PARAM_NULL);
        } else {
            $statement->bindValue(':notes', $notes, \PDO::PARAM_STR);
        }

        if ($createdBy === null) {
            $statement->bindValue(':created_by', null, \PDO::PARAM_NULL);
        } else {
            $statement->bindValue(':created_by', $createdBy, \PDO::PARAM_INT);
        }

        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            throw new \RuntimeException('Failed to create schedule event.');
        }

        return ScheduleEvent::fromRow($row);
    }

    public function updateForClub(
        int $eventId,
        int $clubId,
        string $title,
        string $eventType,
        \DateTimeImmutable $startsAt,
        ?\DateTimeImmutable $endsAt,
        ?string $location,
        ?string $notes,
    ): ?ScheduleEvent {
        $statement = $this->pdo->prepare(
            'UPDATE club_schedule_events
             SET title = :title,
                 event_type = :event_type,
                 starts_at = :starts_at,
                 ends_at = :ends_at,
                 location = :location,
                 notes = :notes
             WHERE id = :id AND club_id = :club_id
             RETURNING ' . self::COLUMNS
        );

        $statement->bindValue(':id', $eventId, \PDO::PARAM_INT);
        $statement->bindValue(':club_id', $clubId, \PDO::PARAM_INT);
        $statement->bindValue(':title', $title, \PDO::PARAM_STR);
        $statement->bindValue(':event_type', $eventType, \PDO::PARAM_STR);
        $statement->bindValue(':starts_at', $startsAt->format(\DateTimeInterface::ATOM), \PDO::PARAM_STR);

        if ($endsAt === null) {
            $statement->bindValue(':ends_at', null, \PDO::PARAM_NULL);
        } else {
            $statement->bindValue(':ends_at', $endsAt->format(\DateTimeInterface::ATOM), \PDO::PARAM_STR);
        }

        if ($location === null) {
            $statement->bindValue(':location', null, \PDO::PARAM_NULL);
        } else {
            $statement->bindValue(':location', $location, \PDO::PARAM_STR);
        }

        if ($notes === null) {
            $statement->bindValue(':notes', null, \PDO::PARAM_NULL);
        } else {
            $statement->bindValue(':notes', $notes, \PDO::PARAM_STR);
        }

        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            return null;
        }

        return ScheduleEvent::fromRow($row);
    }

    public function deleteForClub(int $eventId, int $clubId): bool
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM club_schedule_events
             WHERE id = :id AND club_id = :club_id'
        );
        $statement->bindValue(':id', $eventId, \PDO::PARAM_INT);
        $statement->bindValue(':club_id', $clubId, \PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() > 0;
    }
}
