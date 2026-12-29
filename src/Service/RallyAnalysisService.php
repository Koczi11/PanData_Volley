<?php

declare(strict_types=1);

namespace App\Service;

use App\Enum\UserRole;
use App\Http\BadRequestException;
use App\Http\ForbiddenException;
use App\Http\NotFoundException;
use App\Model\AnalysisSession;
use App\Model\ClubPlayer;
use App\Model\MatchEntity;
use App\Model\MatchEvent;
use App\Model\MatchSet;
use App\Model\MatchVideo;
use App\Model\PlayerMatchStat;
use App\Model\User;
use App\Repository\AuditLogRepositoryInterface;
use App\Repository\MatchAnalysisRepositoryInterface;
use App\Repository\MatchRepositoryInterface;
use App\Repository\MatchVideoRepositoryInterface;

final class RallyAnalysisService
{
    public const ALLOWED_SKILLS = ['serve', 'reception', 'set', 'attack', 'block', 'dig', 'freeball'];
    public const ALLOWED_EVALUATIONS = ['kill', 'perfect', 'positive', 'neutral', 'negative', 'blocked', 'error'];
    public const ALLOWED_SIDES = ['club', 'opponent'];

    public function __construct(
        private readonly \PDO $pdo,
        private readonly MatchRepositoryInterface $matches,
        private readonly MatchVideoRepositoryInterface $videos,
        private readonly MatchAnalysisRepositoryInterface $analysis,
        private readonly AuditLogRepositoryInterface $auditLogs,
    ) {
    }

