<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\PlayerDirectoryItem;
use App\Model\PlayerMatchHistoryEntry;

final class PdoPlayerDirectoryRepository implements PlayerDirectoryRepositoryInterface
{
    private const SQUAD_BASE_CTE = <<<'SQL'
        WITH season_agg AS (
            SELECT
                v.player_user_id,
                COALESCE(SUM(v.matches_played), 0)::INTEGER AS matches_played,
                COALESCE(SUM(v.sets_played), 0)::INTEGER AS sets_played,
                COALESCE(SUM(v.points_total), 0)::INTEGER AS points_total,
                COALESCE(SUM(v.serves_total), 0)::INTEGER AS serves_total,
                COALESCE(SUM(v.serve_aces), 0)::INTEGER AS serve_aces,
                COALESCE(SUM(v.serve_errors), 0)::INTEGER AS serve_errors,
                COALESCE(SUM(v.receptions_total), 0)::INTEGER AS receptions_total,
                COALESCE(SUM(v.reception_positive), 0)::INTEGER AS reception_positive,
                COALESCE(SUM(v.reception_perfect), 0)::INTEGER AS reception_perfect,
                COALESCE(SUM(v.reception_errors), 0)::INTEGER AS reception_errors,
                COALESCE(SUM(v.attacks_total), 0)::INTEGER AS attacks_total,
                COALESCE(SUM(v.attack_kills), 0)::INTEGER AS attack_kills,
                COALESCE(SUM(v.attack_errors), 0)::INTEGER AS attack_errors,
                COALESCE(SUM(v.attack_blocked), 0)::INTEGER AS attack_blocked,
                COALESCE(SUM(v.blocks_kill), 0)::INTEGER AS blocks_kill,
                COALESCE(SUM(v.digs), 0)::INTEGER AS digs
            FROM v_player_season_stats v
            WHERE v.club_id = :season_club_id
            GROUP BY v.player_user_id
        )
        SELECT
            u.id AS user_id,
            u.first_name,
            u.last_name,
            u.email,
            u.avatar_path,
            u.is_active,
            pp.jersey_number,
            pp.position,
            pp.height_cm,
            pp.reach_attack_cm,
            pp.reach_block_cm,
            pp.dominant_hand,
            pp.birth_date,
            pp.status,
            COALESCE(sa.matches_played, 0) AS matches_played,
            COALESCE(sa.sets_played, 0) AS sets_played,
            COALESCE(sa.points_total, 0) AS points_total,
            COALESCE(sa.serves_total, 0) AS serves_total,
            COALESCE(sa.serve_aces, 0) AS serve_aces,
            COALESCE(sa.serve_errors, 0) AS serve_errors,
            COALESCE(sa.receptions_total, 0) AS receptions_total,
            COALESCE(sa.reception_positive, 0) AS reception_positive,
            COALESCE(sa.reception_perfect, 0) AS reception_perfect,
            COALESCE(sa.reception_errors, 0) AS reception_errors,
            COALESCE(sa.attacks_total, 0) AS attacks_total,
            COALESCE(sa.attack_kills, 0) AS attack_kills,
            COALESCE(sa.attack_errors, 0) AS attack_errors,
            COALESCE(sa.attack_blocked, 0) AS attack_blocked,
            COALESCE(sa.blocks_kill, 0) AS blocks_kill,
            COALESCE(sa.digs, 0) AS digs
        FROM users u
        INNER JOIN roles r ON r.id = u.role_id
        INNER JOIN player_profiles pp ON pp.user_id = u.id
        LEFT JOIN season_agg sa ON sa.player_user_id = u.id
        SQL;

    public function __construct(private readonly \PDO $pdo)
    {
    }

