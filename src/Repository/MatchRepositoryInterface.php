<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\MatchEntity;
use App\Model\MatchSet;
use App\Model\MatchSummary;

interface MatchRepositoryInterface
{
    /**
     * @return list<MatchSummary>
     */
    public function findByClubFiltered(
        int $clubId,
        ?string $search = null,
        ?string $season = null,
        ?string $status = null,
    ): array;

    /**
     * @return list<MatchEntity>
     */
    public function findByClubBetween(
        int $clubId,
        \DateTimeImmutable $rangeStart,
        \DateTimeImmutable $rangeEndExclusive,
    ): array;

    public function findByIdForClub(int $matchId, int $clubId): ?MatchEntity;

    public function findNextUpcomingForClub(int $clubId, \DateTimeImmutable $referenceTime): ?MatchEntity;

    /**
     * @return list<string>
     */
    public function findDistinctSeasonsByClub(int $clubId): array;

    /**
     * @return list<MatchSet>
     */
    public function findSetsByMatchId(int $matchId): array;

    public function create(
        int $clubId,
        string $opponentName,
        string $competition,
        string $season,
        \DateTimeImmutable $matchDate,
        ?string $location,
        bool $isHome,
        string $status,
        ?string $notes,
        ?int $createdBy,
    ): MatchEntity;

    public function updateForClub(
        int $matchId,
        int $clubId,
        string $opponentName,
        string $competition,
        string $season,
        \DateTimeImmutable $matchDate,
        ?string $location,
        bool $isHome,
        string $status,
        ?string $notes,
    ): ?MatchEntity;

    /**
     * @param list<array{set_number: int, club_points: int, opponent_points: int, duration_minutes: ?int}> $sets
     * @return list<MatchSet>
     */
    public function replaceSetsForMatch(int $matchId, array $sets): array;

    public function deleteForClub(int $matchId, int $clubId): bool;
}
