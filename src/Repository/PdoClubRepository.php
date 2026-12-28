<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Club;
use App\Model\ClubOverview;
use App\Model\PlatformSummary;

final class PdoClubRepository implements ClubRepositoryInterface
{
    private const CLUB_COLUMNS = <<<'SQL'
        id, name, short_name, slug, city, league, home_venue, contact_email, current_season, logo_path, is_active, created_by, created_at, updated_at
        SQL;

    private const OVERVIEW_COLUMNS = <<<'SQL'
        club_id,
        club_name,
        short_name,
        slug,
        city,
        league,
        is_active,
        users_total,
        admins_count,
        coaches_count,
        analysts_count,
        players_count,
        matches_count,
        videos_count,
        last_activity_at
        SQL;

    public function __construct(private readonly \PDO $pdo)
    {
    }

    public function getPlatformSummary(): PlatformSummary
    {
        $overviewStmt = $this->pdo->query(
            <<<'SQL'
            SELECT
                COUNT(*)::INTEGER AS clubs_total,
                COUNT(*) FILTER (WHERE is_active)::INTEGER AS active_clubs_count,
                COUNT(*) FILTER (WHERE NOT is_active)::INTEGER AS inactive_clubs_count,
                COALESCE(SUM(users_total), 0)::INTEGER AS club_users_total,
                COALESCE(SUM(admins_count), 0)::INTEGER AS admins_count,
                COALESCE(SUM(coaches_count), 0)::INTEGER AS coaches_count,
                COALESCE(SUM(analysts_count), 0)::INTEGER AS analysts_count,
                COALESCE(SUM(players_count), 0)::INTEGER AS players_count,
                COALESCE(SUM(matches_count), 0)::INTEGER AS matches_count,
                COALESCE(SUM(videos_count), 0)::INTEGER AS videos_count
            FROM v_club_overview
            SQL
        );

        $overviewRow = $overviewStmt !== false ? $overviewStmt->fetch() : false;
        $row = is_array($overviewRow) ? $overviewRow : [];

        $superAdminsStmt = $this->pdo->query(
            <<<'SQL'
            SELECT COUNT(*)::INTEGER
            FROM users u
            INNER JOIN roles r ON r.id = u.role_id
            WHERE r.code = 'super_admin'
            SQL
        );
        $superAdminsCount = $superAdminsStmt !== false ? (int) $superAdminsStmt->fetchColumn() : 0;
        $clubUsersTotal = (int) ($row['club_users_total'] ?? 0);

        return new PlatformSummary(
            clubsTotal: (int) ($row['clubs_total'] ?? 0),
            activeClubsCount: (int) ($row['active_clubs_count'] ?? 0),
            inactiveClubsCount: (int) ($row['inactive_clubs_count'] ?? 0),
            usersTotal: $clubUsersTotal + $superAdminsCount,
            superAdminsCount: $superAdminsCount,
            adminsCount: (int) ($row['admins_count'] ?? 0),
            coachesCount: (int) ($row['coaches_count'] ?? 0),
            analystsCount: (int) ($row['analysts_count'] ?? 0),
            playersCount: (int) ($row['players_count'] ?? 0),
            matchesCount: (int) ($row['matches_count'] ?? 0),
            videosCount: (int) ($row['videos_count'] ?? 0),
        );
    }

    /**
     * @return list<ClubOverview>
     */
    public function findOverviewList(?string $search = null, ?bool $isActive = null): array
    {
        $conditions = [];
        $bindings = [];

        $trimmedSearch = $search !== null ? trim($search) : '';
        if ($trimmedSearch !== '') {
            $escapedSearch = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $trimmedSearch);
            $pattern = '%' . $escapedSearch . '%';
            $conditions[] = "(club_name ILIKE :q1 ESCAPE '!' OR short_name ILIKE :q2 ESCAPE '!' OR slug ILIKE :q3 ESCAPE '!' OR city ILIKE :q4 ESCAPE '!' OR COALESCE(league, '') ILIKE :q5 ESCAPE '!')";
            $bindings[':q1'] = ['value' => $pattern, 'type' => \PDO::PARAM_STR];
            $bindings[':q2'] = ['value' => $pattern, 'type' => \PDO::PARAM_STR];
            $bindings[':q3'] = ['value' => $pattern, 'type' => \PDO::PARAM_STR];
            $bindings[':q4'] = ['value' => $pattern, 'type' => \PDO::PARAM_STR];
            $bindings[':q5'] = ['value' => $pattern, 'type' => \PDO::PARAM_STR];
        }

        if ($isActive !== null) {
            $conditions[] = 'is_active = :is_active';
            $bindings[':is_active'] = ['value' => $isActive, 'type' => \PDO::PARAM_BOOL];
        }

