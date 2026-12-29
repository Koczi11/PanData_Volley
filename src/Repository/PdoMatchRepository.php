<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\MatchEntity;
use App\Model\MatchSet;
use App\Model\MatchSummary;

final class PdoMatchRepository implements MatchRepositoryInterface
{
    private const MATCH_COLUMNS = <<<'SQL'
        m.id,
        m.club_id,
        m.opponent_name,
        m.competition,
        m.season,
        m.match_date,
        m.location,
        m.is_home,
        m.status,
        m.club_sets_won,
        m.opponent_sets_won,
        m.notes,
        m.created_by,
        m.created_at,
        m.updated_at
        SQL;

    public function __construct(private readonly \PDO $pdo)
    {
    }

    /**
     * @return list<MatchSummary>
     */
    public function findByClubFiltered(
        int $clubId,
        ?string $search = null,
        ?string $season = null,
        ?string $status = null,
    ): array {
        $conditions = ['m.club_id = :club_id'];
        $bindings = [
            ':club_id' => ['value' => $clubId, 'type' => \PDO::PARAM_INT],
        ];

        $trimmedSearch = $search !== null ? trim($search) : '';
        if ($trimmedSearch !== '') {
            $escapedSearch = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $trimmedSearch);
            $pattern = '%' . $escapedSearch . '%';
            $conditions[] = "(m.opponent_name ILIKE :q1 ESCAPE '!' OR m.competition ILIKE :q2 ESCAPE '!' OR COALESCE(m.location, '') ILIKE :q3 ESCAPE '!' OR m.season ILIKE :q4 ESCAPE '!')";
            $bindings[':q1'] = ['value' => $pattern, 'type' => \PDO::PARAM_STR];
            $bindings[':q2'] = ['value' => $pattern, 'type' => \PDO::PARAM_STR];
            $bindings[':q3'] = ['value' => $pattern, 'type' => \PDO::PARAM_STR];
            $bindings[':q4'] = ['value' => $pattern, 'type' => \PDO::PARAM_STR];
        }

        $trimmedSeason = $season !== null ? trim($season) : '';
        if ($trimmedSeason !== '') {
            $conditions[] = 'm.season = :season';
            $bindings[':season'] = ['value' => $trimmedSeason, 'type' => \PDO::PARAM_STR];
        }

        $trimmedStatus = $status !== null ? strtolower(trim($status)) : '';
        if ($trimmedStatus !== '') {
            $conditions[] = 'm.status = :status';
            $bindings[':status'] = ['value' => $trimmedStatus, 'type' => \PDO::PARAM_STR];
        }

        $sql = <<<'SQL'
            WITH videos_agg AS (
                SELECT match_id, COUNT(*)::INTEGER AS videos_count
                FROM match_videos
                GROUP BY match_id
            ),
            events_agg AS (
                SELECT match_id, COUNT(*)::INTEGER AS events_count
                FROM match_events
                GROUP BY match_id
            ),
            stats_agg AS (
                SELECT match_id, COUNT(*)::INTEGER AS player_stats_count
                FROM player_match_stats
                GROUP BY match_id
            )
            SELECT
            SQL
            . ' ' . self::MATCH_COLUMNS . ',
                COALESCE(va.videos_count, 0) AS videos_count,
                COALESCE(ea.events_count, 0) AS events_count,
                COALESCE(sa.player_stats_count, 0) AS player_stats_count,
                mas.status AS session_status
            FROM matches m
            LEFT JOIN videos_agg va ON va.match_id = m.id
            LEFT JOIN events_agg ea ON ea.match_id = m.id
            LEFT JOIN stats_agg sa ON sa.match_id = m.id
            LEFT JOIN match_analysis_sessions mas ON mas.match_id = m.id
            WHERE ' . implode(' AND ', $conditions) . '
            ORDER BY m.match_date DESC, m.id DESC';

        $statement = $this->pdo->prepare($sql);
        foreach ($bindings as $param => $binding) {
            $statement->bindValue($param, $binding['value'], $binding['type']);
        }
        $statement->execute();

        $rows = $statement->fetchAll();
        if (!is_array($rows) || $rows === []) {
            return [];
        }

        $matchIds = [];
        foreach ($rows as $row) {
            $matchIds[] = (int) $row['id'];
        }

