<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\MatchVideo;

interface MatchVideoRepositoryInterface
{
    /**
     * @return list<MatchVideo>
     */
    public function findByMatchId(int $matchId): array;

    /**
     * @param list<int> $matchIds
     * @return array<int, MatchVideo>
     */
    public function findPrimaryByMatchIds(array $matchIds): array;

    public function findByIdForClub(int $videoId, int $clubId): ?MatchVideo;

    public function create(
        int $matchId,
        ?int $uploadedBy,
        string $title,
        string $cameraAngle,
        string $youtubeUrl,
        string $youtubeVideoId,
        ?int $durationSeconds = null,
    ): MatchVideo;

    public function replaceSingleForMatch(
        int $matchId,
        ?int $uploadedBy,
        string $title,
        string $youtubeUrl,
        string $youtubeVideoId,
    ): MatchVideo;

    public function delete(int $videoId, int $matchId): bool;

    public function deleteAllForMatch(int $matchId): int;
}
