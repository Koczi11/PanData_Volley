<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enum\UserRole;
use PHPUnit\Framework\TestCase;

final class UserRoleTest extends TestCase
{
    public function testHomePathsAndScope(): void
    {
        self::assertSame('/platform', UserRole::SuperAdmin->homePath());
        self::assertSame('/admin', UserRole::ClubAdmin->homePath());
        self::assertSame('/coach', UserRole::Coach->homePath());
        self::assertSame('/analyst', UserRole::Analyst->homePath());
        self::assertSame('/player', UserRole::Player->homePath());

        self::assertFalse(UserRole::SuperAdmin->isClubScoped());
        self::assertTrue(UserRole::ClubAdmin->isClubScoped());
        self::assertTrue(UserRole::Coach->isClubScoped());
        self::assertTrue(UserRole::Analyst->isClubScoped());
        self::assertTrue(UserRole::Player->isClubScoped());
    }

    public function testMatchesLoginSelector(): void
    {
        self::assertTrue(UserRole::SuperAdmin->matchesLoginSelector('admin'));
        self::assertTrue(UserRole::ClubAdmin->matchesLoginSelector('ADMIN'));
        self::assertFalse(UserRole::Coach->matchesLoginSelector('admin'));
        self::assertTrue(UserRole::Coach->matchesLoginSelector('coach'));
        self::assertTrue(UserRole::Analyst->matchesLoginSelector('analyst'));
        self::assertTrue(UserRole::Player->matchesLoginSelector('player'));

        self::assertTrue(UserRole::isValidLoginSelector('admin'));
        self::assertFalse(UserRole::isValidLoginSelector('super_admin'));
        self::assertFalse(UserRole::isValidLoginSelector('root'));
    }

    public function testFromDatabaseCodeHandlesClubAdminAliasAndRejectsInvalid(): void
    {
        self::assertSame(UserRole::ClubAdmin, UserRole::fromDatabaseCode('club_admin'));
        self::assertSame(UserRole::SuperAdmin, UserRole::fromDatabaseCode('super_admin'));

        $this->expectException(\ValueError::class);
        UserRole::fromDatabaseCode('nonexistent_role');
    }

    public function testLabelsAndConsoleLabelsAreNonEmpty(): void
    {
        foreach (UserRole::cases() as $role) {
            self::assertNotSame('', $role->label());
            self::assertNotSame('', $role->consoleLabel());
        }
    }
}
