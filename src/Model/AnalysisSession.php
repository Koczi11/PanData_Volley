<?php

declare(strict_types=1);

namespace App\Model;

final readonly class AnalysisSession
{
    /**
     * @param array<string, mixed> $lineup
     */
    public function __construct(
        public int $matchId,
        public ?int $matchVideoId,
        public string $startingServer,
        public int $currentSet,
        public int $currentRotation,
        public string $currentServer,
        public array $lineup,
        public string $status,
        public ?int $updatedBy,
        public \DateTimeImmutable $createdAt,
        public \DateTimeImmutable $updatedAt,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        $rawLineup = $row['lineup_json'] ?? [];
        if (is_string($rawLineup)) {
            $decoded = json_decode($rawLineup, true);
            $lineup = is_array($decoded) ? $decoded : [];
        } elseif (is_array($rawLineup)) {
            $lineup = $rawLineup;
        } else {
            $lineup = [];
        }

        return new self(
            matchId: (int) $row['match_id'],
            matchVideoId: isset($row['match_video_id']) ? (int) $row['match_video_id'] : null,
            startingServer: (string) ($row['starting_server'] ?? 'club'),
            currentSet: (int) ($row['current_set'] ?? 1),
            currentRotation: (int) ($row['current_rotation'] ?? 1),
            currentServer: (string) ($row['current_server'] ?? 'club'),
            lineup: $lineup,
            status: (string) ($row['status'] ?? 'setup'),
            updatedBy: isset($row['updated_by']) ? (int) $row['updated_by'] : null,
            createdAt: new \DateTimeImmutable((string) $row['created_at']),
            updatedAt: new \DateTimeImmutable((string) $row['updated_at']),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $publicLineup = $this->lineup;
        unset($publicLineup['_history']);

        return [
            'matchId' => $this->matchId,
            'matchVideoId' => $this->matchVideoId,
            'startingServer' => $this->startingServer,
            'currentSet' => $this->currentSet,
            'currentRotation' => $this->currentRotation,
            'currentServer' => $this->currentServer,
            'lineup' => $publicLineup,
            'status' => $this->status,
            'updatedBy' => $this->updatedBy,
            'createdAt' => $this->createdAt->format(\DateTimeInterface::ATOM),
            'updatedAt' => $this->updatedAt->format(\DateTimeInterface::ATOM),
        ];
    }
}
