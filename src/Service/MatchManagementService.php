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
        $fixture = $this->validateFixtureFields($input, $errors);

        $rawYoutubeUrl = trim((string) ($input['youtube_url'] ?? ''));
        $videoId = null;
        $videoTitle = null;

        if ($rawYoutubeUrl !== '') {
            try {
                $videoId = $this->youtube->extractVideoId($rawYoutubeUrl);
            } catch (InvalidYouTubeUrlException $exception) {
                $errors['youtube_url'] = $exception->getMessage();
            }

            $rawVideoTitle = trim((string) ($input['video_title'] ?? ''));
            if ($rawVideoTitle === '') {
                $defaultTitle = sprintf('vs %s — Match Recording', $fixture['opponent_name'] !== '' ? $fixture['opponent_name'] : 'Opponent');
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

        assert($fixture['match_date'] instanceof \DateTimeImmutable);

        $this->pdo->beginTransaction();

        try {
            $match = $this->matches->create(
                clubId: $actor->clubId,
                opponentName: $fixture['opponent_name'],
                competition: $fixture['competition'],
                season: $fixture['season'],
                matchDate: $fixture['match_date'],
                location: $fixture['location'],
                isHome: $fixture['is_home'],
                status: $fixture['status'],
                notes: $fixture['notes'],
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
                    cameraAngle: 'main',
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

    /**
     * @param array<string, mixed> $input
     */
    public function updateMatch(
        int $matchId,
        array $input,
        User $actor,
        ?string $ipAddress = null,
    ): MatchEntity {
        if (!$this->canManageMatches($actor)) {
            throw new ForbiddenException('Only club staff can edit matches.');
        }

        assert($actor->clubId !== null);

        $existing = $this->matches->findByIdForClub($matchId, $actor->clubId);
        if ($existing === null) {
            throw new NotFoundException('Match not found.');
        }

        $errors = [];
        $fixture = $this->validateFixtureFields($input, $errors);

        $syncSets = !empty($input['sets_submitted']);
        if (!$syncSets) {
            for ($n = 1; $n <= 5; $n++) {
                if (
                    array_key_exists("set_{$n}_club_points", $input)
                    || array_key_exists("set_{$n}_opponent_points", $input)
                    || array_key_exists("set_{$n}_duration_minutes", $input)
                ) {
                    $syncSets = true;
                    break;
                }
            }
        }

        $validatedSets = [];
        if ($syncSets) {
            $validatedSets = $this->validateSetsInput($input, $errors);
        }

        $syncVideo = !empty($input['video_submitted']) || array_key_exists('youtube_url', $input);
        $rawYoutubeUrl = trim((string) ($input['youtube_url'] ?? ''));
        $videoId = null;
        $videoTitle = null;

        if ($syncVideo && $rawYoutubeUrl !== '') {
            try {
                $videoId = $this->youtube->extractVideoId($rawYoutubeUrl);
            } catch (InvalidYouTubeUrlException $exception) {
                $errors['youtube_url'] = $exception->getMessage();
            }

            $rawVideoTitle = trim((string) ($input['video_title'] ?? ''));
            if ($rawVideoTitle === '') {
                $defaultTitle = sprintf('vs %s — Match Recording', $fixture['opponent_name'] !== '' ? $fixture['opponent_name'] : 'Opponent');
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

        assert($fixture['match_date'] instanceof \DateTimeImmutable);

        $this->pdo->beginTransaction();

        try {
            $updatedRow = $this->matches->updateForClub(
                matchId: $existing->id,
                clubId: $actor->clubId,
                opponentName: $fixture['opponent_name'],
                competition: $fixture['competition'],
                season: $fixture['season'],
                matchDate: $fixture['match_date'],
                location: $fixture['location'],
                isHome: $fixture['is_home'],
                status: $fixture['status'],
                notes: $fixture['notes'],
            );

            if ($updatedRow === null) {
                throw new NotFoundException('Match not found.');
            }

            if ($syncSets) {
                $this->matches->replaceSetsForMatch($existing->id, $validatedSets);
            }

            if ($syncVideo) {
                if ($videoId !== null && $videoTitle !== null) {
                    $this->videos->replaceSingleForMatch(
                        matchId: $existing->id,
                        uploadedBy: $actor->id,
                        title: $videoTitle,
                        youtubeUrl: $this->youtube->normalizeWatchUrl($videoId),
                        youtubeVideoId: $videoId,
                    );
                } elseif (!empty($input['video_submitted'])) {
                    $this->videos->deleteAllForMatch($existing->id);
                }
            }

            $updated = $this->matches->findByIdForClub($existing->id, $actor->clubId) ?? $updatedRow;

            $this->auditLogs->log(
                userId: $actor->id,
                clubId: $actor->clubId,
                action: 'match.updated',
                entityType: 'matches',
                entityId: $updated->id,
                ipAddress: $ipAddress,
                metadata: [
                    'opponent_name' => $updated->opponentName,
                    'competition' => $updated->competition,
                    'season' => $updated->season,
                    'status' => $updated->status,
                    'score' => $updated->scoreLabel(),
                    'sets_updated' => $syncSets ? count($validatedSets) : null,
                ],
            );

            $this->pdo->commit();

            return $updated;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, string> $errors
     * @return array{
     *     opponent_name: string,
     *     competition: string,
     *     season: string,
     *     match_date: ?\DateTimeImmutable,
     *     location: ?string,
     *     is_home: bool,
     *     status: string,
     *     notes: ?string
     * }
     */
    private function validateFixtureFields(array $input, array &$errors): array
    {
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

        return [
            'opponent_name' => $opponentName,
            'competition' => $competition,
            'season' => $season,
            'match_date' => $matchDate,
            'location' => $location,
            'is_home' => $isHome,
            'status' => $status,
            'notes' => $notes,
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, string> $errors
     * @return list<array{set_number: int, club_points: int, opponent_points: int, duration_minutes: ?int}>
     */
    private function validateSetsInput(array $input, array &$errors): array
    {
        $sets = [];
        $firstEmptySet = null;

        for ($n = 1; $n <= 5; $n++) {
            $rawClub = trim((string) ($input["set_{$n}_club_points"] ?? ''));
            $rawOpponent = trim((string) ($input["set_{$n}_opponent_points"] ?? ''));
            $rawDuration = trim((string) ($input["set_{$n}_duration_minutes"] ?? ''));

            if ($rawClub === '' && $rawOpponent === '') {
                if ($rawDuration !== '') {
                    $errors["set_{$n}"] = "Set {$n}: enter set points before setting duration.";
                }
                if ($firstEmptySet === null) {
                    $firstEmptySet = $n;
                }
                continue;
            }

            if ($rawClub === '' || $rawOpponent === '') {
                $errors["set_{$n}"] = "Set {$n}: enter both club and opponent points.";
                continue;
            }

            $clubPoints = filter_var($rawClub, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 0, 'max_range' => 99],
            ]);
            $opponentPoints = filter_var($rawOpponent, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 0, 'max_range' => 99],
            ]);

            if ($clubPoints === false || $opponentPoints === false) {
                $errors["set_{$n}"] = "Set {$n}: points must be whole numbers between 0 and 99.";
                continue;
            }

            $durationMinutes = null;
            if ($rawDuration !== '') {
                $parsedDuration = filter_var($rawDuration, FILTER_VALIDATE_INT, [
                    'options' => ['min_range' => 1, 'max_range' => 240],
                ]);
                if ($parsedDuration === false) {
                    $errors["set_{$n}"] = "Set {$n}: duration must be between 1 and 240 minutes.";
                    continue;
                }
                $durationMinutes = $parsedDuration;
            }

            if ($firstEmptySet !== null && !isset($errors["set_{$firstEmptySet}"])) {
                $errors["set_{$firstEmptySet}"] = "Set {$firstEmptySet} must be entered before Set {$n}.";
            }

            $sets[] = [
                'set_number' => $n,
                'club_points' => $clubPoints,
                'opponent_points' => $opponentPoints,
                'duration_minutes' => $durationMinutes,
            ];
        }

        return $sets;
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
