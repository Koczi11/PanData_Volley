<?php

declare(strict_types=1);

namespace App\Model;

final readonly class ClubOverview
{
    public function __construct(
        public int $clubId,
        public string $clubName,
        public string $shortName,
        public string $slug,
        public string $city,
        public ?string $league,
        public bool $isActive,
        public int $usersTotal,
        public int $adminsCount,
        public int $coachesCount,
        public int $analystsCount,
        public int $playersCount,
        public int $matchesCount,
        public int $videosCount,
        public ?\DateTimeImmutable $lastActivityAt,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        $lastActivityRaw = $row['last_activity_at'] ?? null;

        return new self(
            clubId: (int) $row['club_id'],
            clubName: (string) $row['club_name'],
            shortName: (string) $row['short_name'],
            slug: (string) $row['slug'],
            city: (string) $row['city'],
            league: isset($row['league']) && $row['league'] !== '' ? (string) $row['league'] : null,
            isActive: filter_var($row['is_active'] ?? false, FILTER_VALIDATE_BOOL),
            usersTotal: (int) ($row['users_total'] ?? 0),
            adminsCount: (int) ($row['admins_count'] ?? 0),
            coachesCount: (int) ($row['coaches_count'] ?? 0),
            analystsCount: (int) ($row['analysts_count'] ?? 0),
            playersCount: (int) ($row['players_count'] ?? 0),
            matchesCount: (int) ($row['matches_count'] ?? 0),
            videosCount: (int) ($row['videos_count'] ?? 0),
            lastActivityAt: is_string($lastActivityRaw) && trim($lastActivityRaw) !== ''
                ? new \DateTimeImmutable($lastActivityRaw)
                : null,
        );
    }
}