        $sql = 'SELECT ' . self::OVERVIEW_COLUMNS . ' FROM v_club_overview';
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY is_active DESC, club_name ASC';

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
            static fn (array $row): ClubOverview => ClubOverview::fromRow($row),
            $rows,
        );
    }

    public function findOverviewById(int $clubId): ?ClubOverview
    {
        $statement = $this->pdo->prepare(
            'SELECT ' . self::OVERVIEW_COLUMNS . ' FROM v_club_overview WHERE club_id = :club_id LIMIT 1'
        );
        $statement->bindValue(':club_id', $clubId, \PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            return null;
        }

        return ClubOverview::fromRow($row);
    }

    public function findById(int $clubId): ?Club
    {
        $statement = $this->pdo->prepare(
            'SELECT ' . self::CLUB_COLUMNS . ' FROM clubs WHERE id = :id LIMIT 1'
        );
        $statement->bindValue(':id', $clubId, \PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            return null;
        }

        return Club::fromRow($row);
    }

    public function findBySlug(string $slug): ?Club
    {
        $normalizedSlug = strtolower(trim($slug));
        if ($normalizedSlug === '') {
            return null;
        }

        $statement = $this->pdo->prepare(
            'SELECT ' . self::CLUB_COLUMNS . ' FROM clubs WHERE slug = :slug LIMIT 1'
        );
        $statement->bindValue(':slug', $normalizedSlug, \PDO::PARAM_STR);
        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            return null;
        }

        return Club::fromRow($row);
    }

    /**
     * @return list<Club>
     */
    public function findAllSimple(): array
    {
        $statement = $this->pdo->query(
            'SELECT ' . self::CLUB_COLUMNS . ' FROM clubs ORDER BY is_active DESC, name ASC'
        );

        $rows = $statement !== false ? $statement->fetchAll() : false;
        if (!is_array($rows)) {
            return [];
        }

        return array_map(
            static fn (array $row): Club => Club::fromRow($row),
            $rows,
        );
    }

    public function create(
        string $name,
        string $shortName,
        string $slug,
        string $city,
        ?string $league,
        ?int $createdBy,
        ?string $homeVenue = null,
        ?string $contactEmail = null,
        ?string $currentSeason = null,
    ): Club {
        $statement = $this->pdo->prepare(
            'INSERT INTO clubs (name, short_name, slug, city, league, home_venue, contact_email, current_season, is_active, created_by)
             VALUES (:name, :short_name, :slug, :city, :league, :home_venue, :contact_email, :current_season, TRUE, :created_by)
             RETURNING ' . self::CLUB_COLUMNS
        );
        $statement->bindValue(':name', $name, \PDO::PARAM_STR);
        $statement->bindValue(':short_name', $shortName, \PDO::PARAM_STR);
        $statement->bindValue(':slug', $slug, \PDO::PARAM_STR);
        $statement->bindValue(':city', $city, \PDO::PARAM_STR);
        $statement->bindValue(':league', $league, $league === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $statement->bindValue(':home_venue', $homeVenue, $homeVenue === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $statement->bindValue(':contact_email', $contactEmail, $contactEmail === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $statement->bindValue(':current_season', $currentSeason, $currentSeason === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $statement->bindValue(':created_by', $createdBy, $createdBy === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            throw new \RuntimeException('Failed to create club.');
        }

        return Club::fromRow($row);
    }

    public function update(
        int $clubId,
        string $name,
        string $shortName,
        string $slug,
        string $city,
        ?string $league,
    ): ?Club {
        $statement = $this->pdo->prepare(
            'UPDATE clubs
             SET name = :name,
                 short_name = :short_name,
                 slug = :slug,
                 city = :city,
                 league = :league
             WHERE id = :id
             RETURNING ' . self::CLUB_COLUMNS
        );
        $statement->bindValue(':id', $clubId, \PDO::PARAM_INT);
        $statement->bindValue(':name', $name, \PDO::PARAM_STR);
        $statement->bindValue(':short_name', $shortName, \PDO::PARAM_STR);
        $statement->bindValue(':slug', $slug, \PDO::PARAM_STR);
        $statement->bindValue(':city', $city, \PDO::PARAM_STR);
        $statement->bindValue(':league', $league, $league === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            return null;
        }

        return Club::fromRow($row);
    }

    public function updateProfile(
        int $clubId,
        string $name,
        string $shortName,
        string $city,
        ?string $league,
        ?string $homeVenue,
        ?string $contactEmail,
        ?string $currentSeason,
    ): ?Club {
        $statement = $this->pdo->prepare(
            'UPDATE clubs
             SET name = :name,
                 short_name = :short_name,
                 city = :city,
                 league = :league,
                 home_venue = :home_venue,
                 contact_email = :contact_email,
                 current_season = :current_season
             WHERE id = :id
             RETURNING ' . self::CLUB_COLUMNS
        );
        $statement->bindValue(':id', $clubId, \PDO::PARAM_INT);
        $statement->bindValue(':name', $name, \PDO::PARAM_STR);
        $statement->bindValue(':short_name', $shortName, \PDO::PARAM_STR);
        $statement->bindValue(':city', $city, \PDO::PARAM_STR);
        $statement->bindValue(':league', $league, $league === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $statement->bindValue(':home_venue', $homeVenue, $homeVenue === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $statement->bindValue(':contact_email', $contactEmail, $contactEmail === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $statement->bindValue(':current_season', $currentSeason, $currentSeason === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            return null;
        }

        return Club::fromRow($row);
    }

    public function updateLogoPath(int $clubId, ?string $logoPath): ?Club
    {
        $statement = $this->pdo->prepare(
            'UPDATE clubs
             SET logo_path = :logo_path
             WHERE id = :id
             RETURNING ' . self::CLUB_COLUMNS
        );
        $statement->bindValue(':id', $clubId, \PDO::PARAM_INT);
        $statement->bindValue(':logo_path', $logoPath, $logoPath === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            return null;
        }

        return Club::fromRow($row);
    }

    public function setActive(int $clubId, bool $isActive): ?Club
    {
        $statement = $this->pdo->prepare(
            'UPDATE clubs SET is_active = :is_active WHERE id = :id RETURNING ' . self::CLUB_COLUMNS
        );
        $statement->bindValue(':id', $clubId, \PDO::PARAM_INT);
        $statement->bindValue(':is_active', $isActive, \PDO::PARAM_BOOL);
        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            return null;
        }

        return Club::fromRow($row);
    }
}
