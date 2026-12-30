<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\User;

final class PdoUserRepository implements UserRepositoryInterface
{
    private const BASE_SELECT = <<<'SQL'
        SELECT
            u.id,
            u.role_id,
            r.code AS role_code,
            r.name AS role_name,
            u.club_id,
            c.name AS club_name,
            c.slug AS club_slug,
            c.is_active AS club_is_active,
            u.email,
            u.password_hash,
            u.first_name,
            u.last_name,
            u.avatar_path,
            u.preferred_locale,
            u.is_active,
            u.last_login_at,
            u.created_by,
            u.created_at,
            u.updated_at
        FROM users u
        INNER JOIN roles r ON r.id = u.role_id
        LEFT JOIN clubs c ON c.id = u.club_id
        SQL;

    public function __construct(private readonly \PDO $pdo)
    {
    }

    public function findById(int $id): ?User
    {
        $statement = $this->pdo->prepare(self::BASE_SELECT . ' WHERE u.id = :id LIMIT 1');
        $statement->bindValue(':id', $id, \PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            return null;
        }

        return User::fromRow($row);
    }

    public function findByEmail(string $email): ?User
    {
        $normalizedEmail = mb_strtolower(trim($email));
        if ($normalizedEmail === '') {
            return null;
        }

        $statement = $this->pdo->prepare(self::BASE_SELECT . ' WHERE u.email = :email LIMIT 1');
        $statement->bindValue(':email', $normalizedEmail, \PDO::PARAM_STR);
        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            return null;
        }

