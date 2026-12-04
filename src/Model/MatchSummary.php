<?php

declare(strict_types=1);

namespace App\Model;

final readonly class MatchSummary
{
    /**
     * @param list<MatchSet> $sets
     */
    public function __construct(
        public MatchEntity $match,
        public array $sets,
        public int $videosCount,
        public int $eventsCount,
        public int $playerStatsCount,
        public string $analysisStatus,
    ) {
    }

    public static function deriveAnalysisStatus(
        string $matchStatus,
        int $eventsCount,
        int $playerStatsCount,
        ?string $sessionStatus = null,
    ): string {
        if ($sessionStatus === 'completed') {
            return 'completed';
        }

        if ($sessionStatus === 'in_progress') {
            return 'in_progress';
        }

        if ($eventsCount === 0 && $playerStatsCount === 0) {
            return 'not_started';
        }

        if ($matchStatus === 'finished') {
            return 'completed';
        }

        return 'in_progress';
    }

    public function analysisStatusLabel(): string
    {
        return match ($this->analysisStatus) {
            'completed' => 'Completed',
            'in_progress' => 'In Progress',
            default => 'Not Started',
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_merge($this->match->toArray(), [
            'matchDateFormatted' => $this->match->matchDate->format('Y-m-d H:i'),
            'sets' => array_map(static fn (MatchSet $set): array => $set->toArray(), $this->sets),
            'videosCount' => $this->videosCount,
            'eventsCount' => $this->eventsCount,
            'playerStatsCount' => $this->playerStatsCount,
            'analysisStatus' => $this->analysisStatus,
            'analysisStatusLabel' => $this->analysisStatusLabel(),
        ]);
    }
}
