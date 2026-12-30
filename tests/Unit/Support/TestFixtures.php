<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Enum\UserRole;
use App\Model\AnalysisSession;
use App\Model\ClubPlayer;
use App\Model\MatchEntity;
use App\Model\User;
use App\Model\UserToken;

final class TestFixtures
{
    public static function user(
        int $id = 1,
        UserRole $role = UserRole::Coach,
        ?int $clubId = 1,
        string $email = 'coach@krakow.com',
        string $passwordHash = '',
        bool $isActive = true,
        ?bool $clubIsActive = true,
        string $preferredLocale = 'en',
    ): User {
        $now = new \DateTimeImmutable('2026-01-01T12:00:00+00:00');
        $hash = $passwordHash !== '' ? $passwordHash : password_hash('Demo1234!', PASSWORD_BCRYPT);

        return new User(
            id: $id,
            roleId: 1,
            role: $role,
            roleName: $role->label(),
            clubId: $role === UserRole::SuperAdmin ? null : $clubId,
            clubName: $role === UserRole::SuperAdmin ? null : 'PanData Kraków',
            clubSlug: $role === UserRole::SuperAdmin ? null : 'pandata-krakow',
            clubIsActive: $role === UserRole::SuperAdmin ? null : $clubIsActive,
            email: $email,
            passwordHash: $hash,
            firstName: 'Jan',
            lastName: 'Kowalski',
            avatarPath: null,
            preferredLocale: $preferredLocale,
            isActive: $isActive,
            lastLoginAt: null,
            createdBy: null,
            createdAt: $now,
            updatedAt: $now,
        );
    }

    public static function matchEntity(int $id = 1, int $clubId = 1): MatchEntity
    {
        $now = new \DateTimeImmutable('2026-02-01T18:00:00+00:00');

        return new MatchEntity(
            id: $id,
            clubId: $clubId,
            opponentName: 'ZAKSA Kędzierzyn-Koźle',
            competition: 'PlusLiga',
            season: '2025/2026',
            matchDate: $now,
            location: 'Hala Kraków',
            isHome: true,
            status: 'scheduled',
            clubSetsWon: 0,
            opponentSetsWon: 0,
            notes: null,
            createdBy: 1,
            createdAt: $now,
            updatedAt: $now,
        );
    }

    public static function clubPlayer(
        int $userId,
        string $position = 'outside_hitter',
        ?int $jerseyNumber = null,
        string $status = 'active',
        bool $isActive = true,
    ): ClubPlayer {
        return new ClubPlayer(
            userId: $userId,
            firstName: 'Player',
            lastName: '#' . $userId,
            email: 'player' . $userId . '@krakow.com',
            isActive: $isActive,
            jerseyNumber: $jerseyNumber ?? $userId,
            position: $position,
            heightCm: 195,
            reachAttackCm: 340,
            reachBlockCm: 320,
            dominantHand: 'right',
            birthDate: new \DateTimeImmutable('2000-05-10'),
            status: $status,
        );
    }

    /**
     * @param array<string, mixed> $lineup
     */
    public static function analysisSession(
        int $matchId = 1,
        int $currentSet = 1,
        int $currentRotation = 1,
        string $currentServer = 'opponent',
        string $startingServer = 'opponent',
        array $lineup = [],
        string $status = 'in_progress',
    ): AnalysisSession {
        $now = new \DateTimeImmutable('2026-02-01T18:00:00+00:00');
        $defaultLineup = [
            'p1' => 11,
            'p2' => 12,
            'p3' => 13,
            'p4' => 14,
            'p5' => 15,
            'p6' => 16,
            'setter_user_id' => 11,
            'libero_user_id' => 17,
            'bench_user_ids' => [],
            'base_rotation' => 1,
            '_history' => [],
            '_unsaved_event_ids' => [],
        ];

        return new AnalysisSession(
            matchId: $matchId,
            matchVideoId: null,
            startingServer: $startingServer,
            currentSet: $currentSet,
            currentRotation: $currentRotation,
            currentServer: $currentServer,
            lineup: array_merge($defaultLineup, $lineup),
            status: $status,
            updatedBy: 1,
            createdAt: $now,
            updatedAt: $now,
        );
    }

    public static function userToken(
        int $id = 1,
        int $userId = 1,
        string $tokenType = 'remember_me',
        string $selector = '',
        string $tokenHash = '',
        ?\DateTimeImmutable $expiresAt = null,
        ?\DateTimeImmutable $usedAt = null,
    ): UserToken {
        return new UserToken(
            id: $id,
            userId: $userId,
            tokenType: $tokenType,
            selector: $selector !== '' ? $selector : str_repeat('a', 32),
            tokenHash: $tokenHash !== '' ? $tokenHash : hash('sha256', str_repeat('b', 64)),
            expiresAt: $expiresAt ?? (new \DateTimeImmutable())->modify('+1 hour'),
            usedAt: $usedAt,
            createdAt: new \DateTimeImmutable(),
        );
    }
}
