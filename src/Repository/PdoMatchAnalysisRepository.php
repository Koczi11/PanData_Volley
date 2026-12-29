<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\AnalysisSession;
use App\Model\ClubPlayer;
use App\Model\MatchEvent;
use App\Model\MatchSet;
use App\Model\PlayerMatchStat;

final class PdoMatchAnalysisRepository implements MatchAnalysisRepositoryInterface
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    public function findSessionByMatchId(int $matchId): ?AnalysisSession
    {
        $statement = $this->pdo->prepare(
            'SELECT match_id, match_video_id, starting_server, current_set, current_rotation,
                    current_server, lineup_json, status, updated_by, created_at, updated_at
             FROM match_analysis_sessions
             WHERE match_id = :match_id
             LIMIT 1'
        );
        $statement->bindValue(':match_id', $matchId, \PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            return null;
        }

        return AnalysisSession::fromRow($row);
    }

    public function upsertSession(int $matchId, array $data): AnalysisSession
    {
        $lineupJson = json_encode(
            $data['lineup'],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
        );

        $statement = $this->pdo->prepare(
            'INSERT INTO match_analysis_sessions (
                match_id, match_video_id, starting_server, current_set,
                current_rotation, current_server, lineup_json, status, updated_by
             ) VALUES (
                :match_id, :match_video_id, :starting_server, :current_set,
                :current_rotation, :current_server, CAST(:lineup_json AS jsonb), :status, :updated_by
             )
             ON CONFLICT (match_id) DO UPDATE SET
                match_video_id = EXCLUDED.match_video_id,
                starting_server = EXCLUDED.starting_server,
                current_set = EXCLUDED.current_set,
                current_rotation = EXCLUDED.current_rotation,
                current_server = EXCLUDED.current_server,
                lineup_json = EXCLUDED.lineup_json,
                status = EXCLUDED.status,
                updated_by = EXCLUDED.updated_by
             RETURNING match_id, match_video_id, starting_server, current_set, current_rotation,
                       current_server, lineup_json, status, updated_by, created_at, updated_at'
        );

        $statement->bindValue(':match_id', $matchId, \PDO::PARAM_INT);
        $this->bindNullableInt($statement, ':match_video_id', $data['match_video_id']);
        $statement->bindValue(':starting_server', $data['starting_server'], \PDO::PARAM_STR);
        $statement->bindValue(':current_set', $data['current_set'], \PDO::PARAM_INT);
        $statement->bindValue(':current_rotation', $data['current_rotation'], \PDO::PARAM_INT);
        $statement->bindValue(':current_server', $data['current_server'], \PDO::PARAM_STR);
        $statement->bindValue(':lineup_json', $lineupJson, \PDO::PARAM_STR);
        $statement->bindValue(':status', $data['status'], \PDO::PARAM_STR);
        $this->bindNullableInt($statement, ':updated_by', $data['updated_by']);
        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            throw new \RuntimeException('Failed to upsert match analysis session.');
        }

        return AnalysisSession::fromRow($row);
    }

    public function findClubPlayersWithProfiles(int $clubId, bool $activeOnly = false): array
    {
        $sql = "SELECT
                    u.id AS user_id,
                    u.first_name,
                    u.last_name,
                    u.email,
                    u.is_active,
                    pp.jersey_number,
                    pp.position,
                    pp.height_cm,
                    pp.reach_attack_cm,
                    pp.reach_block_cm,
                    pp.dominant_hand,
                    pp.birth_date,
                    pp.status
                FROM users u
                JOIN roles r ON r.id = u.role_id
                JOIN player_profiles pp ON pp.user_id = u.id
                WHERE u.club_id = :club_id
                  AND r.code = 'player'";

        if ($activeOnly) {
            $sql .= " AND u.is_active = TRUE AND pp.status = 'active'";
        }

        $sql .= ' ORDER BY pp.jersey_number ASC NULLS LAST, u.last_name ASC, u.first_name ASC';

        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':club_id', $clubId, \PDO::PARAM_INT);
        $statement->execute();

        $rows = $statement->fetchAll();
        if (!is_array($rows)) {
            return [];
        }

        return array_map(
            static fn (array $row): ClubPlayer => ClubPlayer::fromRow($row),
            $rows,
        );
    }

    public function findClubPlayerByUserId(int $clubId, int $userId): ?ClubPlayer
    {
        $statement = $this->pdo->prepare(
            "SELECT
                u.id AS user_id,
                u.first_name,
                u.last_name,
                u.email,
                u.is_active,
                pp.jersey_number,
                pp.position,
                pp.height_cm,
                pp.reach_attack_cm,
                pp.reach_block_cm,
                pp.dominant_hand,
                pp.birth_date,
                pp.status
             FROM users u
             JOIN roles r ON r.id = u.role_id
             JOIN player_profiles pp ON pp.user_id = u.id
             WHERE u.club_id = :club_id
               AND u.id = :user_id
               AND r.code = 'player'
             LIMIT 1"
        );
        $statement->bindValue(':club_id', $clubId, \PDO::PARAM_INT);
        $statement->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            return null;
        }

        return ClubPlayer::fromRow($row);
    }

    public function findEventsByMatchId(
        int $matchId,
        ?int $playerUserId = null,
        ?string $skill = null,
        ?int $setNumber = null,
    ): array {
        $conditions = ['me.match_id = :match_id'];
        $bindings = [
            ':match_id' => ['value' => $matchId, 'type' => \PDO::PARAM_INT],
        ];

        if ($playerUserId !== null) {
            $conditions[] = 'me.player_user_id = :player_user_id';
            $bindings[':player_user_id'] = ['value' => $playerUserId, 'type' => \PDO::PARAM_INT];
        }

        if ($skill !== null && $skill !== '') {
            $conditions[] = 'me.skill = :skill';
            $bindings[':skill'] = ['value' => $skill, 'type' => \PDO::PARAM_STR];
        }

        if ($setNumber !== null) {
            $conditions[] = 'me.set_number = :set_number';
            $bindings[':set_number'] = ['value' => $setNumber, 'type' => \PDO::PARAM_INT];
        }

        $sql = 'SELECT
                    me.id,
                    me.match_id,
                    me.match_video_id,
                    me.player_user_id,
                    me.set_number,
                    me.rally_number,
                    me.skill,
                    me.evaluation,
                    me.zone_from,
                    me.zone_to,
                    me.video_timestamp_sec,
                    me.description,
                    me.created_by,
                    me.created_at,
                    me.team_side,
                    me.action_detail,
                    me.rotation,
                    me.point_awarded_to,
                    CASE
                        WHEN u.id IS NOT NULL THEN (u.first_name || \' \' || u.last_name)
                        ELSE NULL
                    END AS player_name,
                    pp.jersey_number AS player_jersey_number,
                    pp.position AS player_position
                FROM match_events me
                LEFT JOIN users u ON u.id = me.player_user_id
                LEFT JOIN player_profiles pp ON pp.user_id = me.player_user_id
                WHERE ' . implode(' AND ', $conditions) . '
                ORDER BY me.set_number ASC, me.rally_number ASC, me.id ASC';

        $statement = $this->pdo->prepare($sql);
        foreach ($bindings as $param => $binding) {
            $statement->bindValue($param, $binding['value'], $binding['type']);
        }
        $statement->execute();

        $rows = $statement->fetchAll();
        if (!is_array($rows)) {
            return [];
        }

        return array_map(
            static fn (array $row): MatchEvent => MatchEvent::fromRow($row),
            $rows,
        );
    }

    public function findEventByIdForMatch(int $matchId, int $eventId): ?MatchEvent
    {
        $statement = $this->pdo->prepare(
            'SELECT
                me.id,
                me.match_id,
                me.match_video_id,
                me.player_user_id,
                me.set_number,
                me.rally_number,
                me.skill,
                me.evaluation,
                me.zone_from,
                me.zone_to,
                me.video_timestamp_sec,
                me.description,
                me.created_by,
                me.created_at,
                me.team_side,
                me.action_detail,
                me.rotation,
                me.point_awarded_to,
                CASE
                    WHEN u.id IS NOT NULL THEN (u.first_name || \' \' || u.last_name)
                    ELSE NULL
                END AS player_name,
                pp.jersey_number AS player_jersey_number,
                pp.position AS player_position
             FROM match_events me
             LEFT JOIN users u ON u.id = me.player_user_id
             LEFT JOIN player_profiles pp ON pp.user_id = me.player_user_id
             WHERE me.match_id = :match_id AND me.id = :id
             LIMIT 1'
        );
        $statement->bindValue(':match_id', $matchId, \PDO::PARAM_INT);
        $statement->bindValue(':id', $eventId, \PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            return null;
        }

        return MatchEvent::fromRow($row);
    }

    public function findRallyEvents(int $matchId, int $setNumber, int $rallyNumber): array
    {
        $statement = $this->pdo->prepare(
            'SELECT
                me.id,
                me.match_id,
                me.match_video_id,
                me.player_user_id,
                me.set_number,
                me.rally_number,
                me.skill,
                me.evaluation,
                me.zone_from,
                me.zone_to,
                me.video_timestamp_sec,
                me.description,
                me.created_by,
                me.created_at,
                me.team_side,
                me.action_detail,
                me.rotation,
                me.point_awarded_to,
                CASE
                    WHEN u.id IS NOT NULL THEN (u.first_name || \' \' || u.last_name)
                    ELSE NULL
                END AS player_name,
                pp.jersey_number AS player_jersey_number,
                pp.position AS player_position
             FROM match_events me
             LEFT JOIN users u ON u.id = me.player_user_id
             LEFT JOIN player_profiles pp ON pp.user_id = me.player_user_id
             WHERE me.match_id = :match_id
               AND me.set_number = :set_number
               AND me.rally_number = :rally_number
             ORDER BY me.id ASC'
        );
        $statement->bindValue(':match_id', $matchId, \PDO::PARAM_INT);
        $statement->bindValue(':set_number', $setNumber, \PDO::PARAM_INT);
        $statement->bindValue(':rally_number', $rallyNumber, \PDO::PARAM_INT);
        $statement->execute();

        $rows = $statement->fetchAll();
        if (!is_array($rows)) {
            return [];
        }

        return array_map(
            static fn (array $row): MatchEvent => MatchEvent::fromRow($row),
            $rows,
        );
    }

    public function getNextRallyNumber(int $matchId, int $setNumber): int
    {
        $statement = $this->pdo->prepare(
            'SELECT COALESCE(MAX(rally_number), 0) + 1
             FROM match_events
             WHERE match_id = :match_id AND set_number = :set_number'
        );
        $statement->bindValue(':match_id', $matchId, \PDO::PARAM_INT);
        $statement->bindValue(':set_number', $setNumber, \PDO::PARAM_INT);
        $statement->execute();

        return max(1, (int) $statement->fetchColumn());
    }

    public function insertEvents(int $matchId, array $events): array
    {
        if ($events === []) {
            return [];
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO match_events (
                match_id, match_video_id, player_user_id, set_number, rally_number,
                skill, evaluation, zone_from, zone_to, video_timestamp_sec,
                team_side, action_detail, rotation, point_awarded_to, description, created_by
             ) VALUES (
                :match_id, :match_video_id, :player_user_id, :set_number, :rally_number,
                :skill, :evaluation, :zone_from, :zone_to, :video_timestamp_sec,
                :team_side, :action_detail, :rotation, :point_awarded_to, :description, :created_by
             )
             RETURNING id'
        );

        $insertedIds = [];
        foreach ($events as $event) {
            $statement->bindValue(':match_id', $matchId, \PDO::PARAM_INT);
            $this->bindNullableInt($statement, ':match_video_id', $event['match_video_id']);
            $this->bindNullableInt($statement, ':player_user_id', $event['player_user_id']);
            $statement->bindValue(':set_number', $event['set_number'], \PDO::PARAM_INT);
            $statement->bindValue(':rally_number', $event['rally_number'], \PDO::PARAM_INT);
            $statement->bindValue(':skill', $event['skill'], \PDO::PARAM_STR);
            $statement->bindValue(':evaluation', $event['evaluation'], \PDO::PARAM_STR);
            $this->bindNullableInt($statement, ':zone_from', $event['zone_from']);
            $this->bindNullableInt($statement, ':zone_to', $event['zone_to']);
            $statement->bindValue(':video_timestamp_sec', $event['video_timestamp_sec'], \PDO::PARAM_INT);
            $statement->bindValue(':team_side', $event['team_side'], \PDO::PARAM_STR);
            $this->bindNullableString($statement, ':action_detail', $event['action_detail']);
            $this->bindNullableInt($statement, ':rotation', $event['rotation']);
            $this->bindNullableString($statement, ':point_awarded_to', $event['point_awarded_to']);
            $this->bindNullableString($statement, ':description', $event['description']);
            $this->bindNullableInt($statement, ':created_by', $event['created_by']);
            $statement->execute();

            $insertedIds[] = (int) $statement->fetchColumn();
        }

        $placeholders = [];
        foreach ($insertedIds as $index => $id) {
            $placeholders[] = ':id' . $index;
        }

        $fetch = $this->pdo->prepare(
            'SELECT
                me.id,
                me.match_id,
                me.match_video_id,
                me.player_user_id,
                me.set_number,
                me.rally_number,
                me.skill,
                me.evaluation,
                me.zone_from,
                me.zone_to,
                me.video_timestamp_sec,
                me.description,
                me.created_by,
                me.created_at,
                me.team_side,
                me.action_detail,
                me.rotation,
                me.point_awarded_to,
                CASE
                    WHEN u.id IS NOT NULL THEN (u.first_name || \' \' || u.last_name)
                    ELSE NULL
                END AS player_name,
                pp.jersey_number AS player_jersey_number,
                pp.position AS player_position
             FROM match_events me
             LEFT JOIN users u ON u.id = me.player_user_id
             LEFT JOIN player_profiles pp ON pp.user_id = me.player_user_id
             WHERE me.id IN (' . implode(', ', $placeholders) . ')
             ORDER BY me.id ASC'
        );

        foreach ($insertedIds as $index => $id) {
            $fetch->bindValue(':id' . $index, $id, \PDO::PARAM_INT);
        }
        $fetch->execute();

        $rows = $fetch->fetchAll();
        if (!is_array($rows)) {
            return [];
        }

        return array_map(
            static fn (array $row): MatchEvent => MatchEvent::fromRow($row),
            $rows,
        );
    }

    public function deleteEventById(int $matchId, int $eventId): bool
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM match_events
             WHERE match_id = :match_id AND id = :id'
        );
        $statement->bindValue(':match_id', $matchId, \PDO::PARAM_INT);
        $statement->bindValue(':id', $eventId, \PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() > 0;
    }

    public function deleteRallyEvents(int $matchId, int $setNumber, int $rallyNumber): int
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM match_events
             WHERE match_id = :match_id
               AND set_number = :set_number
               AND rally_number = :rally_number'
        );
        $statement->bindValue(':match_id', $matchId, \PDO::PARAM_INT);
        $statement->bindValue(':set_number', $setNumber, \PDO::PARAM_INT);
        $statement->bindValue(':rally_number', $rallyNumber, \PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount();
    }

    public function deleteEventsByIds(int $matchId, array $eventIds): int
    {
        if ($eventIds === []) {
            return 0;
        }

        $placeholders = [];
        $uniqueIds = array_values(array_unique(array_map('intval', $eventIds)));
        foreach ($uniqueIds as $index => $eventId) {
            $placeholders[] = ':id' . $index;
        }

        $statement = $this->pdo->prepare(
            'DELETE FROM match_events
             WHERE match_id = :match_id
               AND id IN (' . implode(', ', $placeholders) . ')'
        );
        $statement->bindValue(':match_id', $matchId, \PDO::PARAM_INT);
        foreach ($uniqueIds as $index => $eventId) {
            $statement->bindValue(':id' . $index, $eventId, \PDO::PARAM_INT);
        }
        $statement->execute();

        return $statement->rowCount();
    }

    public function deleteSetByNumber(int $matchId, int $setNumber): bool
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM match_sets
             WHERE match_id = :match_id AND set_number = :set_number'
        );
        $statement->bindValue(':match_id', $matchId, \PDO::PARAM_INT);
        $statement->bindValue(':set_number', $setNumber, \PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() > 0;
    }

    public function deleteSessionByMatchId(int $matchId): bool
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM match_analysis_sessions
             WHERE match_id = :match_id'
        );
        $statement->bindValue(':match_id', $matchId, \PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() > 0;
    }

    public function findSetByNumber(int $matchId, int $setNumber): ?MatchSet
    {
        $statement = $this->pdo->prepare(
            'SELECT id, match_id, set_number, club_points, opponent_points, duration_minutes
             FROM match_sets
             WHERE match_id = :match_id AND set_number = :set_number
             LIMIT 1'
        );
        $statement->bindValue(':match_id', $matchId, \PDO::PARAM_INT);
        $statement->bindValue(':set_number', $setNumber, \PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            return null;
        }

        return MatchSet::fromRow($row);
    }

    public function upsertSetScore(int $matchId, int $setNumber, int $clubPoints, int $opponentPoints): MatchSet
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO match_sets (match_id, set_number, club_points, opponent_points)
             VALUES (:match_id, :set_number, :club_points, :opponent_points)
             ON CONFLICT (match_id, set_number) DO UPDATE SET
                club_points = EXCLUDED.club_points,
                opponent_points = EXCLUDED.opponent_points
             RETURNING id, match_id, set_number, club_points, opponent_points, duration_minutes'
        );
        $statement->bindValue(':match_id', $matchId, \PDO::PARAM_INT);
        $statement->bindValue(':set_number', $setNumber, \PDO::PARAM_INT);
        $statement->bindValue(':club_points', max(0, $clubPoints), \PDO::PARAM_INT);
        $statement->bindValue(':opponent_points', max(0, $opponentPoints), \PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            throw new \RuntimeException('Failed to upsert match set score.');
        }

        return MatchSet::fromRow($row);
    }

    public function findPlayerMatchStats(int $matchId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT
                pms.id,
                pms.match_id,
                pms.player_user_id,
                pms.player_name_snapshot,
                pms.jersey_number,
                pms.sets_played,
                pms.points_total,
                pms.serves_total,
                pms.serve_aces,
                pms.serve_errors,
                pms.receptions_total,
                pms.reception_positive,
                pms.reception_perfect,
                pms.reception_errors,
                pms.attacks_total,
                pms.attack_kills,
                pms.attack_errors,
                pms.attack_blocked,
                pms.blocks_kill,
                pms.digs,
                pp.position
             FROM player_match_stats pms
             LEFT JOIN player_profiles pp ON pp.user_id = pms.player_user_id
             WHERE pms.match_id = :match_id
             ORDER BY pms.points_total DESC, pms.jersey_number ASC NULLS LAST, pms.player_name_snapshot ASC'
        );
        $statement->bindValue(':match_id', $matchId, \PDO::PARAM_INT);
        $statement->execute();

        $rows = $statement->fetchAll();
        if (!is_array($rows)) {
            return [];
        }

        return array_map(
            static fn (array $row): PlayerMatchStat => PlayerMatchStat::fromRow($row),
            $rows,
        );
    }

    public function rebuildPlayerMatchStatsFromEvents(int $matchId): void
    {
        $delete = $this->pdo->prepare('DELETE FROM player_match_stats WHERE match_id = :match_id');
        $delete->bindValue(':match_id', $matchId, \PDO::PARAM_INT);
        $delete->execute();

        $insert = $this->pdo->prepare(
            "INSERT INTO player_match_stats (
                match_id,
                player_user_id,
                player_name_snapshot,
                jersey_number,
                sets_played,
                points_total,
                serves_total,
                serve_aces,
                serve_errors,
                receptions_total,
                reception_positive,
                reception_perfect,
                reception_errors,
                attacks_total,
                attack_kills,
                attack_errors,
                attack_blocked,
                blocks_kill,
                digs
             )
             SELECT
                me.match_id,
                me.player_user_id,
                (u.first_name || ' ' || u.last_name) AS player_name_snapshot,
                pp.jersey_number,
                LEAST(5, GREATEST(1, COUNT(DISTINCT me.set_number)))::SMALLINT AS sets_played,
                (
                    COUNT(*) FILTER (WHERE me.skill = 'serve' AND me.evaluation = 'kill')
                    + COUNT(*) FILTER (WHERE me.skill = 'attack' AND me.evaluation = 'kill')
                    + COUNT(*) FILTER (WHERE me.skill = 'block' AND me.evaluation = 'kill')
                )::SMALLINT AS points_total,
                COUNT(*) FILTER (WHERE me.skill = 'serve')::SMALLINT AS serves_total,
                COUNT(*) FILTER (WHERE me.skill = 'serve' AND me.evaluation = 'kill')::SMALLINT AS serve_aces,
                COUNT(*) FILTER (WHERE me.skill = 'serve' AND me.evaluation = 'error')::SMALLINT AS serve_errors,
                COUNT(*) FILTER (WHERE me.skill = 'reception')::SMALLINT AS receptions_total,
                COUNT(*) FILTER (WHERE me.skill = 'reception' AND me.evaluation IN ('perfect', 'positive'))::SMALLINT AS reception_positive,
                COUNT(*) FILTER (WHERE me.skill = 'reception' AND me.evaluation = 'perfect')::SMALLINT AS reception_perfect,
                COUNT(*) FILTER (WHERE me.skill = 'reception' AND me.evaluation = 'error')::SMALLINT AS reception_errors,
                COUNT(*) FILTER (WHERE me.skill = 'attack')::SMALLINT AS attacks_total,
                COUNT(*) FILTER (WHERE me.skill = 'attack' AND me.evaluation = 'kill')::SMALLINT AS attack_kills,
                COUNT(*) FILTER (WHERE me.skill = 'attack' AND me.evaluation = 'error')::SMALLINT AS attack_errors,
                COUNT(*) FILTER (WHERE me.skill = 'attack' AND me.evaluation = 'blocked')::SMALLINT AS attack_blocked,
                COUNT(*) FILTER (WHERE me.skill = 'block' AND me.evaluation = 'kill')::SMALLINT AS blocks_kill,
                COUNT(*) FILTER (WHERE me.skill = 'dig' AND me.evaluation <> 'error')::SMALLINT AS digs
             FROM match_events me
             JOIN users u ON u.id = me.player_user_id
             JOIN player_profiles pp ON pp.user_id = u.id
             WHERE me.match_id = :match_id
               AND me.team_side = 'club'
               AND me.player_user_id IS NOT NULL
             GROUP BY me.match_id, me.player_user_id, u.first_name, u.last_name, pp.jersey_number"
        );
        $insert->bindValue(':match_id', $matchId, \PDO::PARAM_INT);
        $insert->execute();
    }

    public function getSetterDistribution(int $matchId): array
    {
        $events = $this->findEventsByMatchId($matchId);

        $zones = [
            'left_wing' => ['label' => 'Left Wing (Zone 4)', 'sets' => 0, 'attacks' => 0, 'kills' => 0, 'errors' => 0, 'blocked' => 0],
            'right_wing' => ['label' => 'Right Wing (Zone 2)', 'sets' => 0, 'attacks' => 0, 'kills' => 0, 'errors' => 0, 'blocked' => 0],
            'middle_quick' => ['label' => 'Middle Quick (Zone 3)', 'sets' => 0, 'attacks' => 0, 'kills' => 0, 'errors' => 0, 'blocked' => 0],
            'pipe' => ['label' => 'Pipe (Zone 6)', 'sets' => 0, 'attacks' => 0, 'kills' => 0, 'errors' => 0, 'blocked' => 0],
            'back_row' => ['label' => 'Back Row (Zone 1)', 'sets' => 0, 'attacks' => 0, 'kills' => 0, 'errors' => 0, 'blocked' => 0],
            'dump' => ['label' => 'Setter Dump', 'sets' => 0, 'attacks' => 0, 'kills' => 0, 'errors' => 0, 'blocked' => 0],
        ];

        $aliasMap = [
            'left_wing' => 'left_wing',
            'zone4_high' => 'left_wing',
            'zone4' => 'left_wing',
            'right_wing' => 'right_wing',
            'zone2_right' => 'right_wing',
            'zone2' => 'right_wing',
            'middle_quick' => 'middle_quick',
            'quick_middle' => 'middle_quick',
            'quick' => 'middle_quick',
            'pipe' => 'pipe',
            'back_row' => 'back_row',
            'zone1' => 'back_row',
            'dump' => 'dump',
            'setter_dump' => 'dump',
        ];

        $clubEventsCount = count($events);
        for ($i = 0; $i < $clubEventsCount; $i++) {
            $event = $events[$i];
            if ($event->teamSide !== 'club') {
                continue;
            }

            if ($event->skill === 'set') {
                $detail = strtolower((string) ($event->actionDetail ?? ''));
                $zoneKey = $aliasMap[$detail] ?? $this->inferSetZoneFromZones($event->zoneTo);
                if ($zoneKey === null || !isset($zones[$zoneKey])) {
                    continue;
                }

                $zones[$zoneKey]['sets']++;

                if ($zoneKey === 'dump') {
                    $zones[$zoneKey]['attacks']++;
                    if ($event->evaluation === 'kill') {
                        $zones[$zoneKey]['kills']++;
                    } elseif ($event->evaluation === 'error') {
                        $zones[$zoneKey]['errors']++;
                    } elseif ($event->evaluation === 'blocked') {
                        $zones[$zoneKey]['blocked']++;
                    }
                    continue;
                }

                for ($j = $i + 1; $j < $clubEventsCount; $j++) {
                    $candidate = $events[$j];
                    if ($candidate->setNumber !== $event->setNumber || $candidate->rallyNumber !== $event->rallyNumber) {
                        break;
                    }
                    if ($candidate->teamSide === 'club' && $candidate->skill === 'attack') {
                        $zones[$zoneKey]['attacks']++;
                        if ($candidate->evaluation === 'kill') {
                            $zones[$zoneKey]['kills']++;
                        } elseif ($candidate->evaluation === 'error') {
                            $zones[$zoneKey]['errors']++;
                        } elseif ($candidate->evaluation === 'blocked') {
                            $zones[$zoneKey]['blocked']++;
                        }
                        break;
                    }
                    if ($candidate->teamSide === 'club' && $candidate->skill === 'set') {
                        break;
                    }
                }
            } elseif ($event->skill === 'attack' && in_array(strtolower((string) ($event->actionDetail ?? '')), ['dump', 'setter_dump'], true)) {
                $zones['dump']['sets']++;
                $zones['dump']['attacks']++;
                if ($event->evaluation === 'kill') {
                    $zones['dump']['kills']++;
                } elseif ($event->evaluation === 'error') {
                    $zones['dump']['errors']++;
                } elseif ($event->evaluation === 'blocked') {
                    $zones['dump']['blocked']++;
                }
            }
        }

        $totalSets = 0;
        foreach ($zones as $bucket) {
            $totalSets += $bucket['sets'];
        }

        $result = [];
        foreach ($zones as $key => $bucket) {
            $setsCount = $bucket['sets'];
            $attacksCount = $bucket['attacks'];
            $result[] = [
                'key' => $key,
                'label' => $bucket['label'],
                'setsCount' => $setsCount,
                'sharePct' => $totalSets > 0 ? round(($setsCount / $totalSets) * 100, 1) : 0.0,
                'attacksCount' => $attacksCount,
                'attackKills' => $bucket['kills'],
                'attackErrors' => $bucket['errors'],
                'attackBlocked' => $bucket['blocked'],
                'killPct' => $attacksCount > 0 ? round(($bucket['kills'] / $attacksCount) * 100, 1) : 0.0,
            ];
        }

        return $result;
    }

    public function getPlayerMatchAndSeasonReport(
        int $matchId,
        int $playerUserId,
        int $clubId,
        string $season,
    ): array {
        $player = $this->findClubPlayerByUserId($clubId, $playerUserId);

        $statStatement = $this->pdo->prepare(
            'SELECT
                pms.id,
                pms.match_id,
                pms.player_user_id,
                pms.player_name_snapshot,
                pms.jersey_number,
                pms.sets_played,
                pms.points_total,
                pms.serves_total,
                pms.serve_aces,
                pms.serve_errors,
                pms.receptions_total,
                pms.reception_positive,
                pms.reception_perfect,
                pms.reception_errors,
                pms.attacks_total,
                pms.attack_kills,
                pms.attack_errors,
                pms.attack_blocked,
                pms.blocks_kill,
                pms.digs,
                pp.position
             FROM player_match_stats pms
             LEFT JOIN player_profiles pp ON pp.user_id = pms.player_user_id
             WHERE pms.match_id = :match_id AND pms.player_user_id = :player_user_id
             LIMIT 1'
        );
        $statStatement->bindValue(':match_id', $matchId, \PDO::PARAM_INT);
        $statStatement->bindValue(':player_user_id', $playerUserId, \PDO::PARAM_INT);
        $statStatement->execute();
        $statRow = $statStatement->fetch();
        $matchStat = is_array($statRow) ? PlayerMatchStat::fromRow($statRow) : null;

        $seasonStatement = $this->pdo->prepare(
            'SELECT
                player_user_id,
                club_id,
                club_name,
                season,
                full_name,
                jersey_number,
                position,
                player_status,
                matches_played,
                sets_played,
                points_total,
                serves_total,
                serve_aces,
                serve_errors,
                receptions_total,
                reception_positive,
                reception_perfect,
                reception_errors,
                positive_reception_pct,
                perfect_reception_pct,
                attacks_total,
                attack_kills,
                attack_errors,
                attack_blocked,
                attack_efficiency_pct,
                attack_net_efficiency_pct,
                blocks_kill,
                digs
             FROM v_player_season_stats
             WHERE player_user_id = :player_user_id
               AND club_id = :club_id
               AND season = :season
             LIMIT 1'
        );
        $seasonStatement->bindValue(':player_user_id', $playerUserId, \PDO::PARAM_INT);
        $seasonStatement->bindValue(':club_id', $clubId, \PDO::PARAM_INT);
        $seasonStatement->bindValue(':season', $season, \PDO::PARAM_STR);
        $seasonStatement->execute();
        $seasonRow = $seasonStatement->fetch();

        $events = $this->findEventsByMatchId($matchId, $playerUserId);

        return [
            'player' => $player,
            'matchStat' => $matchStat,
            'seasonStats' => is_array($seasonRow) ? $seasonRow : null,
            'events' => $events,
        ];
    }

    private function inferSetZoneFromZones(?int $zoneTo): ?string
    {
        return match ($zoneTo) {
            4 => 'left_wing',
            2 => 'right_wing',
            3 => 'middle_quick',
            6 => 'pipe',
            1 => 'back_row',
            default => null,
        };
    }

    private function bindNullableInt(\PDOStatement $statement, string $param, ?int $value): void
    {
        if ($value === null) {
            $statement->bindValue($param, null, \PDO::PARAM_NULL);
            return;
        }

        $statement->bindValue($param, $value, \PDO::PARAM_INT);
    }

    private function bindNullableString(\PDOStatement $statement, string $param, ?string $value): void
    {
        if ($value === null) {
            $statement->bindValue($param, null, \PDO::PARAM_NULL);
            return;
        }

        $statement->bindValue($param, $value, \PDO::PARAM_STR);
    }
}
