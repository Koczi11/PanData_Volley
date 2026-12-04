<?php

declare(strict_types=1);

namespace App\Model;

final readonly class ClubPlayer
{
    public function __construct(
        public int $userId,
        public string $firstName,
        public string $lastName,
        public string $email,
        public bool $isActive,
        public ?int $jerseyNumber,
        public string $position,
        public ?int $heightCm,
        public ?int $reachAttackCm,
        public ?int $reachBlockCm,
        public string $dominantHand,
        public ?\DateTimeImmutable $birthDate,
        public string $status,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        $birthDateRaw = $row['birth_date'] ?? null;

        return new self(
            userId: (int) $row['user_id'],
            firstName: (string) $row['first_name'],
            lastName: (string) $row['last_name'],
            email: (string) $row['email'],
            isActive: filter_var($row['is_active'] ?? true, FILTER_VALIDATE_BOOL),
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
        );
    }

    public function fullName(): string
    {
        return trim($this->firstName . ' ' . $this->lastName);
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

    public function positionShort(): string
    {
        return match ($this->position) {
            'setter' => 'S',
            'outside_hitter' => 'OH',
            'opposite' => 'OPP',
            'middle_blocker' => 'MB',
            'libero' => 'L',
            default => 'PL',
        };
    }

    public function isEligibleForLineup(): bool
    {
        return $this->isActive && $this->status === 'active';
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'userId' => $this->userId,
            'firstName' => $this->firstName,
            'lastName' => $this->lastName,
            'fullName' => $this->fullName(),
            'email' => $this->email,
            'isActive' => $this->isActive,
            'jerseyNumber' => $this->jerseyNumber,
            'position' => $this->position,
            'positionLabel' => $this->positionLabel(),
            'positionShort' => $this->positionShort(),
            'heightCm' => $this->heightCm,
            'reachAttackCm' => $this->reachAttackCm,
            'reachBlockCm' => $this->reachBlockCm,
            'dominantHand' => $this->dominantHand,
            'birthDate' => $this->birthDate?->format('Y-m-d'),
            'status' => $this->status,
            'isEligibleForLineup' => $this->isEligibleForLineup(),
        ];
    }
}