    public function canAnalyze(User $actor): bool
    {
        return $actor->clubId !== null && in_array(
            $actor->role,
            [UserRole::ClubAdmin, UserRole::Coach, UserRole::Analyst],
            true
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function getStudioState(int $matchId, User $actor): array
    {
        if (!$this->canAnalyze($actor)) {
            throw new ForbiddenException('Only club staff can access the Analysis Studio.');
        }

        $match = $this->requireClubMatch($matchId, $actor);
        assert($actor->clubId !== null);

        $sets = $this->matches->findSetsByMatchId($match->id);
        $videos = $this->videos->findByMatchId($match->id);
        $session = $this->analysis->findSessionByMatchId($match->id);
        $players = $this->analysis->findClubPlayersWithProfiles($actor->clubId, false);
        $events = $this->analysis->findEventsByMatchId($match->id);
        $playerStats = $this->analysis->findPlayerMatchStats($match->id);

        $currentSet = $session?->currentSet ?? $this->inferDefaultSet($sets);
        $nextRallyNumber = $this->analysis->getNextRallyNumber($match->id, $currentSet);

        $playersById = [];
        foreach ($players as $player) {
            $playersById[$player->userId] = $player;
        }

        $courtPositions = $this->computeCourtPositions($session, $playersById);
        $lastEvent = null;
        foreach ($events as $eventItem) {
            if ($lastEvent === null || $eventItem->id > $lastEvent->id) {
                $lastEvent = $eventItem;
            }
        }

        return [
            'match' => $match->toArray(),
            'sets' => array_map(static fn (MatchSet $set): array => $set->toArray(), $sets),
            'videos' => array_map(static fn (MatchVideo $video): array => $video->toArray(), $videos),
            'session' => $session?->toArray(),
            'players' => array_map(static fn (ClubPlayer $player): array => $player->toArray(), $players),
            'events' => array_map(static fn (MatchEvent $event): array => $event->toArray(), $events),
            'playerStats' => array_map(static fn (PlayerMatchStat $stat): array => $stat->toArray(), $playerStats),
            'nextRallyNumber' => $nextRallyNumber,
            'currentCourtPositions' => $courtPositions,
            'lastEventId' => $lastEvent?->id,
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function saveSetup(int $matchId, array $input, User $actor, ?string $ipAddress = null): array
    {
        if (!$this->canAnalyze($actor)) {
            throw new ForbiddenException('Only club staff can configure match analysis.');
        }

        $match = $this->requireClubMatch($matchId, $actor);
        assert($actor->clubId !== null);

        $errors = [];

        $startingServer = strtolower(trim((string) ($input['starting_server'] ?? 'club')));
        if (!in_array($startingServer, self::ALLOWED_SIDES, true)) {
            $errors['starting_server'] = 'Starting server must be either club or opponent.';
        }

        $currentSet = $this->parseIntRange($input['current_set'] ?? 1, 1, 5);
        if ($currentSet === null) {
            $errors['current_set'] = 'Current set must be between 1 and 5.';
        }

        $currentRotation = $this->parseIntRange($input['current_rotation'] ?? 1, 1, 6);
        if ($currentRotation === null) {
            $errors['current_rotation'] = 'Starting rotation must be between 1 and 6.';
        }

        $matchVideoId = null;
        $rawVideoId = $input['match_video_id'] ?? null;
        if ($rawVideoId !== null && $rawVideoId !== '') {
            $parsedVideoId = $this->parseIntRange($rawVideoId, 1, 2147483647);
            if ($parsedVideoId === null) {
                $errors['match_video_id'] = 'Invalid match video identifier.';
            } else {
                $video = $this->videos->findByIdForClub($parsedVideoId, $actor->clubId);
                if ($video === null || $video->matchId !== $match->id) {
                    $errors['match_video_id'] = 'Selected video does not belong to this match.';
                } else {
                    $matchVideoId = $video->id;
                }
            }
        }

        $lineupInput = is_array($input['lineup'] ?? null) ? $input['lineup'] : $input;
        $clubPlayers = $this->analysis->findClubPlayersWithProfiles($actor->clubId, false);
        $playersById = [];
        foreach ($clubPlayers as $player) {
            $playersById[$player->userId] = $player;
        }

        $zoneAssignments = [];
        $usedStarterIds = [];
        for ($zone = 1; $zone <= 6; $zone++) {
            $key = 'p' . $zone;
            $playerId = $this->parseIntRange($lineupInput[$key] ?? null, 1, 2147483647);
            if ($playerId === null) {
                $errors['lineup.' . $key] = sprintf('Select an active club player for court zone P%d.', $zone);
                continue;
            }

            $player = $playersById[$playerId] ?? null;
            if ($player === null || !$player->isEligibleForLineup()) {
                $errors['lineup.' . $key] = sprintf('Player assigned to P%d must be an active player in your club.', $zone);
                continue;
            }

            if (in_array($playerId, $usedStarterIds, true)) {
                $errors['lineup.' . $key] = sprintf('Court positions P1–P6 must contain 6 distinct players (duplicate in P%d).', $zone);
                continue;
            }

            $usedStarterIds[] = $playerId;
            $zoneAssignments[$key] = $playerId;
        }

        $setterUserId = $this->parseIntRange($lineupInput['setter_user_id'] ?? null, 1, 2147483647);
        if ($setterUserId === null) {
            $errors['lineup.setter_user_id'] = 'Select the designated on-court setter.';
        } elseif (!in_array($setterUserId, $usedStarterIds, true)) {
            $errors['lineup.setter_user_id'] = 'The designated setter must be one of the 6 court starters (P1–P6).';
        }

        $liberoUserId = null;
        $rawLibero = $lineupInput['libero_user_id'] ?? null;
        if ($rawLibero !== null && $rawLibero !== '') {
            $parsedLibero = $this->parseIntRange($rawLibero, 1, 2147483647);
            if ($parsedLibero === null) {
                $errors['lineup.libero_user_id'] = 'Invalid libero selection.';
            } else {
                $liberoPlayer = $playersById[$parsedLibero] ?? null;
                if ($liberoPlayer === null || !$liberoPlayer->isEligibleForLineup()) {
                    $errors['lineup.libero_user_id'] = 'Selected libero must be an active player in your club.';
                } elseif (in_array($parsedLibero, $usedStarterIds, true)) {
                    $errors['lineup.libero_user_id'] = 'Libero cannot occupy one of the 6 starting court positions (P1–P6).';
                } else {
                    $liberoUserId = $parsedLibero;
                }
            }
        }

        if ($errors !== []) {
            throw new RallyValidationException('Lineup and rotation setup contains invalid fields.', $errors);
        }

        assert($currentSet !== null && $currentRotation !== null && $setterUserId !== null);

        $benchUserIds = [];
        foreach ($clubPlayers as $player) {
            if (
                $player->isEligibleForLineup()
                && !in_array($player->userId, $usedStarterIds, true)
                && $player->userId !== $liberoUserId
            ) {
                $benchUserIds[] = $player->userId;
            }
        }

        $existingSession = $this->analysis->findSessionByMatchId($match->id);
        $existingHistory = [];
        if (
            $existingSession !== null
            && !filter_var($input['reset_history'] ?? false, FILTER_VALIDATE_BOOL)
            && is_array($existingSession->lineup['_history'] ?? null)
        ) {
            $existingHistory = $existingSession->lineup['_history'];
        }

        $isStartingNewSession = $existingSession === null || $existingSession->status !== 'in_progress';
        if ($isStartingNewSession) {
            $existingSetBefore = $this->analysis->findSetByNumber($match->id, $currentSet);
            $baselineSetScore = [
                'set_number' => $currentSet,
                'existed' => $existingSetBefore !== null,
                'club_points' => $existingSetBefore?->clubPoints ?? 0,
                'opponent_points' => $existingSetBefore?->opponentPoints ?? 0,
            ];
            $previousCompleted = ($existingSession !== null && $existingSession->status === 'completed')
                ? [
                    'current_set' => $existingSession->currentSet,
                    'current_rotation' => $existingSession->currentRotation,
                    'current_server' => $existingSession->currentServer,
                    'starting_server' => $existingSession->startingServer,
                    'match_video_id' => $existingSession->matchVideoId,
                ]
                : null;
            $unsavedEventIds = [];
        } else {
            $unsavedEventIds = $this->extractIntIdList($existingSession->lineup['_unsaved_event_ids'] ?? null);
            $previousCompleted = is_array($existingSession->lineup['_previous_completed'] ?? null)
                ? $existingSession->lineup['_previous_completed']
                : null;
            $baselineSetScore = is_array($existingSession->lineup['_baseline_set_score'] ?? null)
                ? $existingSession->lineup['_baseline_set_score']
                : null;

            if (
                $baselineSetScore === null
                || ($unsavedEventIds === [] && (int) ($baselineSetScore['set_number'] ?? 0) !== $currentSet)
            ) {
                $existingSetBefore = $this->analysis->findSetByNumber($match->id, $currentSet);
                $baselineSetScore = [
                    'set_number' => $currentSet,
                    'existed' => $existingSetBefore !== null,
                    'club_points' => $existingSetBefore?->clubPoints ?? 0,
                    'opponent_points' => $existingSetBefore?->opponentPoints ?? 0,
                ];
            }
        }

        $lineupPayload = array_merge($zoneAssignments, [
            'setter_user_id' => $setterUserId,
            'libero_user_id' => $liberoUserId,
            'bench_user_ids' => $benchUserIds,
            'base_rotation' => $currentRotation,
            '_history' => $existingHistory,
            '_unsaved_event_ids' => $unsavedEventIds,
            '_baseline_set_score' => $baselineSetScore,
            '_previous_completed' => $previousCompleted,
        ]);

        $this->pdo->beginTransaction();

        try {
            $this->analysis->upsertSession($match->id, [
                'match_video_id' => $matchVideoId,
                'starting_server' => $startingServer,
                'current_set' => $currentSet,
                'current_rotation' => $currentRotation,
                'current_server' => $startingServer,
                'lineup' => $lineupPayload,
                'status' => 'in_progress',
                'updated_by' => $actor->id,
            ]);

            if ($this->analysis->findSetByNumber($match->id, $currentSet) === null) {
                $this->analysis->upsertSetScore($match->id, $currentSet, 0, 0);
            }

            $this->auditLogs->log(
                userId: $actor->id,
                clubId: $actor->clubId,
                action: 'analysis_session.configured',
                entityType: 'matches',
                entityId: $match->id,
                ipAddress: $ipAddress,
                metadata: [
                    'current_set' => $currentSet,
                    'current_rotation' => $currentRotation,
                    'starting_server' => $startingServer,
                    'setter_user_id' => $setterUserId,
                    'libero_user_id' => $liberoUserId,
                ],
            );

            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }

        return [
            'ok' => true,
            'message' => 'Lineup and starting rotation saved.',
            'state' => $this->getStudioState($match->id, $actor),
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function recordRally(int $matchId, array $input, User $actor, ?string $ipAddress = null): array
    {
        if (!$this->canAnalyze($actor)) {
            throw new ForbiddenException('Only club staff can record rally events.');
        }

        $match = $this->requireClubMatch($matchId, $actor);
        assert($actor->clubId !== null);

        $session = $this->analysis->findSessionByMatchId($match->id);
        if ($session === null) {
            throw new RallyValidationException(
                'Configure the starting lineup and rotation before recording rallies.',
                ['session' => 'Lineup setup must be saved first.']
            );
        }

        $errors = [];

        $pointWinner = strtolower(trim((string) ($input['point_awarded_to'] ?? '')));
        if (!in_array($pointWinner, self::ALLOWED_SIDES, true)) {
            $errors['point_awarded_to'] = 'Specify which side won the rally point (club or opponent).';
        }

        $setNumber = $this->parseIntRange($input['set_number'] ?? $session->currentSet, 1, 5);
        if ($setNumber === null) {
            $errors['set_number'] = 'Set number must be between 1 and 5.';
        }

        $matchVideoId = $session->matchVideoId;
        if (array_key_exists('match_video_id', $input)) {
            $rawVid = $input['match_video_id'];
            if ($rawVid === null || $rawVid === '') {
                $matchVideoId = null;
            } else {
                $parsedVid = $this->parseIntRange($rawVid, 1, 2147483647);
                if ($parsedVid === null) {
                    $errors['match_video_id'] = 'Invalid match video identifier.';
                } else {
                    $video = $this->videos->findByIdForClub($parsedVid, $actor->clubId);
                    if ($video === null || $video->matchId !== $match->id) {
                        $errors['match_video_id'] = 'Selected video does not belong to this match.';
                    } else {
                        $matchVideoId = $video->id;
                    }
                }
            }
        }

        $rawSteps = $input['steps'] ?? null;
        if (!is_array($rawSteps) || $rawSteps === [] || count($rawSteps) > 30) {
            $errors['steps'] = 'Provide between 1 and 30 sequential action steps for the rally.';
        }

        if ($errors !== []) {
            throw new RallyValidationException('Invalid rally payload.', $errors);
        }

        assert($setNumber !== null && is_array($rawSteps));

        $clubPlayers = $this->analysis->findClubPlayersWithProfiles($actor->clubId, false);
        $playersById = [];
        foreach ($clubPlayers as $player) {
            $playersById[$player->userId] = $player;
        }

        $normalizedSteps = [];
        $stepCount = count($rawSteps);
        foreach (array_values($rawSteps) as $index => $rawStep) {
            if (!is_array($rawStep)) {
                $errors['steps.' . $index] = 'Each rally step must be an object.';
                continue;
            }

            $teamSide = strtolower(trim((string) ($rawStep['team_side'] ?? 'club')));
            if (!in_array($teamSide, self::ALLOWED_SIDES, true)) {
                $errors['steps.' . $index . '.team_side'] = 'Team side must be club or opponent.';
            }

            $skill = strtolower(trim((string) ($rawStep['skill'] ?? '')));
            if (!in_array($skill, self::ALLOWED_SKILLS, true)) {
                $errors['steps.' . $index . '.skill'] = 'Unsupported volleyball skill.';
            }

            $evaluation = strtolower(trim((string) ($rawStep['evaluation'] ?? '')));
            if (!in_array($evaluation, self::ALLOWED_EVALUATIONS, true)) {
                $errors['steps.' . $index . '.evaluation'] = 'Unsupported skill evaluation.';
            }

            $playerUserId = null;
            if ($teamSide === 'club') {
                $rawPlayerId = $rawStep['player_user_id'] ?? null;
                if ($rawPlayerId !== null && $rawPlayerId !== '') {
                    $parsedPlayerId = $this->parseIntRange($rawPlayerId, 1, 2147483647);
                    if ($parsedPlayerId === null || !isset($playersById[$parsedPlayerId])) {
                        $errors['steps.' . $index . '.player_user_id'] = 'Player does not belong to this club.';
                    } else {
                        $playerUserId = $parsedPlayerId;
                    }
                }
            }

            $zoneFrom = null;
            if (($rawStep['zone_from'] ?? null) !== null && $rawStep['zone_from'] !== '') {
                $zoneFrom = $this->parseIntRange($rawStep['zone_from'], 1, 9);
                if ($zoneFrom === null) {
                    $errors['steps.' . $index . '.zone_from'] = 'Origin zone must be between 1 and 9.';
                }
            }

            $zoneTo = null;
            if (($rawStep['zone_to'] ?? null) !== null && $rawStep['zone_to'] !== '') {
                $zoneTo = $this->parseIntRange($rawStep['zone_to'], 1, 9);
                if ($zoneTo === null) {
                    $errors['steps.' . $index . '.zone_to'] = 'Target zone must be between 1 and 9.';
                }
            }

            $timestampSec = $this->parseIntRange($rawStep['video_timestamp_sec'] ?? 0, 0, 43200);
            if ($timestampSec === null) {
                $errors['steps.' . $index . '.video_timestamp_sec'] = 'Video timestamp must be >= 0 seconds.';
            }

            $actionDetail = null;
            if (isset($rawStep['action_detail']) && trim((string) $rawStep['action_detail']) !== '') {
                $detail = trim((string) $rawStep['action_detail']);
                if (mb_strlen($detail) > 64) {
                    $errors['steps.' . $index . '.action_detail'] = 'Action detail must not exceed 64 characters.';
                } else {
                    $actionDetail = $detail;
                }
            }

            $description = null;
            if (isset($rawStep['description']) && trim((string) $rawStep['description']) !== '') {
                $desc = trim((string) $rawStep['description']);
                if (mb_strlen($desc) > 500) {
                    $errors['steps.' . $index . '.description'] = 'Step note must not exceed 500 characters.';
                } else {
                    $description = $desc;
                }
            }

            $stepVideoId = $matchVideoId;
            if (isset($rawStep['match_video_id']) && $rawStep['match_video_id'] !== '') {
                $parsedStepVid = $this->parseIntRange($rawStep['match_video_id'], 1, 2147483647);
                if ($parsedStepVid === null) {
                    $errors['steps.' . $index . '.match_video_id'] = 'Invalid step video ID.';
                } else {
                    $stepVideo = $this->videos->findByIdForClub($parsedStepVid, $actor->clubId);
                    if ($stepVideo === null || $stepVideo->matchId !== $match->id) {
                        $errors['steps.' . $index . '.match_video_id'] = 'Step video does not belong to this match.';
                    } else {
                        $stepVideoId = $stepVideo->id;
                    }
                }
            }

            $isFinalStep = ($index === $stepCount - 1);

            $normalizedSteps[] = [
                'match_video_id' => $stepVideoId,
                'player_user_id' => $playerUserId,
                'set_number' => $setNumber,
                'rally_number' => 1,
                'skill' => $skill,
                'evaluation' => $evaluation,
                'zone_from' => $zoneFrom,
                'zone_to' => $zoneTo,
                'video_timestamp_sec' => $timestampSec ?? 0,
                'team_side' => $teamSide,
                'action_detail' => $actionDetail,
                'rotation' => $session->currentRotation,
                'point_awarded_to' => $isFinalStep ? $pointWinner : null,
                'description' => $description,
                'created_by' => $actor->id,
            ];
        }

        if ($errors !== []) {
            throw new RallyValidationException('Please fix invalid rally action fields.', $errors);
        }

        $this->pdo->beginTransaction();

        try {
            $rallyNumber = $this->analysis->getNextRallyNumber($match->id, $setNumber);
            foreach ($normalizedSteps as $idx => $step) {
                $normalizedSteps[$idx]['rally_number'] = $rallyNumber;
            }

            $insertedEvents = $this->analysis->insertEvents($match->id, $normalizedSteps);

            $existingSet = $this->analysis->findSetByNumber($match->id, $setNumber);
            $clubPoints = $existingSet?->clubPoints ?? 0;
            $opponentPoints = $existingSet?->opponentPoints ?? 0;
            if ($pointWinner === 'club') {
                $clubPoints++;
            } else {
                $opponentPoints++;
            }
            $this->analysis->upsertSetScore($match->id, $setNumber, $clubPoints, $opponentPoints);

            $prevServer = $session->currentServer;
            $prevRotation = $session->currentRotation;
            $nextServer = $prevServer;
            $nextRotation = $prevRotation;
            $sideOutRotated = false;

            if ($prevServer === 'opponent' && $pointWinner === 'club') {
                $nextRotation = ($prevRotation % 6) + 1;
                $nextServer = 'club';
                $sideOutRotated = true;
            } elseif ($prevServer === 'club' && $pointWinner === 'opponent') {
                $nextServer = 'opponent';
            }

            $lineup = $session->lineup;
            $unsavedEventIds = $this->extractIntIdList($lineup['_unsaved_event_ids'] ?? null);
            foreach ($insertedEvents as $insertedEvent) {
                $unsavedEventIds[] = $insertedEvent->id;
            }
            $lineup['_unsaved_event_ids'] = array_values(array_unique($unsavedEventIds));

            if ($session->status !== 'in_progress') {
                $lineup['_baseline_set_score'] = [
                    'set_number' => $setNumber,
                    'existed' => $existingSet !== null,
                    'club_points' => $existingSet?->clubPoints ?? 0,
                    'opponent_points' => $existingSet?->opponentPoints ?? 0,
                ];
                $lineup['_previous_completed'] = $session->status === 'completed'
                    ? [
                        'current_set' => $session->currentSet,
                        'current_rotation' => $session->currentRotation,
                        'current_server' => $session->currentServer,
                        'starting_server' => $session->startingServer,
                        'match_video_id' => $session->matchVideoId,
                    ]
                    : null;
            }

            $history = is_array($lineup['_history'] ?? null) ? $lineup['_history'] : [];
            $history[] = [
                'set_number' => $setNumber,
                'rally_number' => $rallyNumber,
                'prev_server' => $prevServer,
                'prev_rotation' => $prevRotation,
                'point_awarded_to' => $pointWinner,
            ];
            if (count($history) > 30) {
                $history = array_slice($history, -30);
            }
            $lineup['_history'] = $history;

            $this->analysis->upsertSession($match->id, [
                'match_video_id' => $matchVideoId,
                'starting_server' => $session->startingServer,
                'current_set' => $setNumber,
                'current_rotation' => $nextRotation,
                'current_server' => $nextServer,
                'lineup' => $lineup,
                'status' => 'in_progress',
                'updated_by' => $actor->id,
            ]);

            $this->analysis->rebuildPlayerMatchStatsFromEvents($match->id);

            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }

        return [
            'ok' => true,
            'rallyNumber' => $rallyNumber,
            'setNumber' => $setNumber,
            'pointAwardedTo' => $pointWinner,
            'sideOutRotated' => $sideOutRotated,
            'insertedEvents' => array_map(static fn (MatchEvent $event): array => $event->toArray(), $insertedEvents),
            'state' => $this->getStudioState($match->id, $actor),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function deleteEventOrRally(
        int $matchId,
        int $eventId,
        User $actor,
        string $scope = 'rally',
        ?string $ipAddress = null,
    ): array {
        if (!$this->canAnalyze($actor)) {
            throw new ForbiddenException('Only club staff can undo or delete rally events.');
        }

        $match = $this->requireClubMatch($matchId, $actor);
        $targetEvent = $this->analysis->findEventByIdForMatch($match->id, $eventId);
        if ($targetEvent === null) {
            throw new NotFoundException('Match event not found.');
        }

        $normalizedScope = strtolower(trim($scope));
        if (!in_array($normalizedScope, ['rally', 'event'], true)) {
            throw new BadRequestException('Scope must be "rally" or "event".');
        }

        $this->pdo->beginTransaction();

        try {
            $eventsToDelete = $normalizedScope === 'event'
                ? [$targetEvent]
                : $this->analysis->findRallyEvents($match->id, $targetEvent->setNumber, $targetEvent->rallyNumber);

            $pointWinner = null;
            foreach ($eventsToDelete as $ev) {
                if ($ev->pointAwardedTo !== null) {
                    $pointWinner = $ev->pointAwardedTo;
                }
            }

            if ($normalizedScope === 'event') {
                $deletedCount = $this->analysis->deleteEventById($match->id, $targetEvent->id) ? 1 : 0;
            } else {
                $deletedCount = $this->analysis->deleteRallyEvents(
                    $match->id,
                    $targetEvent->setNumber,
                    $targetEvent->rallyNumber
                );
            }

            if ($pointWinner !== null) {
                $existingSet = $this->analysis->findSetByNumber($match->id, $targetEvent->setNumber);
                if ($existingSet !== null) {
                    $clubPoints = $existingSet->clubPoints;
                    $opponentPoints = $existingSet->opponentPoints;
                    if ($pointWinner === 'club') {
                        $clubPoints = max(0, $clubPoints - 1);
                    } else {
                        $opponentPoints = max(0, $opponentPoints - 1);
                    }
                    $this->analysis->upsertSetScore($match->id, $targetEvent->setNumber, $clubPoints, $opponentPoints);
                }
            }

            $session = $this->analysis->findSessionByMatchId($match->id);
            if ($session !== null) {
                $lineup = $session->lineup;
                $history = is_array($lineup['_history'] ?? null) ? $lineup['_history'] : [];
                $nextServer = $session->currentServer;
                $nextRotation = $session->currentRotation;
                $sessionDirty = false;

                $deletedIds = array_map(static fn (MatchEvent $ev): int => $ev->id, $eventsToDelete);
                if (array_key_exists('_unsaved_event_ids', $lineup)) {
                    $existingUnsaved = $this->extractIntIdList($lineup['_unsaved_event_ids']);
                    $filteredUnsaved = array_values(array_diff($existingUnsaved, $deletedIds));
                    if ($filteredUnsaved !== $existingUnsaved) {
                        $lineup['_unsaved_event_ids'] = $filteredUnsaved;
                        $sessionDirty = true;
                    }
                }

                $lastEntry = $history !== [] ? $history[count($history) - 1] : null;
                if (
                    is_array($lastEntry)
                    && (int) ($lastEntry['set_number'] ?? 0) === $targetEvent->setNumber
                    && (int) ($lastEntry['rally_number'] ?? 0) === $targetEvent->rallyNumber
                ) {
                    array_pop($history);
                    $nextServer = in_array($lastEntry['prev_server'] ?? '', self::ALLOWED_SIDES, true)
                        ? (string) $lastEntry['prev_server']
                        : $nextServer;
                    $prevRot = (int) ($lastEntry['prev_rotation'] ?? $nextRotation);
                    if ($prevRot >= 1 && $prevRot <= 6) {
                        $nextRotation = $prevRot;
                    }
                    $lineup['_history'] = $history;
                    $sessionDirty = true;
                }

                if ($sessionDirty) {
                    $this->analysis->upsertSession($match->id, [
                        'match_video_id' => $session->matchVideoId,
                        'starting_server' => $session->startingServer,
                        'current_set' => $session->currentSet,
                        'current_rotation' => $nextRotation,
                        'current_server' => $nextServer,
                        'lineup' => $lineup,
                        'status' => $session->status,
                        'updated_by' => $actor->id,
                    ]);
                }
            }

            $this->analysis->rebuildPlayerMatchStatsFromEvents($match->id);

            $this->auditLogs->log(
                userId: $actor->id,
                clubId: $actor->clubId,
                action: 'analysis_event.deleted',
                entityType: 'matches',
                entityId: $match->id,
                ipAddress: $ipAddress,
                metadata: [
                    'scope' => $normalizedScope,
                    'event_id' => $targetEvent->id,
                    'set_number' => $targetEvent->setNumber,
                    'rally_number' => $targetEvent->rallyNumber,
                    'deleted_count' => $deletedCount,
                ],
            );

            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }

        return [
            'ok' => true,
            'deletedCount' => $deletedCount,
            'message' => sprintf('Removed %d event(s) and recalculated match statistics.', $deletedCount),
            'state' => $this->getStudioState($match->id, $actor),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function completeAnalysis(int $matchId, User $actor, ?string $ipAddress = null): array
    {
        if (!$this->canAnalyze($actor)) {
            throw new ForbiddenException('Only club staff can finalize match analysis.');
        }

        $match = $this->requireClubMatch($matchId, $actor);
        assert($actor->clubId !== null);

        $session = $this->analysis->findSessionByMatchId($match->id);
        if ($session === null) {
            throw new RallyValidationException(
                'Configure the match analysis session before completing it.',
                ['session' => 'No analysis session exists for this match yet.']
            );
        }

        $this->pdo->beginTransaction();

        try {
            $cleanLineup = $session->lineup;
            unset(
                $cleanLineup['_unsaved_event_ids'],
                $cleanLineup['_baseline_set_score'],
                $cleanLineup['_previous_completed'],
            );

            $this->analysis->upsertSession($match->id, [
                'match_video_id' => $session->matchVideoId,
                'starting_server' => $session->startingServer,
                'current_set' => $session->currentSet,
                'current_rotation' => $session->currentRotation,
                'current_server' => $session->currentServer,
                'lineup' => $cleanLineup,
                'status' => 'completed',
                'updated_by' => $actor->id,
            ]);

            $this->auditLogs->log(
                userId: $actor->id,
                clubId: $actor->clubId,
                action: 'analysis_session.completed',
                entityType: 'matches',
                entityId: $match->id,
                ipAddress: $ipAddress,
                metadata: ['match_id' => $match->id],
            );

            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }

        return [
            'ok' => true,
            'message' => 'Analysis saved. You can now start another set analysis.',
            'state' => $this->getStudioState($match->id, $actor),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function discardAnalysis(int $matchId, User $actor, ?string $ipAddress = null): array
    {
        if (!$this->canAnalyze($actor)) {
            throw new ForbiddenException('Only club staff can discard an unsaved analysis session.');
        }

        $match = $this->requireClubMatch($matchId, $actor);
        assert($actor->clubId !== null);

        $session = $this->analysis->findSessionByMatchId($match->id);
        if ($session === null || $session->status !== 'in_progress') {
            return [
                'ok' => true,
                'discardedCount' => 0,
                'message' => 'No active unsaved analysis.',
                'state' => $this->getStudioState($match->id, $actor),
            ];
        }

        $this->pdo->beginTransaction();

        try {
            $unsavedIds = $this->extractIntIdList($session->lineup['_unsaved_event_ids'] ?? null);
            $deletedCount = $this->analysis->deleteEventsByIds($match->id, $unsavedIds);

            $baseline = is_array($session->lineup['_baseline_set_score'] ?? null)
                ? $session->lineup['_baseline_set_score']
                : null;
            if ($baseline !== null) {
                $baseSet = (int) ($baseline['set_number'] ?? $session->currentSet);
                if (!empty($baseline['existed'])) {
                    $this->analysis->upsertSetScore(
                        $match->id,
                        $baseSet,
                        (int) ($baseline['club_points'] ?? 0),
                        (int) ($baseline['opponent_points'] ?? 0),
                    );
                } else {
                    $remainingInSet = $this->analysis->findEventsByMatchId($match->id, null, null, $baseSet);
                    if ($remainingInSet === []) {
                        $this->analysis->deleteSetByNumber($match->id, $baseSet);
                    }
                }
            }

            $this->analysis->rebuildPlayerMatchStatsFromEvents($match->id);

            $prevCompleted = is_array($session->lineup['_previous_completed'] ?? null)
                ? $session->lineup['_previous_completed']
                : null;
            if ($prevCompleted !== null) {
                $cleanLineup = $session->lineup;
                unset(
                    $cleanLineup['_unsaved_event_ids'],
                    $cleanLineup['_baseline_set_score'],
                    $cleanLineup['_previous_completed'],
                );

                $this->analysis->upsertSession($match->id, [
                    'match_video_id' => isset($prevCompleted['match_video_id']) ? (int) $prevCompleted['match_video_id'] : null,
                    'starting_server' => in_array($prevCompleted['starting_server'] ?? '', self::ALLOWED_SIDES, true)
                        ? (string) $prevCompleted['starting_server']
                        : $session->startingServer,
                    'current_set' => max(1, min(5, (int) ($prevCompleted['current_set'] ?? $session->currentSet))),
                    'current_rotation' => max(1, min(6, (int) ($prevCompleted['current_rotation'] ?? $session->currentRotation))),
                    'current_server' => in_array($prevCompleted['current_server'] ?? '', self::ALLOWED_SIDES, true)
                        ? (string) $prevCompleted['current_server']
                        : $session->currentServer,
                    'lineup' => $cleanLineup,
                    'status' => 'completed',
                    'updated_by' => $actor->id,
                ]);
            } else {
                $this->analysis->deleteSessionByMatchId($match->id);
            }

            $this->auditLogs->log(
                userId: $actor->id,
                clubId: $actor->clubId,
                action: 'analysis_session.discarded',
                entityType: 'matches',
                entityId: $match->id,
                ipAddress: $ipAddress,
                metadata: [
                    'match_id' => $match->id,
                    'discarded_count' => $deletedCount,
                ],
            );

            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }

        return [
            'ok' => true,
            'discardedCount' => $deletedCount,
            'message' => 'Unsaved analysis discarded.',
            'state' => $this->getStudioState($match->id, $actor),
        ];
    }

    /**
     * @return list<int>
     */
    private function extractIntIdList(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }

        $ids = [];
        foreach ($raw as $value) {
            if (is_int($value) || (is_string($value) && ctype_digit($value))) {
                $id = (int) $value;
                if ($id > 0) {
                    $ids[] = $id;
                }
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @return array<string, mixed>
     */
    public function getEvents(
        int $matchId,
        User $actor,
        ?int $playerUserId = null,
        ?string $skill = null,
        ?int $setNumber = null,
    ): array {
        $match = $this->requireClubMatch($matchId, $actor);

        $normalizedSkill = $skill !== null ? strtolower(trim($skill)) : null;
        if ($normalizedSkill !== null && $normalizedSkill !== '' && !in_array($normalizedSkill, self::ALLOWED_SKILLS, true)) {
            throw new BadRequestException('Query parameter "skill" is invalid.');
        }

        if ($setNumber !== null && ($setNumber < 1 || $setNumber > 5)) {
            throw new BadRequestException('Query parameter "set" must be between 1 and 5.');
        }

        $events = $this->analysis->findEventsByMatchId(
            matchId: $match->id,
            playerUserId: $playerUserId,
            skill: $normalizedSkill !== '' ? $normalizedSkill : null,
            setNumber: $setNumber,
        );

        return [
            'ok' => true,
            'matchId' => $match->id,
            'count' => count($events),
            'events' => array_map(static fn (MatchEvent $event): array => $event->toArray(), $events),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getMatchReportData(int $matchId, User $actor): array
    {
        $match = $this->requireClubMatch($matchId, $actor);
        assert($actor->clubId !== null);

        $sets = $this->matches->findSetsByMatchId($match->id);
        $videos = $this->videos->findByMatchId($match->id);
        $session = $this->analysis->findSessionByMatchId($match->id);
        $events = $this->analysis->findEventsByMatchId($match->id);
        $playerStats = $this->analysis->findPlayerMatchStats($match->id);
        $setterDistribution = $this->analysis->getSetterDistribution($match->id);
        $players = $this->analysis->findClubPlayersWithProfiles($actor->clubId, false);

        $teamKpis = $this->computeTeamKpis($playerStats);

        $playerCard = null;
        if ($actor->role === UserRole::Player) {
            $playerCard = $this->analysis->getPlayerMatchAndSeasonReport(
                matchId: $match->id,
                playerUserId: $actor->id,
                clubId: $actor->clubId,
                season: $match->season,
            );
        }

        return [
            'match' => $match,
            'sets' => $sets,
            'videos' => $videos,
            'session' => $session,
            'events' => $events,
            'playerStats' => $playerStats,
            'setterDistribution' => $setterDistribution,
            'players' => $players,
            'teamKpis' => $teamKpis,
            'playerCard' => $playerCard,
        ];
    }

    private function requireClubMatch(int $matchId, User $actor): MatchEntity
    {
        if (!$actor->role->isClubScoped() || $actor->clubId === null) {
            throw new ForbiddenException('Club workspace context is required.');
        }

        $match = $this->matches->findByIdForClub($matchId, $actor->clubId);
        if ($match === null) {
            throw new NotFoundException('Match not found.');
        }

        return $match;
    }

    /**
     * @param list<MatchSet> $sets
     */
    private function inferDefaultSet(array $sets): int
    {
        if ($sets === []) {
            return 1;
        }

        $last = $sets[count($sets) - 1];
        return max(1, min(5, $last->setNumber));
    }

    /**
     * @param array<int, ClubPlayer> $playersById
     * @return array<string, ?array<string, mixed>>
     */
    private function computeCourtPositions(?AnalysisSession $session, array $playersById): array
    {
        $result = [];
        for ($zone = 1; $zone <= 6; $zone++) {
            $result['p' . $zone] = null;
        }
        $result['setter'] = null;
        $result['libero'] = null;

        if ($session === null) {
            return $result;
        }

        $lineup = $session->lineup;
        $baseRotation = (int) ($lineup['base_rotation'] ?? $session->currentRotation);
        if ($baseRotation < 1 || $baseRotation > 6) {
            $baseRotation = 1;
        }

        $steps = ($session->currentRotation - $baseRotation + 6) % 6;
        for ($zone = 1; $zone <= 6; $zone++) {
            $sourceSlot = (($zone - 1 + $steps) % 6) + 1;
            $playerId = isset($lineup['p' . $sourceSlot]) ? (int) $lineup['p' . $sourceSlot] : 0;
            $player = $playersById[$playerId] ?? null;
            $result['p' . $zone] = $player?->toArray();
        }

        $setterId = isset($lineup['setter_user_id']) ? (int) $lineup['setter_user_id'] : 0;
        if ($setterId > 0 && isset($playersById[$setterId])) {
            $result['setter'] = $playersById[$setterId]->toArray();
        }

        $liberoId = isset($lineup['libero_user_id']) ? (int) $lineup['libero_user_id'] : 0;
        if ($liberoId > 0 && isset($playersById[$liberoId])) {
            $result['libero'] = $playersById[$liberoId]->toArray();
        }

        return $result;
    }

    /**
     * @param list<PlayerMatchStat> $stats
     * @return array<string, int|float>
     */
    private function computeTeamKpis(array $stats): array
    {
        $totals = [
            'pointsTotal' => 0,
            'servesTotal' => 0,
            'serveAces' => 0,
            'serveErrors' => 0,
            'receptionsTotal' => 0,
            'receptionPositive' => 0,
            'receptionPerfect' => 0,
            'receptionErrors' => 0,
            'attacksTotal' => 0,
            'attackKills' => 0,
            'attackErrors' => 0,
            'attackBlocked' => 0,
            'blocksKill' => 0,
            'digs' => 0,
        ];

        foreach ($stats as $stat) {
            $totals['pointsTotal'] += $stat->pointsTotal;
            $totals['servesTotal'] += $stat->servesTotal;
            $totals['serveAces'] += $stat->serveAces;
            $totals['serveErrors'] += $stat->serveErrors;
            $totals['receptionsTotal'] += $stat->receptionsTotal;
            $totals['receptionPositive'] += $stat->receptionPositive;
            $totals['receptionPerfect'] += $stat->receptionPerfect;
            $totals['receptionErrors'] += $stat->receptionErrors;
            $totals['attacksTotal'] += $stat->attacksTotal;
            $totals['attackKills'] += $stat->attackKills;
            $totals['attackErrors'] += $stat->attackErrors;
            $totals['attackBlocked'] += $stat->attackBlocked;
            $totals['blocksKill'] += $stat->blocksKill;
            $totals['digs'] += $stat->digs;
        }

        $totals['receptionPositivePct'] = $totals['receptionsTotal'] > 0
            ? round(($totals['receptionPositive'] / $totals['receptionsTotal']) * 100, 1)
            : 0.0;
        $totals['receptionPerfectPct'] = $totals['receptionsTotal'] > 0
            ? round(($totals['receptionPerfect'] / $totals['receptionsTotal']) * 100, 1)
            : 0.0;
        $totals['attackKillPct'] = $totals['attacksTotal'] > 0
            ? round(($totals['attackKills'] / $totals['attacksTotal']) * 100, 1)
            : 0.0;
        $totals['attackNetEfficiencyPct'] = $totals['attacksTotal'] > 0
            ? round((($totals['attackKills'] - $totals['attackErrors'] - $totals['attackBlocked']) / $totals['attacksTotal']) * 100, 1)
            : 0.0;

        return $totals;
    }

    private function parseIntRange(mixed $value, int $min, int $max): ?int
    {
        if (is_int($value)) {
            return ($value >= $min && $value <= $max) ? $value : null;
        }

        if (!is_scalar($value)) {
            return null;
        }

        $parsed = filter_var(trim((string) $value), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => $min, 'max_range' => $max],
        ]);

        return $parsed === false ? null : $parsed;
    }
}
