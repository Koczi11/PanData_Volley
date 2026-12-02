<?php

declare(strict_types=1);

namespace App\Model;

final readonly class PlatformSummary
{
    public function __construct(
        public int $clubsTotal,
        public int $activeClubsCount,
        public int $inactiveClubsCount,
        public int $usersTotal,
        public int $superAdminsCount,
        public int $adminsCount,
        public int $coachesCount,
        public int $analystsCount,
        public int $playersCount,
        public int $matchesCount,
        public int $videosCount,
    ) {
    }
}
