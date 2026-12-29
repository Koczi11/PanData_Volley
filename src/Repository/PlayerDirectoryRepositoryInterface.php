<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\PlayerDirectoryItem;
use App\Model\PlayerMatchHistoryEntry;

interface PlayerDirectoryRepositoryInterface
{
    public function countClubPlayers(int $clubId): int;

    /**
     * @return list<PlayerDirectoryItem>
     */
    public function findClubSquadFiltered(
        int $clubId,
        ?string $search = null,
        ?string $position = null,
        ?string $status = null,
    ): array;

    public function findClubPlayerById(int $clubId, int $playerUserId): ?PlayerDirectoryItem;

    /**
     * @return list<PlayerMatchHistoryEntry>
     */
    public function findMatchHistoryForClubPlayer(int $clubId, int $playerUserId): array;
}
