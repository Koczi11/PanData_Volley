<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\AuditLogEntry;

final class PdoAuditLogRepository implements AuditLogRepositoryInterface
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /**
     * @param array<string, mixed> $metadata
     */
    public function log(
        ?int $userId,
        ?int $clubId,
        string $action,
        string $entityType,
        ?int $entityId = null,
        ?string $ipAddress = null,
        array $metadata = [],
    ): void {
        $encodedMetadata = json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($encodedMetadata === false) {
            $encodedMetadata = '{}';
        }

        $statement = $this->pdo->prepare(
            <<<'SQL'
            INSERT INTO audit_logs (user_id, club_id, action, entity_type, entity_id, ip_address, metadata)
            VALUES (:user_id, :club_id, :action, :entity_type, :entity_id, :ip_address, CAST(:metadata AS jsonb))
            SQL
        );

        $statement->bindValue(':user_id', $userId, $userId === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT);
        $statement->bindValue(':club_id', $clubId, $clubId === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT);
        $statement->bindValue(':action', $action, \PDO::PARAM_STR);
        $statement->bindValue(':entity_type', $entityType, \PDO::PARAM_STR);
        $statement->bindValue(':entity_id', $entityId, $entityId === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT);
        $statement->bindValue(':ip_address', $ipAddress, $ipAddress === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $statement->bindValue(':metadata', $encodedMetadata, \PDO::PARAM_STR);
        $statement->execute();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findRecent(int $limit = 50, ?int $clubId = null): array
    {
        $boundedLimit = max(1, min($limit, 500));

        if ($clubId === null) {
            $statement = $this->pdo->prepare(
                <<<'SQL'
                SELECT id, user_id, club_id, action, entity_type, entity_id, ip_address, metadata, created_at
                FROM audit_logs
                ORDER BY created_at DESC, id DESC
                LIMIT :limit
                SQL
            );
            $statement->bindValue(':limit', $boundedLimit, \PDO::PARAM_INT);
            $statement->execute();

            /** @var list<array<string, mixed>> $rows */
            $rows = $statement->fetchAll();
            return $rows;
        }

        $statement = $this->pdo->prepare(
            <<<'SQL'
            SELECT id, user_id, club_id, action, entity_type, entity_id, ip_address, metadata, created_at
            FROM audit_logs
            WHERE club_id = :club_id
            ORDER BY created_at DESC, id DESC
            LIMIT :limit
            SQL
        );
        $statement->bindValue(':club_id', $clubId, \PDO::PARAM_INT);
        $statement->bindValue(':limit', $boundedLimit, \PDO::PARAM_INT);
        $statement->execute();

        /** @var list<array<string, mixed>> $rows */
        $rows = $statement->fetchAll();
        return $rows;
    }

    /**
     * @return list<AuditLogEntry>
     */
    public function findFiltered(
        ?string $action = null,
        ?int $clubId = null,
        bool $onlyGlobal = false,
        ?string $search = null,
        int $limit = 50,
    ): array {
        $boundedLimit = max(1, min($limit, 500));
        $conditions = [];
        $bindings = [];

        $trimmedAction = $action !== null ? trim($action) : '';
        if ($trimmedAction !== '') {
            $conditions[] = 'al.action = :action';
            $bindings[':action'] = ['value' => $trimmedAction, 'type' => \PDO::PARAM_STR];
        }

        if ($onlyGlobal) {
            $conditions[] = 'al.club_id IS NULL';
        } elseif ($clubId !== null) {
            $conditions[] = 'al.club_id = :club_id';
            $bindings[':club_id'] = ['value' => $clubId, 'type' => \PDO::PARAM_INT];
        }

        $trimmedSearch = $search !== null ? trim($search) : '';
        if ($trimmedSearch !== '') {
            $escapedSearch = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $trimmedSearch);
            $pattern = '%' . $escapedSearch . '%';
            $conditions[] = "(al.action ILIKE :q1 ESCAPE '!' OR al.entity_type ILIKE :q2 ESCAPE '!' OR COALESCE(al.ip_address, '') ILIKE :q3 ESCAPE '!' OR COALESCE(u.email, '') ILIKE :q4 ESCAPE '!' OR COALESCE(u.first_name, '') ILIKE :q5 ESCAPE '!' OR COALESCE(u.last_name, '') ILIKE :q6 ESCAPE '!' OR COALESCE(c.name, '') ILIKE :q7 ESCAPE '!')";
            $bindings[':q1'] = ['value' => $pattern, 'type' => \PDO::PARAM_STR];
            $bindings[':q2'] = ['value' => $pattern, 'type' => \PDO::PARAM_STR];
            $bindings[':q3'] = ['value' => $pattern, 'type' => \PDO::PARAM_STR];
            $bindings[':q4'] = ['value' => $pattern, 'type' => \PDO::PARAM_STR];
            $bindings[':q5'] = ['value' => $pattern, 'type' => \PDO::PARAM_STR];
            $bindings[':q6'] = ['value' => $pattern, 'type' => \PDO::PARAM_STR];
            $bindings[':q7'] = ['value' => $pattern, 'type' => \PDO::PARAM_STR];
        }

        $sql = <<<'SQL'
            SELECT
                al.id,
                al.user_id,
                TRIM(COALESCE(u.first_name, '') || ' ' || COALESCE(u.last_name, '')) AS actor_name,
                u.email AS actor_email,
                al.club_id,
                c.name AS club_name,
                c.slug AS club_slug,
                al.action,
                al.entity_type,
                al.entity_id,
                al.ip_address,
                al.metadata,
                al.created_at
            FROM audit_logs al
            LEFT JOIN users u ON u.id = al.user_id
            LEFT JOIN clubs c ON c.id = al.club_id
            SQL;

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY al.created_at DESC, al.id DESC LIMIT :limit';

        $statement = $this->pdo->prepare($sql);
        foreach ($bindings as $param => $binding) {
            $statement->bindValue($param, $binding['value'], $binding['type']);
        }
        $statement->bindValue(':limit', $boundedLimit, \PDO::PARAM_INT);
        $statement->execute();

        $rows = $statement->fetchAll();
        if (!is_array($rows)) {
            return [];
        }

        return array_map(
            static fn (array $row): AuditLogEntry => AuditLogEntry::fromRow($row),
            $rows,
        );
    }

    /**
     * @return list<string>
     */
    public function findDistinctActions(): array
    {
        $statement = $this->pdo->query('SELECT DISTINCT action FROM audit_logs ORDER BY action ASC');
        $rows = $statement !== false ? $statement->fetchAll(\PDO::FETCH_COLUMN) : false;
        if (!is_array($rows)) {
            return [];
        }

        return array_values(array_map(static fn (mixed $value): string => (string) $value, $rows));
    }

    public function purgeOlderThan(int $retentionDays): int
    {
        $days = max(1, $retentionDays);
        $statement = $this->pdo->prepare(
            "DELETE FROM audit_logs WHERE created_at < NOW() - (:retention_days * INTERVAL '1 day')"
        );
        $statement->bindValue(':retention_days', $days, \PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount();
    }
}
