<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\PlayerProfile;

interface PlayerProfileRepositoryInterface
{
    public function findByUserId(int $userId): ?PlayerProfile;

    /**
     * @return array<int, PlayerProfile> Keyed by user_id
     */
    public function findByClubId(int $clubId): array;

    public function upsert(
        int $userId,
        ?int $jerseyNumber,
        string $position,
        ?int $heightCm,
        ?int $reachAttackCm,
        ?int $reachBlockCm,
        string $dominantHand,
        ?\DateTimeImmutable $birthDate,
        string $status,
    ): PlayerProfile;
}
