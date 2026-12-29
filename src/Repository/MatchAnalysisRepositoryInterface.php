<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\AnalysisSession;
use App\Model\ClubPlayer;
use App\Model\MatchEvent;
use App\Model\MatchSet;
use App\Model\PlayerMatchStat;

interface MatchAnalysisRepositoryInterface
{
    public function findSessionByMatchId(int $matchId): ?AnalysisSession;

    /**
     * @param array{
     *     match_video_id: ?int,
     *     starting_server: string,
     *     current_set: int,
     *     current_rotation: int,
     *     current_server: string,
     *     lineup: array<string, mixed>,
     *     status: string,
     *     updated_by: ?int
     * } $data
     */
    public function upsertSession(int $matchId, array $data): AnalysisSession;

    /**
     * @return list<ClubPlayer>
     */
    public function findClubPlayersWithProfiles(int $clubId, bool $activeOnly = false): array;

    public function findClubPlayerByUserId(int $clubId, int $userId): ?ClubPlayer;

    /**
     * @return list<MatchEvent>
     */
    public function findEventsByMatchId(
        int $matchId,
        ?int $playerUserId = null,
        ?string $skill = null,
        ?int $setNumber = null,
    ): array;

    public function findEventByIdForMatch(int $matchId, int $eventId): ?MatchEvent;

    /**
     * @return list<MatchEvent>
     */
    public function findRallyEvents(int $matchId, int $setNumber, int $rallyNumber): array;

    public function getNextRallyNumber(int $matchId, int $setNumber): int;

    /**
     * @param list<array{
     *     match_video_id: ?int,
     *     player_user_id: ?int,
     *     set_number: int,
     *     rally_number: int,
     *     skill: string,
     *     evaluation: string,
     *     zone_from: ?int,
     *     zone_to: ?int,
     *     video_timestamp_sec: int,
     *     team_side: string,
     *     action_detail: ?string,
     *     rotation: ?int,
     *     point_awarded_to: ?string,
     *     description: ?string,
     *     created_by: ?int
     * }> $events
     * @return list<MatchEvent>
     */
    public function insertEvents(int $matchId, array $events): array;

    public function deleteEventById(int $matchId, int $eventId): bool;

    public function deleteRallyEvents(int $matchId, int $setNumber, int $rallyNumber): int;

    /**
     * @param list<int> $eventIds
     */
    public function deleteEventsByIds(int $matchId, array $eventIds): int;

    public function deleteSetByNumber(int $matchId, int $setNumber): bool;

    public function deleteSessionByMatchId(int $matchId): bool;

    public function findSetByNumber(int $matchId, int $setNumber): ?MatchSet;

    public function upsertSetScore(int $matchId, int $setNumber, int $clubPoints, int $opponentPoints): MatchSet;

    /**
     * @return list<PlayerMatchStat>
     */
    public function findPlayerMatchStats(int $matchId): array;

    public function rebuildPlayerMatchStatsFromEvents(int $matchId): void;

    /**
     * @return list<array{
     *     key: string,
     *     label: string,
     *     setsCount: int,
     *     sharePct: float,
     *     attacksCount: int,
     *     attackKills: int,
     *     attackErrors: int,
     *     attackBlocked: int,
     *     killPct: float
     * }>
     */
    public function getSetterDistribution(int $matchId): array;

    /**
     * @return array{
     *     player: ?ClubPlayer,
     *     matchStat: ?PlayerMatchStat,
     *     seasonStats: ?array<string, mixed>,
     *     events: list<MatchEvent>
     * }
     */
    public function getPlayerMatchAndSeasonReport(
        int $matchId,
        int $playerUserId,
        int $clubId,
        string $season,
    ): array;
}
