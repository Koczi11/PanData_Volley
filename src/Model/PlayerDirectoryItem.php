<?php

declare(strict_types=1);

namespace App\Model;

final readonly class PlayerDirectoryItem
{
    public function __construct(
        public int $userId,
        public string $firstName,
        public string $lastName,
        public string $email,
        public ?string $avatarPath,
        public bool $isAccountActive,
        public ?int $jerseyNumber,
        public string $position,
        public ?int $heightCm,
        public ?int $reachAttackCm,
        public ?int $reachBlockCm,
        public string $dominantHand,
        public ?\DateTimeImmutable $birthDate,
        public string $status,
        public int $matchesPlayed,
        public int $setsPlayed,
        public int $pointsTotal,
        public int $servesTotal,
        public int $serveAces,
        public int $serveErrors,
        public int $receptionsTotal,
        public int $receptionPositive,
        public int $receptionPerfect,
        public int $receptionErrors,
        public int $attacksTotal,
        public int $attackKills,
        public int $attackErrors,
        public int $attackBlocked,
        public int $blocksKill,
        public int $digs,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        $birthDateRaw = $row['birth_date'] ?? null;
        $avatarRaw = $row['avatar_path'] ?? null;

        return new self(
            userId: (int) $row['user_id'],
            firstName: (string) $row['first_name'],
            lastName: (string) $row['last_name'],
            email: (string) $row['email'],
            avatarPath: is_string($avatarRaw) && trim($avatarRaw) !== '' ? trim($avatarRaw) : null,
            isAccountActive: filter_var($row['is_active'] ?? true, FILTER_VALIDATE_BOOL),
            jerseyNumber: isset($row['jersey_number']) ? (int) $row['jersey_number'] : null,
            position: (string) $row['position'],
            heightCm: isset($row['height_cm']) ? (int) $row['height_cm'] : null,
            reachAttackCm: isset($row['reach_attack_cm']) ? (int) $row['reach_attack_cm'] : null,
            reachBlockCm: isset($row['reach_block_cm']) ? (int) $row['reach_block_cm'] : null,
            dominantHand: (string) ($row['dominant_hand'] ?? 'right'),
            birthDate: is_string($birthDateRaw) && $birthDateRaw !== ''
                ? new \DateTimeImmutable($birthDateRaw)
                : null,
            status: (string) ($row['status'] ?? 'active'),
            matchesPlayed: (int) ($row['matches_played'] ?? 0),
            setsPlayed: (int) ($row['sets_played'] ?? 0),
            pointsTotal: (int) ($row['points_total'] ?? 0),
            servesTotal: (int) ($row['serves_total'] ?? 0),
            serveAces: (int) ($row['serve_aces'] ?? 0),
            serveErrors: (int) ($row['serve_errors'] ?? 0),
            receptionsTotal: (int) ($row['receptions_total'] ?? 0),
            receptionPositive: (int) ($row['reception_positive'] ?? 0),
            receptionPerfect: (int) ($row['reception_perfect'] ?? 0),
            receptionErrors: (int) ($row['reception_errors'] ?? 0),
            attacksTotal: (int) ($row['attacks_total'] ?? 0),
            attackKills: (int) ($row['attack_kills'] ?? 0),
            attackErrors: (int) ($row['attack_errors'] ?? 0),
            attackBlocked: (int) ($row['attack_blocked'] ?? 0),
            blocksKill: (int) ($row['blocks_kill'] ?? 0),
            digs: (int) ($row['digs'] ?? 0),
        );
    }

    public function fullName(): string
    {
        return trim($this->firstName . ' ' . $this->lastName);
    }

    public function jerseyLabel(): string
    {
        return $this->jerseyNumber !== null ? '#' . $this->jerseyNumber : '—';
    }

    public function positionLabel(): string
    {
        return match ($this->position) {
            'setter' => 'Setter',
            'outside_hitter' => 'Outside Hitter',
            'opposite' => 'Opposite',
            'middle_blocker' => 'Middle Blocker',
            'libero' => 'Libero',
            default => ucfirst(str_replace('_', ' ', $this->position)),
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'active' => 'Active',
            'injured' => 'Injured',
            'inactive' => 'Inactive',
            'suspended' => 'Suspended',
            default => ucfirst(str_replace('_', ' ', $this->status)),
        };
    }

    public function dominantHandLabel(): string
    {
        return match ($this->dominantHand) {
            'left' => 'Left-handed',
            'ambidextrous' => 'Ambidextrous',
            default => 'Right-handed',
        };
    }

    public function attackEfficiencyPct(): ?float
    {
        if ($this->attacksTotal <= 0) {
            return null;
        }

        return round(($this->attackKills / $this->attacksTotal) * 100, 1);
    }

    public function receptionPositivePct(): ?float
    {
        if ($this->receptionsTotal <= 0) {
            return null;
        }

        return round(($this->receptionPositive / $this->receptionsTotal) * 100, 1);
    }

    public static function formatPercent(?float $pct): string
    {
        if ($pct === null) {
            return '—';
        }

        return rtrim(rtrim(number_format($pct, 1, '.', ''), '0'), '.') . '%';
    }

    public function searchText(): string
    {
        $jerseyTokens = $this->jerseyNumber !== null
            ? '#' . $this->jerseyNumber . ' ' . $this->jerseyNumber
            : '';

        return mb_strtolower(trim(implode(' ', [
            $jerseyTokens,
            $this->fullName(),
            $this->positionLabel(),
            $this->statusLabel(),
        ])));
    }
}