        return User::fromRow($row);
    }

    public function updateLastLoginAt(int $userId): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE users SET last_login_at = NOW() WHERE id = :id'
        );
        $statement->bindValue(':id', $userId, \PDO::PARAM_INT);
        $statement->execute();
    }

    public function updatePasswordHash(int $userId, string $passwordHash): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE users SET password_hash = :password_hash WHERE id = :id'
        );
        $statement->bindValue(':password_hash', $passwordHash, \PDO::PARAM_STR);
        $statement->bindValue(':id', $userId, \PDO::PARAM_INT);
        $statement->execute();
    }

    public function updatePreferredLocale(int $userId, string $locale): void
    {
        $normalized = strtolower(trim($locale));
        if (!in_array($normalized, ['en', 'pl'], true)) {
            throw new \InvalidArgumentException('Preferred locale must be "en" or "pl".');
        }

        $statement = $this->pdo->prepare(
            'UPDATE users SET preferred_locale = :preferred_locale WHERE id = :id'
        );
        $statement->bindValue(':preferred_locale', $normalized, \PDO::PARAM_STR);
        $statement->bindValue(':id', $userId, \PDO::PARAM_INT);
        $statement->execute();
    }

    public function updateProfile(
        int $userId,
        string $firstName,
        string $lastName,
        ?string $avatarPath = null,
        bool $updateAvatar = false,
    ): ?User {
        if ($updateAvatar) {
            $statement = $this->pdo->prepare(
                'UPDATE users SET first_name = :first_name, last_name = :last_name, avatar_path = :avatar_path WHERE id = :id RETURNING id'
            );
            $statement->bindValue(
                ':avatar_path',
                $avatarPath,
                $avatarPath === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR
            );
        } else {
            $statement = $this->pdo->prepare(
                'UPDATE users SET first_name = :first_name, last_name = :last_name WHERE id = :id RETURNING id'
            );
        }

        $statement->bindValue(':first_name', trim($firstName), \PDO::PARAM_STR);
        $statement->bindValue(':last_name', trim($lastName), \PDO::PARAM_STR);
        $statement->bindValue(':id', $userId, \PDO::PARAM_INT);
        $statement->execute();

        $updatedId = $statement->fetchColumn();
        if ($updatedId === false) {
            return null;
        }

        return $this->findById((int) $updatedId);
    }

    public function updatePassword(int $userId, string $passwordHash): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE users SET password_hash = :password_hash WHERE id = :id RETURNING id'
        );
        $statement->bindValue(':password_hash', $passwordHash, \PDO::PARAM_STR);
        $statement->bindValue(':id', $userId, \PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchColumn() !== false;
    }

    public function findRoleIdByCode(string $roleCode): ?int
    {
        $statement = $this->pdo->prepare('SELECT id FROM roles WHERE code = :code LIMIT 1');
        $statement->bindValue(':code', strtolower(trim($roleCode)), \PDO::PARAM_STR);
        $statement->execute();

        $id = $statement->fetchColumn();
        if ($id === false) {
            return null;
        }

        return (int) $id;
    }

    public function create(
        int $roleId,
        ?int $clubId,
        string $email,
        string $passwordHash,
        string $firstName,
        string $lastName,
        string $preferredLocale,
        ?int $createdBy,
        ?string $avatarPath = null,
    ): User {
        $statement = $this->pdo->prepare(
            <<<'SQL'
            INSERT INTO users (
                role_id, club_id, email, password_hash, first_name, last_name, avatar_path, preferred_locale, is_active, created_by
            )
            VALUES (
                :role_id, :club_id, :email, :password_hash, :first_name, :last_name, :avatar_path, :preferred_locale, TRUE, :created_by
            )
            RETURNING id
            SQL
        );
        $statement->bindValue(':role_id', $roleId, \PDO::PARAM_INT);
        $statement->bindValue(':club_id', $clubId, $clubId === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT);
        $statement->bindValue(':email', mb_strtolower(trim($email)), \PDO::PARAM_STR);
        $statement->bindValue(':password_hash', $passwordHash, \PDO::PARAM_STR);
        $statement->bindValue(':first_name', trim($firstName), \PDO::PARAM_STR);
        $statement->bindValue(':last_name', trim($lastName), \PDO::PARAM_STR);
        $statement->bindValue(':avatar_path', $avatarPath, $avatarPath === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $statement->bindValue(':preferred_locale', trim($preferredLocale), \PDO::PARAM_STR);
        $statement->bindValue(':created_by', $createdBy, $createdBy === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT);
        $statement->execute();

        $userId = (int) $statement->fetchColumn();
        $created = $this->findById($userId);
        if ($created === null) {
            throw new \RuntimeException('Failed to hydrate newly created user.');
        }

        return $created;
    }

    public function updateClubMember(
        int $userId,
        int $clubId,
        int $roleId,
        string $email,
        string $firstName,
        string $lastName,
        string $preferredLocale,
        ?string $avatarPath = null,
        bool $updateAvatar = false,
    ): ?User {
        if ($updateAvatar) {
            $statement = $this->pdo->prepare(
                <<<'SQL'
                UPDATE users
                SET
                    role_id = :role_id,
                    email = :email,
                    first_name = :first_name,
                    last_name = :last_name,
                    preferred_locale = :preferred_locale,
                    avatar_path = :avatar_path
                WHERE id = :id AND club_id = :club_id
                RETURNING id
                SQL
            );
            $statement->bindValue(':avatar_path', $avatarPath, $avatarPath === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        } else {
            $statement = $this->pdo->prepare(
                <<<'SQL'
                UPDATE users
                SET
                    role_id = :role_id,
                    email = :email,
                    first_name = :first_name,
                    last_name = :last_name,
                    preferred_locale = :preferred_locale
                WHERE id = :id AND club_id = :club_id
                RETURNING id
                SQL
            );
        }

        $statement->bindValue(':role_id', $roleId, \PDO::PARAM_INT);
        $statement->bindValue(':email', mb_strtolower(trim($email)), \PDO::PARAM_STR);
        $statement->bindValue(':first_name', trim($firstName), \PDO::PARAM_STR);
        $statement->bindValue(':last_name', trim($lastName), \PDO::PARAM_STR);
        $statement->bindValue(':preferred_locale', trim($preferredLocale), \PDO::PARAM_STR);
        $statement->bindValue(':id', $userId, \PDO::PARAM_INT);
        $statement->bindValue(':club_id', $clubId, \PDO::PARAM_INT);
        $statement->execute();

        $updatedId = $statement->fetchColumn();
        if ($updatedId === false) {
            return null;
        }

        return $this->findById((int) $updatedId);
    }

    /**
     * @return list<User>
     */
    public function findFiltered(
        ?string $search = null,
        ?string $roleCode = null,
        ?int $clubId = null,
        bool $onlyGlobal = false,
        ?bool $isActive = null,
    ): array {
        $conditions = [];
        $bindings = [];

        $trimmedSearch = $search !== null ? trim($search) : '';
        if ($trimmedSearch !== '') {
            $escapedSearch = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $trimmedSearch);
            $pattern = '%' . $escapedSearch . '%';
            $conditions[] = "(u.first_name ILIKE :q1 ESCAPE '!' OR u.last_name ILIKE :q2 ESCAPE '!' OR (u.first_name || ' ' || u.last_name) ILIKE :q3 ESCAPE '!' OR u.email ILIKE :q4 ESCAPE '!' OR COALESCE(c.name, '') ILIKE :q5 ESCAPE '!')";
            $bindings[':q1'] = ['value' => $pattern, 'type' => \PDO::PARAM_STR];
            $bindings[':q2'] = ['value' => $pattern, 'type' => \PDO::PARAM_STR];
            $bindings[':q3'] = ['value' => $pattern, 'type' => \PDO::PARAM_STR];
            $bindings[':q4'] = ['value' => $pattern, 'type' => \PDO::PARAM_STR];
            $bindings[':q5'] = ['value' => $pattern, 'type' => \PDO::PARAM_STR];
        }

        $trimmedRole = $roleCode !== null ? strtolower(trim($roleCode)) : '';
        if ($trimmedRole !== '') {
            $conditions[] = 'r.code = :role_code';
            $bindings[':role_code'] = ['value' => $trimmedRole, 'type' => \PDO::PARAM_STR];
        }

        if ($onlyGlobal) {
            $conditions[] = 'u.club_id IS NULL';
        } elseif ($clubId !== null) {
            $conditions[] = 'u.club_id = :club_id';
            $bindings[':club_id'] = ['value' => $clubId, 'type' => \PDO::PARAM_INT];
        }

        if ($isActive !== null) {
            $conditions[] = 'u.is_active = :is_active';
            $bindings[':is_active'] = ['value' => $isActive, 'type' => \PDO::PARAM_BOOL];
        }

        $sql = self::BASE_SELECT;
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= " ORDER BY u.is_active DESC, CASE r.code WHEN 'super_admin' THEN 1 WHEN 'admin' THEN 2 WHEN 'coach' THEN 3 WHEN 'analyst' THEN 4 WHEN 'player' THEN 5 ELSE 6 END, u.last_name ASC, u.first_name ASC";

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
            static fn (array $row): User => User::fromRow($row),
            $rows,
        );
    }

    /**
     * @return list<User>
     */
    public function findByClubId(int $clubId): array
    {
        return $this->findFiltered(clubId: $clubId);
    }

    public function setActive(int $userId, bool $isActive): ?User
    {
        $statement = $this->pdo->prepare(
            'UPDATE users SET is_active = :is_active WHERE id = :id RETURNING id'
        );
        $statement->bindValue(':id', $userId, \PDO::PARAM_INT);
        $statement->bindValue(':is_active', $isActive, \PDO::PARAM_BOOL);
        $statement->execute();

        $updatedId = $statement->fetchColumn();
        if ($updatedId === false) {
            return null;
        }

        return $this->findById((int) $updatedId);
    }

    /**
     * @return array<string, int>
     */
    public function countByRole(): array
    {
        $statement = $this->pdo->query(
            <<<'SQL'
            SELECT r.code, COUNT(u.id)::INTEGER AS total
            FROM roles r
            LEFT JOIN users u ON u.role_id = r.id
            GROUP BY r.code
            SQL
        );

        $rows = $statement !== false ? $statement->fetchAll() : false;
        if (!is_array($rows)) {
            return [];
        }

        $counts = [];
        foreach ($rows as $row) {
            if (isset($row['code'])) {
                $counts[(string) $row['code']] = (int) ($row['total'] ?? 0);
            }
        }

        return $counts;
    }
}
