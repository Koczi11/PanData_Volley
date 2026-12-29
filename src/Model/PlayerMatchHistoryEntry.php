<?php

declare(strict_types=1);

namespace App\Model;

final readonly class PlayerMatchHistoryEntry
{
    public function __construct(
        public int $matchId,
        public string $opponentName,
        public string $competition,
        public string $season,
        public \DateTimeImmutable $matchDate,
        public bool $isHome,
        public int $clubSetsWon,
        public int $opponentSetsWon,
        public int $setsPlayed,
        public int $pointsTotal,
        public int $attacksTotal,
        public int $attackKills,
        public int $attackErrors,
        public int $attackBlocked,
        public int $receptionsTotal,
        public int $receptionPositive,
        public int $receptionPerfect,
        public int $receptionErrors,
        public int $serveAces,
        public int $blocksKill,
        public int $digs,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            matchId: (int) $row['match_id'],
            opponentName: (string) $row['opponent_name'],
            competition: (string) $row['competition'],
            season: (string) $row['season'],
            matchDate: new \DateTimeImmutable((string) $row['match_date']),
            isHome: filter_var($row['is_home'] ?? true, FILTER_VALIDATE_BOOL),
            clubSetsWon: (int) ($row['club_sets_won'] ?? 0),
            opponentSetsWon: (int) ($row['opponent_sets_won'] ?? 0),
            setsPlayed: (int) ($row['sets_played'] ?? 0),
            pointsTotal: (int) ($row['points_total'] ?? 0),
            attacksTotal: (int) ($row['attacks_total'] ?? 0),
            attackKills: (int) ($row['attack_kills'] ?? 0),
            attackErrors: (int) ($row['attack_errors'] ?? 0),
            attackBlocked: (int) ($row['attack_blocked'] ?? 0),
            receptionsTotal: (int) ($row['receptions_total'] ?? 0),
            receptionPositive: (int) ($row['reception_positive'] ?? 0),
            receptionPerfect: (int) ($row['reception_perfect'] ?? 0),
            receptionErrors: (int) ($row['reception_errors'] ?? 0),
            serveAces: (int) ($row['serve_aces'] ?? 0),
            blocksKill: (int) ($row['blocks_kill'] ?? 0),
            digs: (int) ($row['digs'] ?? 0),
        );
    }

    public function matchTitle(): string
    {
        return 'vs ' . $this->opponentName;
    }

    public function scoreLabel(): string
    {
        return sprintf('%d:%d', $this->clubSetsWon, $this->opponentSetsWon);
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
}
