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

    public function findByIdForClub(int $matchId, int $clubId): ?MatchEntity;

    /**
     * @return list<string>
     */
    public function findDistinctSeasonsByClub(int $clubId): array;

    /**
     * @return list<MatchSet>
     */
    public function findSetsByMatchId(int $matchId): array;
}
