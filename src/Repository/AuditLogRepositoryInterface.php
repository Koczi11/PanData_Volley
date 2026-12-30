<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\AuditLogEntry;

interface AuditLogRepositoryInterface
{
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
    ): void;

    /**
     * @return list<array<string, mixed>>
     */
    public function findRecent(int $limit = 50, ?int $clubId = null): array;

    /**
     * @return list<AuditLogEntry>
     */
    public function findFiltered(
        ?string $action = null,
        ?int $clubId = null,
        bool $onlyGlobal = false,
        ?string $search = null,
        int $limit = 50,
    ): array;

    /**
     * @return list<string>
     */
    public function findDistinctActions(): array;

    public function purgeOlderThan(int $retentionDays): int;
}
