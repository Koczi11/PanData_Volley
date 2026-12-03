<?php

declare(strict_types=1);

namespace App\Model;

final readonly class MatchSet
{
    public function __construct(
        public int $id,
        public int $matchId,
        public int $setNumber,
        public int $clubPoints,
        public int $opponentPoints,
        public ?int $durationMinutes,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) $row['id'],
            matchId: (int) $row['match_id'],
            setNumber: (int) $row['set_number'],
            clubPoints: (int) ($row['club_points'] ?? 0),
            opponentPoints: (int) ($row['opponent_points'] ?? 0),
            durationMinutes: isset($row['duration_minutes']) ? (int) $row['duration_minutes'] : null,
        );
    }

    public function scoreLabel(): string
    {
        return sprintf('%d:%d', $this->clubPoints, $this->opponentPoints);
    }

    public function isClubWin(): bool
    {
        return $this->clubPoints > $this->opponentPoints;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'matchId' => $this->matchId,
            'setNumber' => $this->setNumber,
            'clubPoints' => $this->clubPoints,
            'opponentPoints' => $this->opponentPoints,
            'scoreLabel' => $this->scoreLabel(),
            'isClubWin' => $this->isClubWin(),
            'durationMinutes' => $this->durationMinutes,
        ];
    }
}
