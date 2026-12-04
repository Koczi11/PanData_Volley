<?php

declare(strict_types=1);

namespace App\Model;

final readonly class PlayerMatchStat
{
    public function __construct(
        public int $id,
        public int $matchId,
        public ?int $playerUserId,
        public string $playerNameSnapshot,
        public ?int $jerseyNumber,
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
        public ?string $position = null,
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
            playerUserId: isset($row['player_user_id']) ? (int) $row['player_user_id'] : null,
            playerNameSnapshot: (string) $row['player_name_snapshot'],
            jerseyNumber: isset($row['jersey_number']) ? (int) $row['jersey_number'] : null,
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
            position: isset($row['position']) && (string) $row['position'] !== '' ? (string) $row['position'] : null,
        );
    }

    public function receptionPositivePct(): float
    {
        if ($this->receptionsTotal <= 0) {
            return 0.0;
        }

        return round(($this->receptionPositive / $this->receptionsTotal) * 100, 1);
    }

    public function receptionPerfectPct(): float
    {
        if ($this->receptionsTotal <= 0) {
            return 0.0;
        }

        return round(($this->receptionPerfect / $this->receptionsTotal) * 100, 1);
    }

    public function attackKillPct(): float
    {
        if ($this->attacksTotal <= 0) {
            return 0.0;
        }

        return round(($this->attackKills / $this->attacksTotal) * 100, 1);
    }

    public function attackNetEfficiencyPct(): float
    {
        if ($this->attacksTotal <= 0) {
            return 0.0;
        }

        $net = $this->attackKills - $this->attackErrors - $this->attackBlocked;
        return round(($net / $this->attacksTotal) * 100, 1);
    }

    public function positionLabel(): string
    {
        return match ($this->position) {
            'setter' => 'Setter',
            'outside_hitter' => 'Outside Hitter',
            'opposite' => 'Opposite',
            'middle_blocker' => 'Middle Blocker',
            'libero' => 'Libero',
            default => 'Player',
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'matchId' => $this->matchId,
            'playerUserId' => $this->playerUserId,
            'playerNameSnapshot' => $this->playerNameSnapshot,
            'jerseyNumber' => $this->jerseyNumber,
            'position' => $this->position,
            'positionLabel' => $this->positionLabel(),
            'setsPlayed' => $this->setsPlayed,
            'pointsTotal' => $this->pointsTotal,
            'servesTotal' => $this->servesTotal,
            'serveAces' => $this->serveAces,
            'serveErrors' => $this->serveErrors,
            'receptionsTotal' => $this->receptionsTotal,
            'receptionPositive' => $this->receptionPositive,
            'receptionPerfect' => $this->receptionPerfect,
            'receptionErrors' => $this->receptionErrors,
            'receptionPositivePct' => $this->receptionPositivePct(),
            'receptionPerfectPct' => $this->receptionPerfectPct(),
            'attacksTotal' => $this->attacksTotal,
            'attackKills' => $this->attackKills,
            'attackErrors' => $this->attackErrors,
            'attackBlocked' => $this->attackBlocked,
            'attackKillPct' => $this->attackKillPct(),
            'attackNetEfficiencyPct' => $this->attackNetEfficiencyPct(),
            'blocksKill' => $this->blocksKill,
            'digs' => $this->digs,
        ];
    }
}
