<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\MatchVideo;

final class PdoMatchVideoRepository implements MatchVideoRepositoryInterface
{
    private const VIDEO_COLUMNS = <<<'SQL'
        id, match_id, uploaded_by, title, camera_angle, youtube_url, youtube_video_id, duration_seconds, created_at
        SQL;

    public function __construct(private readonly \PDO $pdo)
    {
    }

    /**
     * @return list<MatchVideo>
     */
    public function findByMatchId(int $matchId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT ' . self::VIDEO_COLUMNS . '
             FROM match_videos
             WHERE match_id = :match_id
             ORDER BY created_at ASC, id ASC'
        );
        $statement->bindValue(':match_id', $matchId, \PDO::PARAM_INT);
        $statement->execute();

        $rows = $statement->fetchAll();
        if (!is_array($rows)) {
            return [];
        }

        return array_map(
            static fn (array $row): MatchVideo => MatchVideo::fromRow($row),
            $rows,
        );
    }

    /**
     * @param list<int> $matchIds
     * @return array<int, MatchVideo>
     */
    public function findPrimaryByMatchIds(array $matchIds): array
    {
        if ($matchIds === []) {
            return [];
        }

        $placeholders = [];
        $bindings = [];
        foreach (array_values(array_unique($matchIds)) as $index => $matchId) {
            $param = ':m' . $index;
            $placeholders[] = $param;
            $bindings[$param] = (int) $matchId;
        }

        $statement = $this->pdo->prepare(
            'SELECT DISTINCT ON (match_id) ' . self::VIDEO_COLUMNS . '
             FROM match_videos
             WHERE match_id IN (' . implode(', ', $placeholders) . ')
             ORDER BY match_id ASC, created_at ASC, id ASC'
        );
        foreach ($bindings as $param => $matchId) {
            $statement->bindValue($param, $matchId, \PDO::PARAM_INT);
        }
        $statement->execute();

        $rows = $statement->fetchAll();
        if (!is_array($rows)) {
            return [];
        }

        $byMatchId = [];
        foreach ($rows as $row) {
            $video = MatchVideo::fromRow($row);
            $byMatchId[$video->matchId] = $video;
        }

        return $byMatchId;
    }

    public function findByIdForClub(int $videoId, int $clubId): ?MatchVideo
    {
        $statement = $this->pdo->prepare(
            'SELECT
                mv.id,
                mv.match_id,
                mv.uploaded_by,
                mv.title,
                mv.camera_angle,
                mv.youtube_url,
                mv.youtube_video_id,
                mv.duration_seconds,
                mv.created_at
             FROM match_videos mv
             INNER JOIN matches m ON m.id = mv.match_id
             WHERE mv.id = :video_id AND m.club_id = :club_id
             LIMIT 1'
        );
        $statement->bindValue(':video_id', $videoId, \PDO::PARAM_INT);
        $statement->bindValue(':club_id', $clubId, \PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            return null;
        }

        return MatchVideo::fromRow($row);
    }

    public function create(
        int $matchId,
        ?int $uploadedBy,
        string $title,
        string $cameraAngle,
        string $youtubeUrl,
        string $youtubeVideoId,
        ?int $durationSeconds = null,
    ): MatchVideo {
        $statement = $this->pdo->prepare(
            'INSERT INTO match_videos (
                match_id, uploaded_by, title, camera_angle, youtube_url, youtube_video_id, duration_seconds
             ) VALUES (
                :match_id, :uploaded_by, :title, :camera_angle, :youtube_url, :youtube_video_id, :duration_seconds
             )
             RETURNING ' . self::VIDEO_COLUMNS
        );
        $statement->bindValue(':match_id', $matchId, \PDO::PARAM_INT);
        $statement->bindValue(':uploaded_by', $uploadedBy, $uploadedBy === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT);
        $statement->bindValue(':title', $title, \PDO::PARAM_STR);
        $statement->bindValue(':camera_angle', $cameraAngle, \PDO::PARAM_STR);
        $statement->bindValue(':youtube_url', $youtubeUrl, \PDO::PARAM_STR);
        $statement->bindValue(':youtube_video_id', $youtubeVideoId, \PDO::PARAM_STR);
        $statement->bindValue(
            ':duration_seconds',
            $durationSeconds,
            $durationSeconds === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT
        );
        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            throw new \RuntimeException('Failed to create match video.');
        }

        return MatchVideo::fromRow($row);
    }

    public function replaceSingleForMatch(
        int $matchId,
        ?int $uploadedBy,
        string $title,
        string $youtubeUrl,
        string $youtubeVideoId,
    ): MatchVideo {
        $existing = $this->findByMatchId($matchId);
        if ($existing === []) {
            return $this->create(
                matchId: $matchId,
                uploadedBy: $uploadedBy,
                title: $title,
                cameraAngle: 'main',
                youtubeUrl: $youtubeUrl,
                youtubeVideoId: $youtubeVideoId,
                durationSeconds: null,
            );
        }

        $keepId = $existing[0]->id;

        if (count($existing) > 1) {
            $deleteExtras = $this->pdo->prepare(
                'DELETE FROM match_videos WHERE match_id = :match_id AND id <> :keep_id'
            );
            $deleteExtras->bindValue(':match_id', $matchId, \PDO::PARAM_INT);
            $deleteExtras->bindValue(':keep_id', $keepId, \PDO::PARAM_INT);
            $deleteExtras->execute();
        }

        $update = $this->pdo->prepare(
            'UPDATE match_videos
                SET title            = :title,
                    camera_angle     = :camera_angle,
                    youtube_url      = :youtube_url,
                    youtube_video_id = :youtube_video_id,
                    duration_seconds = NULL
              WHERE id = :id AND match_id = :match_id
             RETURNING ' . self::VIDEO_COLUMNS
        );
        $update->bindValue(':id', $keepId, \PDO::PARAM_INT);
        $update->bindValue(':match_id', $matchId, \PDO::PARAM_INT);
        $update->bindValue(':title', $title, \PDO::PARAM_STR);
        $update->bindValue(':camera_angle', 'main', \PDO::PARAM_STR);
        $update->bindValue(':youtube_url', $youtubeUrl, \PDO::PARAM_STR);
        $update->bindValue(':youtube_video_id', $youtubeVideoId, \PDO::PARAM_STR);
        $update->execute();

        $row = $update->fetch();
        if (!is_array($row)) {
            throw new \RuntimeException('Failed to update match video.');
        }

        return MatchVideo::fromRow($row);
    }

    public function delete(int $videoId, int $matchId): bool
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM match_videos WHERE id = :id AND match_id = :match_id'
        );
        $statement->bindValue(':id', $videoId, \PDO::PARAM_INT);
        $statement->bindValue(':match_id', $matchId, \PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() > 0;
    }

    public function deleteAllForMatch(int $matchId): int
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM match_videos WHERE match_id = :match_id'
        );
        $statement->bindValue(':match_id', $matchId, \PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount();
    }
}
