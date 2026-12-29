<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\PlayerProfile;

final class PdoPlayerProfileRepository implements PlayerProfileRepositoryInterface
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    public function findByUserId(int $userId): ?PlayerProfile
    {
        $statement = $this->pdo->prepare(
            <<<'SQL'
            SELECT
                user_id,
                jersey_number,
                position,
                height_cm,
                reach_attack_cm,
                reach_block_cm,
                dominant_hand,
                birth_date,
                status
            FROM player_profiles
            WHERE user_id = :user_id
            LIMIT 1
            SQL
        );
        $statement->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            return null;
        }

        return PlayerProfile::fromRow($row);
    }

    /**
     * @return array<int, PlayerProfile> Keyed by user_id
     */
    public function findByClubId(int $clubId): array
    {
        $statement = $this->pdo->prepare(
            <<<'SQL'
            SELECT
                pp.user_id,
                pp.jersey_number,
                pp.position,
                pp.height_cm,
                pp.reach_attack_cm,
                pp.reach_block_cm,
                pp.dominant_hand,
                pp.birth_date,
                pp.status
            FROM player_profiles pp
            INNER JOIN users u ON u.id = pp.user_id
            WHERE u.club_id = :club_id
            ORDER BY pp.jersey_number ASC NULLS LAST, pp.user_id ASC
            SQL
        );
        $statement->bindValue(':club_id', $clubId, \PDO::PARAM_INT);
        $statement->execute();

        $rows = $statement->fetchAll();
        if (!is_array($rows)) {
            return [];
        }

        $profiles = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $profile = PlayerProfile::fromRow($row);
            $profiles[$profile->userId] = $profile;
        }

        return $profiles;
    }

    public function upsert(
        int $userId,
        ?int $jerseyNumber,
        string $position,
        ?int $heightCm,
        ?int $reachAttackCm,
        ?int $reachBlockCm,
        string $dominantHand,
        ?\DateTimeImmutable $birthDate,
        string $status,
    ): PlayerProfile {
        $statement = $this->pdo->prepare(
            <<<'SQL'
            INSERT INTO player_profiles (
                user_id,
                jersey_number,
                position,
                height_cm,
                reach_attack_cm,
                reach_block_cm,
                dominant_hand,
                birth_date,
                status
            )
            VALUES (
                :user_id,
                :jersey_number,
                :position,
                :height_cm,
                :reach_attack_cm,
                :reach_block_cm,
                :dominant_hand,
                :birth_date,
                :status
            )
            ON CONFLICT (user_id) DO UPDATE SET
                jersey_number = EXCLUDED.jersey_number,
                position = EXCLUDED.position,
                height_cm = EXCLUDED.height_cm,
                reach_attack_cm = EXCLUDED.reach_attack_cm,
                reach_block_cm = EXCLUDED.reach_block_cm,
                dominant_hand = EXCLUDED.dominant_hand,
                birth_date = EXCLUDED.birth_date,
                status = EXCLUDED.status
            RETURNING
                user_id,
                jersey_number,
                position,
                height_cm,
                reach_attack_cm,
                reach_block_cm,
                dominant_hand,
                birth_date,
                status
            SQL
        );

        $statement->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $statement->bindValue(':jersey_number', $jerseyNumber, $jerseyNumber === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT);
        $statement->bindValue(':position', trim($position), \PDO::PARAM_STR);
        $statement->bindValue(':height_cm', $heightCm, $heightCm === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT);
        $statement->bindValue(':reach_attack_cm', $reachAttackCm, $reachAttackCm === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT);
        $statement->bindValue(':reach_block_cm', $reachBlockCm, $reachBlockCm === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT);
        $statement->bindValue(':dominant_hand', trim($dominantHand), \PDO::PARAM_STR);
        $birthDateStr = $birthDate?->format('Y-m-d');
        $statement->bindValue(':birth_date', $birthDateStr, $birthDateStr === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $statement->bindValue(':status', trim($status), \PDO::PARAM_STR);
        $statement->execute();

        $row = $statement->fetch();
        if (!is_array($row)) {
            throw new \RuntimeException('Failed to persist player profile.');
        }

        return PlayerProfile::fromRow($row);
    }
}
