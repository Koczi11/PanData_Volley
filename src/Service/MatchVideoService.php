<?php

declare(strict_types=1);

namespace App\Service;

use App\Enum\UserRole;
use App\Http\ForbiddenException;
use App\Http\NotFoundException;
use App\Model\MatchVideo;
use App\Model\User;
use App\Repository\AuditLogRepositoryInterface;
use App\Repository\MatchRepositoryInterface;
use App\Repository\MatchVideoRepositoryInterface;

final class MatchVideoService
{
    public const ALLOWED_CAMERA_ANGLES = [
        'main',
        'behind_court',
        'sideline',
        'tactical',
        'broadcast',
        'other',
    ];

    public function __construct(
        private readonly \PDO $pdo,
        private readonly MatchRepositoryInterface $matches,
        private readonly MatchVideoRepositoryInterface $videos,
        private readonly AuditLogRepositoryInterface $auditLogs,
        private readonly YouTubeService $youtube,
    ) {
    }

    public function canManageVideos(User $actor): bool
    {
        return $actor->clubId !== null && in_array(
            $actor->role,
            [UserRole::ClubAdmin, UserRole::Coach, UserRole::Analyst],
            true
        );
    }

    /**
     * @param array<string, mixed> $input
     */
    public function addVideo(
        int $matchId,
        array $input,
        User $actor,
        ?string $ipAddress = null,
    ): MatchVideo {
        if (!$this->canManageVideos($actor)) {
            throw new ForbiddenException('Only club staff can link match videos.');
        }

        assert($actor->clubId !== null);

        $match = $this->matches->findByIdForClub($matchId, $actor->clubId);
        if ($match === null) {
            throw new NotFoundException('Match not found.');
        }

        $errors = [];

        $title = trim((string) ($input['title'] ?? ''));
        $isQuickAdd = !empty($input['quick_add']);
        if ($title === '' && $isQuickAdd) {
            $title = mb_substr(sprintf('vs %s — YouTube Feed', $match->opponentName), 0, 200);
        }

        $cameraAngle = strtolower(trim((string) ($input['camera_angle'] ?? 'main')));
        if ($cameraAngle === '') {
            $cameraAngle = 'main';
        }
        $rawUrl = trim((string) ($input['youtube_url'] ?? ''));
        $rawDuration = trim((string) ($input['duration_seconds'] ?? ''));

        if (mb_strlen($title) < 2 || mb_strlen($title) > 200) {
            $errors['title'] = 'Video title must be between 2 and 200 characters.';
        }

        if (!in_array($cameraAngle, self::ALLOWED_CAMERA_ANGLES, true)) {
            $errors['camera_angle'] = 'Select a valid camera angle.';
        }

        $videoId = '';
        try {
            $videoId = $this->youtube->extractVideoId($rawUrl);
        } catch (InvalidYouTubeUrlException $exception) {
            $errors['youtube_url'] = $exception->getMessage();
        }

        $durationSeconds = null;
        if ($rawDuration !== '') {
            $parsedDuration = filter_var($rawDuration, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => 43200],
            ]);
            if ($parsedDuration === false) {
                $errors['duration_seconds'] = 'Duration must be between 1 and 43200 seconds.';
            } else {
                $durationSeconds = $parsedDuration;
            }
        }

        if ($errors !== []) {
            throw new MatchVideoValidationException('Please correct the highlighted fields.', $errors);
        }

        $canonicalUrl = $this->youtube->normalizeWatchUrl($videoId);

        $this->pdo->beginTransaction();

        try {
            $video = $this->videos->create(
                matchId: $match->id,
                uploadedBy: $actor->id,
                title: $title,
                cameraAngle: $cameraAngle,
                youtubeUrl: $canonicalUrl,
                youtubeVideoId: $videoId,
                durationSeconds: $durationSeconds,
            );

            $this->auditLogs->log(
                userId: $actor->id,
                clubId: $actor->clubId,
                action: 'match_video.added',
                entityType: 'match_videos',
                entityId: $video->id,
                ipAddress: $ipAddress,
                metadata: [
                    'match_id' => $match->id,
                    'youtube_video_id' => $video->youtubeVideoId,
                    'camera_angle' => $video->cameraAngle,
                    'title' => $video->title,
                ],
            );

            $this->pdo->commit();

            return $video;
        } catch (\PDOException $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            if ((string) $exception->getCode() === '23505') {
                throw new MatchVideoValidationException(
                    'This YouTube video is already linked to this match.',
                    ['youtube_url' => 'This YouTube video is already linked to this match.']
                );
            }

            throw $exception;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    public function removeVideo(
        int $matchId,
        int $videoId,
        User $actor,
        ?string $ipAddress = null,
    ): MatchVideo {
        if (!$this->canManageVideos($actor)) {
            throw new ForbiddenException('Only club staff can remove match videos.');
        }

        assert($actor->clubId !== null);

        $match = $this->matches->findByIdForClub($matchId, $actor->clubId);
        if ($match === null) {
            throw new NotFoundException('Match not found.');
        }

        $video = $this->videos->findByIdForClub($videoId, $actor->clubId);
        if ($video === null || $video->matchId !== $match->id) {
            throw new NotFoundException('Match video not found.');
        }

        $this->pdo->beginTransaction();

        try {
            $deleted = $this->videos->delete($video->id, $match->id);
            if (!$deleted) {
                throw new NotFoundException('Match video not found.');
            }

            $this->auditLogs->log(
                userId: $actor->id,
                clubId: $actor->clubId,
                action: 'match_video.removed',
                entityType: 'match_videos',
                entityId: $video->id,
                ipAddress: $ipAddress,
                metadata: [
                    'match_id' => $match->id,
                    'youtube_video_id' => $video->youtubeVideoId,
                    'camera_angle' => $video->cameraAngle,
                    'title' => $video->title,
                ],
            );

            $this->pdo->commit();

            return $video;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }
}