        $setsByMatchId = $this->findSetsGroupedByMatchIds($matchIds);

        $summaries = [];
        foreach ($rows as $row) {
            $match = MatchEntity::fromRow($row);
            $videosCount = (int) ($row['videos_count'] ?? 0);
            $eventsCount = (int) ($row['events_count'] ?? 0);
            $playerStatsCount = (int) ($row['player_stats_count'] ?? 0);

            $summaries[] = new MatchSummary(
                match: $match,
                sets: $setsByMatchId[$match->id] ?? [],
                videosCount: $videosCount,
                eventsCount: $eventsCount,
                playerStatsCount: $playerStatsCount,
                analysisStatus: MatchSummary::deriveAnalysisStatus(
                    $match->status,
                    $eventsCount,
                    $playerStatsCount,
                    isset($row['session_status']) ? (string) $row['session_status'] : null,
                ),
            );
        }

        return $summaries;
    }

    /**
     * @return list<MatchEntity>
     */
    public function findByClubBetween(
        int $clubId,
        \DateTimeImmutable $rangeStart,
        \DateTimeImmutable $rangeEndExclusive,
    ): array {
        $statement = $this->pdo->prepare(
            'SELECT ' . self::MATCH_COLUMNS . '
             FROM matches m
             WHERE m.club_id = :club_id
               AND m.status <> \'cancelled\'
               AND m.match_date >= :range_start
               AND m.match_date < :range_end
             ORDER BY m.match_date ASC, m.id ASC'
        );
        $statement->bindValue(':club_id', $clubId, \PDO::PARAM_INT);
        $statement->bindValue(':range_start', $rangeStart->format(\DateTimeInterface::ATOM), \PDO::PARAM_STR);
        $statement->bindValue(':range_end', $rangeEndExclusive->format(\DateTimeInterface::ATOM), \PDO::PARAM_STR);
        $statement->execute();

        $rows = $statement->fetchAll();
        if (!is_array($rows) || $rows === []) {
            return [];
        }

        return array_map(
            static fn (array $row): MatchEntity => MatchEntity::fromRow($row),
            $rows,
        );
    }

    public function findByIdForClub(int $matchId, int $clubId): ?MatchEntity
    {
        $statement = $this->pdo->prepare(
            'SELECT ' . self::MATCH_COLUMNS . '
             FROM matches m
             WHERE m.id = :id AND m.club_id = :club_id
             LIMIT 1'
        );
        $statement->bindValue(':id', $matchId, \PDO::PARAM_INT);
        $statement->bindValue(':club_id', $clubId, \PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            return null;
        }

        return MatchEntity::fromRow($row);
    }

    public function findNextUpcomingForClub(int $clubId, \DateTimeImmutable $referenceTime): ?MatchEntity
    {
        $statement = $this->pdo->prepare(
            'SELECT ' . self::MATCH_COLUMNS . '
             FROM matches m
             WHERE m.club_id = :club_id
               AND (
                   m.status = \'live\'
                   OR (m.status = \'scheduled\' AND m.match_date >= :reference_time)
               )
             ORDER BY CASE WHEN m.status = \'live\' THEN 0 ELSE 1 END ASC, m.match_date ASC, m.id ASC
             LIMIT 1'
        );
        $statement->bindValue(':club_id', $clubId, \PDO::PARAM_INT);
        $statement->bindValue(':reference_time', $referenceTime->format(\DateTimeInterface::ATOM), \PDO::PARAM_STR);
        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            return null;
        }

        return MatchEntity::fromRow($row);
    }

    /**
     * @return list<string>
     */
    public function findDistinctSeasonsByClub(int $clubId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT DISTINCT season
             FROM matches
             WHERE club_id = :club_id
             ORDER BY season DESC'
        );
        $statement->bindValue(':club_id', $clubId, \PDO::PARAM_INT);
        $statement->execute();

        $rows = $statement->fetchAll(\PDO::FETCH_COLUMN);
        if (!is_array($rows)) {
            return [];
        }

        return array_values(array_map(static fn (mixed $value): string => (string) $value, $rows));
    }

    /**
     * @return list<MatchSet>
     */
    public function findSetsByMatchId(int $matchId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, match_id, set_number, club_points, opponent_points, duration_minutes
             FROM match_sets
             WHERE match_id = :match_id
             ORDER BY set_number ASC'
        );
        $statement->bindValue(':match_id', $matchId, \PDO::PARAM_INT);
        $statement->execute();

        $rows = $statement->fetchAll();
        if (!is_array($rows)) {
            return [];
        }

        return array_map(
            static fn (array $row): MatchSet => MatchSet::fromRow($row),
            $rows,
        );
    }

    public function create(
        int $clubId,
        string $opponentName,
        string $competition,
        string $season,
        \DateTimeImmutable $matchDate,
        ?string $location,
        bool $isHome,
        string $status,
        ?string $notes,
        ?int $createdBy,
    ): MatchEntity {
        $statement = $this->pdo->prepare(
            'INSERT INTO matches (
                club_id, opponent_name, competition, season, match_date,
                location, is_home, status, notes, created_by
             ) VALUES (
                :club_id, :opponent_name, :competition, :season, :match_date,
                :location, :is_home, :status, :notes, :created_by
             )
             RETURNING id, club_id, opponent_name, competition, season, match_date,
                       location, is_home, status, club_sets_won, opponent_sets_won,
                       notes, created_by, created_at, updated_at'
        );

        $statement->bindValue(':club_id', $clubId, \PDO::PARAM_INT);
        $statement->bindValue(':opponent_name', $opponentName, \PDO::PARAM_STR);
        $statement->bindValue(':competition', $competition, \PDO::PARAM_STR);
        $statement->bindValue(':season', $season, \PDO::PARAM_STR);
        $statement->bindValue(':match_date', $matchDate->format(\DateTimeInterface::ATOM), \PDO::PARAM_STR);

        if ($location === null) {
            $statement->bindValue(':location', null, \PDO::PARAM_NULL);
        } else {
            $statement->bindValue(':location', $location, \PDO::PARAM_STR);
        }

        $statement->bindValue(':is_home', $isHome, \PDO::PARAM_BOOL);
        $statement->bindValue(':status', $status, \PDO::PARAM_STR);

        if ($notes === null) {
            $statement->bindValue(':notes', null, \PDO::PARAM_NULL);
        } else {
            $statement->bindValue(':notes', $notes, \PDO::PARAM_STR);
        }

        if ($createdBy === null) {
            $statement->bindValue(':created_by', null, \PDO::PARAM_NULL);
        } else {
            $statement->bindValue(':created_by', $createdBy, \PDO::PARAM_INT);
        }

        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            throw new \RuntimeException('Failed to create match record.');
        }

        return MatchEntity::fromRow($row);
    }

    public function updateForClub(
        int $matchId,
        int $clubId,
        string $opponentName,
        string $competition,
        string $season,
        \DateTimeImmutable $matchDate,
        ?string $location,
        bool $isHome,
        string $status,
        ?string $notes,
    ): ?MatchEntity {
        $statement = $this->pdo->prepare(
            'UPDATE matches
                SET opponent_name = :opponent_name,
                    competition   = :competition,
                    season        = :season,
                    match_date    = :match_date,
                    location      = :location,
                    is_home       = :is_home,
                    status        = :status,
                    notes         = :notes
              WHERE id = :id AND club_id = :club_id
             RETURNING id, club_id, opponent_name, competition, season, match_date,
                       location, is_home, status, club_sets_won, opponent_sets_won,
                       notes, created_by, created_at, updated_at'
        );

        $statement->bindValue(':id', $matchId, \PDO::PARAM_INT);
        $statement->bindValue(':club_id', $clubId, \PDO::PARAM_INT);
        $statement->bindValue(':opponent_name', $opponentName, \PDO::PARAM_STR);
        $statement->bindValue(':competition', $competition, \PDO::PARAM_STR);
        $statement->bindValue(':season', $season, \PDO::PARAM_STR);
        $statement->bindValue(':match_date', $matchDate->format(\DateTimeInterface::ATOM), \PDO::PARAM_STR);

        if ($location === null) {
            $statement->bindValue(':location', null, \PDO::PARAM_NULL);
        } else {
            $statement->bindValue(':location', $location, \PDO::PARAM_STR);
        }

        $statement->bindValue(':is_home', $isHome, \PDO::PARAM_BOOL);
        $statement->bindValue(':status', $status, \PDO::PARAM_STR);

        if ($notes === null) {
            $statement->bindValue(':notes', null, \PDO::PARAM_NULL);
        } else {
            $statement->bindValue(':notes', $notes, \PDO::PARAM_STR);
        }

        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            return null;
        }

        return MatchEntity::fromRow($row);
    }

    /**
     * @param list<array{set_number: int, club_points: int, opponent_points: int, duration_minutes: ?int}> $sets
     * @return list<MatchSet>
     */
    public function replaceSetsForMatch(int $matchId, array $sets): array
    {
        if ($sets === []) {
            $deleteAll = $this->pdo->prepare(
                'DELETE FROM match_sets WHERE match_id = :match_id'
            );
            $deleteAll->bindValue(':match_id', $matchId, \PDO::PARAM_INT);
            $deleteAll->execute();

            return [];
        }

        $placeholders = [];
        $keepNumbers = [];
        foreach (array_values($sets) as $index => $setData) {
            $param = ':s' . $index;
            $placeholders[] = $param;
            $keepNumbers[$param] = (int) $setData['set_number'];
        }

        $deleteRemoved = $this->pdo->prepare(
            'DELETE FROM match_sets
              WHERE match_id = :match_id
                AND set_number NOT IN (' . implode(', ', $placeholders) . ')'
        );
        $deleteRemoved->bindValue(':match_id', $matchId, \PDO::PARAM_INT);
        foreach ($keepNumbers as $param => $setNumber) {
            $deleteRemoved->bindValue($param, $setNumber, \PDO::PARAM_INT);
        }
        $deleteRemoved->execute();

        $upsert = $this->pdo->prepare(
            'INSERT INTO match_sets (match_id, set_number, club_points, opponent_points, duration_minutes)
             VALUES (:match_id, :set_number, :club_points, :opponent_points, :duration_minutes)
             ON CONFLICT (match_id, set_number)
             DO UPDATE SET
                 club_points = EXCLUDED.club_points,
                 opponent_points = EXCLUDED.opponent_points,
                 duration_minutes = EXCLUDED.duration_minutes'
        );

        foreach ($sets as $setData) {
            $upsert->bindValue(':match_id', $matchId, \PDO::PARAM_INT);
            $upsert->bindValue(':set_number', (int) $setData['set_number'], \PDO::PARAM_INT);
            $upsert->bindValue(':club_points', (int) $setData['club_points'], \PDO::PARAM_INT);
            $upsert->bindValue(':opponent_points', (int) $setData['opponent_points'], \PDO::PARAM_INT);
            if ($setData['duration_minutes'] === null) {
                $upsert->bindValue(':duration_minutes', null, \PDO::PARAM_NULL);
            } else {
                $upsert->bindValue(':duration_minutes', (int) $setData['duration_minutes'], \PDO::PARAM_INT);
            }
            $upsert->execute();
        }

        return $this->findSetsByMatchId($matchId);
    }

    public function deleteForClub(int $matchId, int $clubId): bool
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM matches
             WHERE id = :id AND club_id = :club_id'
        );
        $statement->bindValue(':id', $matchId, \PDO::PARAM_INT);
        $statement->bindValue(':club_id', $clubId, \PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() > 0;
    }

    /**
     * @param list<int> $matchIds
     * @return array<int, list<MatchSet>>
     */
    private function findSetsGroupedByMatchIds(array $matchIds): array
    {
        if ($matchIds === []) {
            return [];
        }

        $placeholders = [];
        $bindings = [];
        foreach (array_values($matchIds) as $index => $matchId) {
            $param = ':m' . $index;
            $placeholders[] = $param;
            $bindings[$param] = $matchId;
        }

        $statement = $this->pdo->prepare(
            'SELECT id, match_id, set_number, club_points, opponent_points, duration_minutes
             FROM match_sets
             WHERE match_id IN (' . implode(', ', $placeholders) . ')
             ORDER BY match_id ASC, set_number ASC'
        );
        foreach ($bindings as $param => $matchId) {
            $statement->bindValue($param, $matchId, \PDO::PARAM_INT);
        }
        $statement->execute();

        $rows = $statement->fetchAll();
        if (!is_array($rows)) {
            return [];
        }

        $grouped = [];
        foreach ($rows as $row) {
            $set = MatchSet::fromRow($row);
            $grouped[$set->matchId][] = $set;
        }

        return $grouped;
    }
}
