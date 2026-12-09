<?php

declare(strict_types=1);

namespace App\Service;

use App\Enum\UserRole;
use App\Http\ForbiddenException;
use App\Http\NotFoundException;
use App\Model\MatchEntity;
use App\Model\User;
use App\Repository\AuditLogRepositoryInterface;
use App\Repository\MatchRepositoryInterface;
use App\Repository\MatchVideoRepositoryInterface;

final class MatchManagementService
{
    public const ALLOWED_STATUSES = ['scheduled', 'live', 'finished', 'cancelled'];

    public function __construct(
        private readonly \PDO $pdo,
        private readonly MatchRepositoryInterface $matches,
        private readonly MatchVideoRepositoryInterface $videos,
        private readonly AuditLogRepositoryInterface $auditLogs,
        private readonly YouTubeService $youtube,
    ) {
    }

    public function canManageMatches(User $actor): bool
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
    public function createMatch(
        array $input,
        User $actor,
        ?string $ipAddress = null,
    ): MatchEntity {
        if (!$this->canManageMatches($actor)) {
            throw new ForbiddenException('Only club staff can create matches.');
        }

        assert($actor->clubId !== null);

        $errors = [];

        $opponentName = trim((string) ($input['opponent_name'] ?? ''));
        if (mb_strlen($opponentName) < 2 || mb_strlen($opponentName) > 150) {
            $errors['opponent_name'] = 'Opponent name must be between 2 and 150 characters.';
        }

        $competition = trim((string) ($input['competition'] ?? ''));
        if (mb_strlen($competition) < 2 || mb_strlen($competition) > 120) {
            $errors['competition'] = 'Competition name must be between 2 and 120 characters.';
        }

        $season = trim((string) ($input['season'] ?? ''));
        if (mb_strlen($season) < 4 || mb_strlen($season) > 20) {
            $errors['season'] = 'Season must be between 4 and 20 characters (e.g. 2025/2026).';
        }

        $rawMatchDate = trim((string) ($input['match_date'] ?? ''));
        $matchDate = null;
        if ($rawMatchDate === '') {
            $errors['match_date'] = 'Match date and time are required.';
        } else {
            try {
                $matchDate = new \DateTimeImmutable($rawMatchDate);
            } catch (\Throwable) {
                $errors['match_date'] = 'Provide a valid match date and time.';
            }
        }

        $rawLocation = trim((string) ($input['location'] ?? ''));
        $location = $rawLocation !== '' ? $rawLocation : null;
        if ($location !== null && mb_strlen($location) > 150) {
            $errors['location'] = 'Venue / location must not exceed 150 characters.';
        }

        $rawIsHome = strtolower(trim((string) ($input['is_home'] ?? 'home')));
        if (in_array($rawIsHome, ['1', 'true', 'home', 'on', 'yes'], true)) {
            $isHome = true;
        } elseif (in_array($rawIsHome, ['0', 'false', 'away', 'no'], true)) {
            $isHome = false;
        } else {
            $isHome = true;
            $errors['is_home'] = 'Select either Home or Away venue.';
        }

        $status = strtolower(trim((string) ($input['status'] ?? 'scheduled')));
        if ($status === '') {
            $status = 'scheduled';
        }
        if (!in_array($status, self::ALLOWED_STATUSES, true)) {
            $errors['status'] = 'Select a valid match status.';
        }

        $rawNotes = trim((string) ($input['notes'] ?? ''));
        $notes = $rawNotes !== '' ? $rawNotes : null;
        if ($notes !== null && mb_strlen($notes) > 2000) {
            $errors['notes'] = 'Match notes must not exceed 2000 characters.';
        }

        $rawYoutubeUrl = trim((string) ($input['youtube_url'] ?? ''));
        $videoId = null;
        $videoTitle = null;
        $cameraAngle = 'main';

        if ($rawYoutubeUrl !== '') {
            try {
                $videoId = $this->youtube->extractVideoId($rawYoutubeUrl);
            } catch (InvalidYouTubeUrlException $exception) {
                $errors['youtube_url'] = $exception->getMessage();
            }

            $cameraAngle = strtolower(trim((string) ($input['camera_angle'] ?? 'main')));
            if ($cameraAngle === '') {
                $cameraAngle = 'main';
            }
            if (!in_array($cameraAngle, MatchVideoService::ALLOWED_CAMERA_ANGLES, true)) {
                $errors['camera_angle'] = 'Select a valid camera angle.';
            }

            $rawVideoTitle = trim((string) ($input['video_title'] ?? ''));
            if ($rawVideoTitle === '') {
                $defaultTitle = sprintf('vs %s — Match Recording', $opponentName !== '' ? $opponentName : 'Opponent');
                $videoTitle = mb_substr($defaultTitle, 0, 200);
            } elseif (mb_strlen($rawVideoTitle) < 2 || mb_strlen($rawVideoTitle) > 200) {
                $errors['video_title'] = 'Video title must be between 2 and 200 characters.';
            } else {
                $videoTitle = $rawVideoTitle;
            }
        }

        if ($errors !== []) {
            throw new MatchValidationException('Please correct the highlighted fields.', $errors);
        }

        assert($matchDate !== null);

        $this->pdo->beginTransaction();

        try {
            $match = $this->matches->create(
                clubId: $actor->clubId,
                opponentName: $opponentName,
                competition: $competition,
                season: $season,
                matchDate: $matchDate,
                location: $location,
                isHome: $isHome,
                status: $status,
                notes: $notes,
                createdBy: $actor->id,
            );

            $this->auditLogs->log(
                userId: $actor->id,
                clubId: $actor->clubId,
                action: 'match.created',
                entityType: 'matches',
                entityId: $match->id,
                ipAddress: $ipAddress,
                metadata: [
                    'opponent_name' => $match->opponentName,
                    'competition' => $match->competition,
                    'season' => $match->season,
                    'status' => $match->status,
                ],
            );

            if ($videoId !== null && $videoTitle !== null) {
                $video = $this->videos->create(
                    matchId: $match->id,
                    uploadedBy: $actor->id,
                    title: $videoTitle,
                    cameraAngle: $cameraAngle,
                    youtubeUrl: $this->youtube->normalizeWatchUrl($videoId),
                    youtubeVideoId: $videoId,
                    durationSeconds: null,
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
            }

            $this->pdo->commit();

            return $match;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    public function deleteMatch(
        int $matchId,
        User $actor,
        ?string $ipAddress = null,
    ): MatchEntity {
        if (!$this->canManageMatches($actor)) {
            throw new ForbiddenException('Only club staff can delete matches.');
        }

        assert($actor->clubId !== null);

        $match = $this->matches->findByIdForClub($matchId, $actor->clubId);
        if ($match === null) {
            throw new NotFoundException('Match not found.');
        }

        $this->pdo->beginTransaction();

        try {
            $deleted = $this->matches->deleteForClub($match->id, $actor->clubId);
            if (!$deleted) {
                throw new NotFoundException('Match not found.');
            }

            $this->auditLogs->log(
                userId: $actor->id,
                clubId: $actor->clubId,
                action: 'match.deleted',
                entityType: 'matches',
                entityId: $match->id,
                ipAddress: $ipAddress,
                metadata: [
                    'opponent_name' => $match->opponentName,
                    'competition' => $match->competition,
                    'season' => $match->season,
                ],
            );

            $this->pdo->commit();

            return $match;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }
}