    public function countClubPlayers(int $clubId): int
    {
        $statement = $this->pdo->prepare(
            "SELECT COUNT(*)::INTEGER
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             INNER JOIN player_profiles pp ON pp.user_id = u.id
             WHERE u.club_id = :club_id
               AND r.code = 'player'"
        );
        $statement->bindValue(':club_id', $clubId, \PDO::PARAM_INT);
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    /**
     * @return list<PlayerDirectoryItem>
     */
    public function findClubSquadFiltered(
        int $clubId,
        ?string $search = null,
        ?string $position = null,
        ?string $status = null,
    ): array {
        $conditions = [
            'u.club_id = :club_id',
            "r.code = 'player'",
        ];
        $bindings = [
            ':season_club_id' => ['value' => $clubId, 'type' => \PDO::PARAM_INT],
            ':club_id' => ['value' => $clubId, 'type' => \PDO::PARAM_INT],
        ];

        $trimmedSearch = $search !== null ? trim($search) : '';
        if ($trimmedSearch !== '') {
            $escapedSearch = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $trimmedSearch);
            $pattern = '%' . $escapedSearch . '%';
            $conditions[] = "(u.first_name ILIKE :q1 ESCAPE '!' OR u.last_name ILIKE :q2 ESCAPE '!' OR (u.first_name || ' ' || u.last_name) ILIKE :q3 ESCAPE '!' OR COALESCE(CAST(pp.jersey_number AS TEXT), '') ILIKE :q4 ESCAPE '!' OR COALESCE('#' || CAST(pp.jersey_number AS TEXT), '') ILIKE :q5 ESCAPE '!' OR pp.position ILIKE :q6 ESCAPE '!')";
            $bindings[':q1'] = ['value' => $pattern, 'type' => \PDO::PARAM_STR];
            $bindings[':q2'] = ['value' => $pattern, 'type' => \PDO::PARAM_STR];
            $bindings[':q3'] = ['value' => $pattern, 'type' => \PDO::PARAM_STR];
            $bindings[':q4'] = ['value' => $pattern, 'type' => \PDO::PARAM_STR];
            $bindings[':q5'] = ['value' => $pattern, 'type' => \PDO::PARAM_STR];
            $bindings[':q6'] = ['value' => $pattern, 'type' => \PDO::PARAM_STR];
        }

        $trimmedPosition = $position !== null ? strtolower(trim($position)) : '';
        if ($trimmedPosition !== '') {
            $conditions[] = 'pp.position = :position';
            $bindings[':position'] = ['value' => $trimmedPosition, 'type' => \PDO::PARAM_STR];
        }

        $trimmedStatus = $status !== null ? strtolower(trim($status)) : '';
        if ($trimmedStatus !== '') {
            $conditions[] = 'pp.status = :status';
            $bindings[':status'] = ['value' => $trimmedStatus, 'type' => \PDO::PARAM_STR];
        }

        $sql = self::SQUAD_BASE_CTE
            . ' WHERE ' . implode(' AND ', $conditions)
            . " ORDER BY u.is_active DESC, CASE pp.status WHEN 'active' THEN 1 WHEN 'injured' THEN 2 WHEN 'suspended' THEN 3 ELSE 4 END ASC, pp.jersey_number ASC NULLS LAST, u.last_name ASC, u.first_name ASC";

        $statement = $this->pdo->prepare($sql);
        foreach ($bindings as $param => $binding) {
            $statement->bindValue($param, $binding['value'], $binding['type']);
        }
        $statement->execute();

        $rows = $statement->fetchAll();
        if (!is_array($rows) || $rows === []) {
            return [];
        }

        return array_map(
            static fn (array $row): PlayerDirectoryItem => PlayerDirectoryItem::fromRow($row),
            $rows,
        );
    }

    public function findClubPlayerById(int $clubId, int $playerUserId): ?PlayerDirectoryItem
    {
        $sql = self::SQUAD_BASE_CTE
            . " WHERE u.club_id = :club_id
                  AND u.id = :player_user_id
                  AND r.code = 'player'
                LIMIT 1";

        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':season_club_id', $clubId, \PDO::PARAM_INT);
        $statement->bindValue(':club_id', $clubId, \PDO::PARAM_INT);
        $statement->bindValue(':player_user_id', $playerUserId, \PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            return null;
        }

        return PlayerDirectoryItem::fromRow($row);
    }

    /**
     * @return list<PlayerMatchHistoryEntry>
     */
    public function findMatchHistoryForClubPlayer(int $clubId, int $playerUserId): array
    {
        $statement = $this->pdo->prepare(
            <<<'SQL'
            SELECT
                m.id AS match_id,
                m.opponent_name,
                m.competition,
                m.season,
                m.match_date,
                m.is_home,
                m.club_sets_won,
                m.opponent_sets_won,
                pms.sets_played,
                pms.points_total,
                pms.attacks_total,
                pms.attack_kills,
                pms.attack_errors,
                pms.attack_blocked,
                pms.receptions_total,
                pms.reception_positive,
                pms.reception_perfect,
                pms.reception_errors,
                pms.serve_aces,
                pms.blocks_kill,
                pms.digs
            FROM player_match_stats pms
            INNER JOIN matches m ON m.id = pms.match_id
            INNER JOIN users u ON u.id = pms.player_user_id
            WHERE m.club_id = :match_club_id
              AND u.club_id = :user_club_id
              AND pms.player_user_id = :player_user_id
            ORDER BY m.match_date DESC, m.id DESC
            SQL
        );
        $statement->bindValue(':match_club_id', $clubId, \PDO::PARAM_INT);
        $statement->bindValue(':user_club_id', $clubId, \PDO::PARAM_INT);
        $statement->bindValue(':player_user_id', $playerUserId, \PDO::PARAM_INT);
        $statement->execute();

        $rows = $statement->fetchAll();
        if (!is_array($rows) || $rows === []) {
            return [];
        }

        return array_map(
            static fn (array $row): PlayerMatchHistoryEntry => PlayerMatchHistoryEntry::fromRow($row),
            $rows,
        );
    }
}
