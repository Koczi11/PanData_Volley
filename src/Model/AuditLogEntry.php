<?php

declare(strict_types=1);

namespace App\Model;

final readonly class AuditLogEntry
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public int $id,
        public ?int $userId,
        public ?string $actorName,
        public ?string $actorEmail,
        public ?int $clubId,
        public ?string $clubName,
        public ?string $clubSlug,
        public string $action,
        public string $entityType,
        public ?int $entityId,
        public ?string $ipAddress,
        public array $metadata,
        public \DateTimeImmutable $createdAt,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        $rawMetadata = $row['metadata'] ?? [];
        $decodedMetadata = [];

        if (is_array($rawMetadata)) {
            $decodedMetadata = $rawMetadata;
        } elseif (is_string($rawMetadata) && trim($rawMetadata) !== '') {
            $parsed = json_decode($rawMetadata, true);
            if (is_array($parsed)) {
                $decodedMetadata = $parsed;
            }
        }

        $actorNameRaw = isset($row['actor_name']) ? trim((string) $row['actor_name']) : '';

        return new self(
            id: (int) $row['id'],
            userId: isset($row['user_id']) ? (int) $row['user_id'] : null,
            actorName: $actorNameRaw !== '' ? $actorNameRaw : null,
            actorEmail: isset($row['actor_email']) && $row['actor_email'] !== '' ? (string) $row['actor_email'] : null,
            clubId: isset($row['club_id']) ? (int) $row['club_id'] : null,
            clubName: isset($row['club_name']) && $row['club_name'] !== '' ? (string) $row['club_name'] : null,
            clubSlug: isset($row['club_slug']) && $row['club_slug'] !== '' ? (string) $row['club_slug'] : null,
            action: (string) $row['action'],
            entityType: (string) $row['entity_type'],
            entityId: isset($row['entity_id']) ? (int) $row['entity_id'] : null,
            ipAddress: isset($row['ip_address']) && $row['ip_address'] !== '' ? (string) $row['ip_address'] : null,
            metadata: $decodedMetadata,
            createdAt: new \DateTimeImmutable((string) $row['created_at']),
        );
    }
}
