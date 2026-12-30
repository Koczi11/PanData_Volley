<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enum\UserRole;
use App\Repository\AuditLogRepositoryInterface;
use App\Repository\TokenRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Security\AuthService;
use App\Security\CsrfTokenManager;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Support\InMemorySession;
use Tests\Unit\Support\TestFixtures;

final class AuthServiceTest extends TestCase
{
    public function testValidCoachLoginSucceedsAndStoresSession(): void
    {
        $coach = TestFixtures::user(id: 10, role: UserRole::Coach, clubId: 1, email: 'coach@krakow.com');
        $session = new InMemorySession();

        $users = $this->createMock(UserRepositoryInterface::class);
        $users->method('findByEmail')->with('coach@krakow.com')->willReturn($coach);
        $users->method('findById')->with(10)->willReturn($coach);
        $users->expects(self::once())->method('updateLastLoginAt')->with(10);

        $tokens = $this->createStub(TokenRepositoryInterface::class);
        $auditLogs = $this->createMock(AuditLogRepositoryInterface::class);
        $auditLogs->expects(self::once())->method('log');

        $auth = new AuthService($users, $tokens, $auditLogs, $session, new CsrfTokenManager($session));
        $result = $auth->authenticate('coach', 'coach@krakow.com', 'Demo1234!', false, '127.0.0.1');

        self::assertTrue($result->success);
        self::assertSame(10, $result->user?->id);
        self::assertSame(10, $session->get('auth_user_id'));
        self::assertSame(1, $session->regenerateCount);
    }

    public function testSuperAdminCanAuthenticateViaAdminTile(): void
    {
        $superAdmin = TestFixtures::user(id: 1, role: UserRole::SuperAdmin, clubId: null, email: 'superadmin@pandata.com');
        $session = new InMemorySession();

        $users = $this->createStub(UserRepositoryInterface::class);
        $users->method('findByEmail')->willReturn($superAdmin);
        $users->method('findById')->willReturn($superAdmin);

        $auth = new AuthService(
            $users,
            $this->createStub(TokenRepositoryInterface::class),
            $this->createStub(AuditLogRepositoryInterface::class),
            $session,
            new CsrfTokenManager($session),
        );

        $result = $auth->authenticate('admin', 'superadmin@pandata.com', 'Demo1234!', false);

        self::assertTrue($result->success);
        self::assertSame(UserRole::SuperAdmin, $result->user?->role);
    }

    public function testRejectsWrongPasswordInactiveUserInactiveClubAndRoleMismatch(): void
    {
        $activeCoach = TestFixtures::user(id: 2, role: UserRole::Coach, clubId: 1);
        $inactiveUser = TestFixtures::user(id: 3, role: UserRole::Coach, clubId: 1, isActive: false);
        $inactiveClubUser = TestFixtures::user(id: 4, role: UserRole::Coach, clubId: 2, clubIsActive: false);

        $cases = [
            ['user' => null, 'role' => 'coach', 'pass' => 'Demo1234!', 'code' => 'invalid_credentials'],
            ['user' => $activeCoach, 'role' => 'coach', 'pass' => 'WrongPass!', 'code' => 'invalid_credentials'],
            ['user' => $activeCoach, 'role' => 'admin', 'pass' => 'Demo1234!', 'code' => 'role_mismatch'],
            ['user' => $activeCoach, 'role' => 'root', 'pass' => 'Demo1234!', 'code' => 'invalid_role'],
            ['user' => $activeCoach, 'role' => 'coach', 'pass' => '', 'code' => 'missing_credentials'],
            ['user' => $inactiveUser, 'role' => 'coach', 'pass' => 'Demo1234!', 'code' => 'inactive_account'],
            ['user' => $inactiveClubUser, 'role' => 'coach', 'pass' => 'Demo1234!', 'code' => 'inactive_club'],
        ];

        foreach ($cases as $case) {
            $session = new InMemorySession();
            $users = $this->createStub(UserRepositoryInterface::class);
            $users->method('findByEmail')->willReturn($case['user']);

            $auth = new AuthService(
                $users,
                $this->createStub(TokenRepositoryInterface::class),
                $this->createStub(AuditLogRepositoryInterface::class),
                $session,
                new CsrfTokenManager($session),
            );

            $result = $auth->authenticate($case['role'], 'coach@krakow.com', $case['pass'], false);
            self::assertFalse($result->success);
            self::assertSame($case['code'], $result->errorCode);
        }
    }

    public function testRememberTokenRestoreRotatesTokenAndRejectsTamperedValidator(): void
    {
        $selector = str_repeat('a', 32);
        $validator = str_repeat('b', 64);
        $token = TestFixtures::userToken(id: 55, userId: 10, selector: $selector, tokenHash: hash('sha256', $validator));
        $user = TestFixtures::user(id: 10, role: UserRole::Analyst, clubId: 1);

        $session = new InMemorySession();
        $users = $this->createMock(UserRepositoryInterface::class);
        $users->method('findById')->with(10)->willReturn($user);

        $tokens = $this->createMock(TokenRepositoryInterface::class);
        $tokens->method('findValidBySelector')->with($selector, AuthService::REMEMBER_TOKEN_TYPE)->willReturn($token);
        $tokens->expects(self::once())->method('markUsed')->with(55);
        $tokens->expects(self::once())->method('create')->willReturn($token);

        $auth = new AuthService(
            $users,
            $tokens,
            $this->createStub(AuditLogRepositoryInterface::class),
            $session,
            new CsrfTokenManager($session),
        );

        $restored = $auth->restoreSessionFromRememberCookie($selector . ':' . $validator);
        self::assertSame(10, $restored?->id);
        self::assertSame(10, $session->get('auth_user_id'));

        $tamperedSession = new InMemorySession();
        $tamperedTokens = $this->createMock(TokenRepositoryInterface::class);
        $tamperedTokens->method('findValidBySelector')->willReturn($token);
        $tamperedTokens->expects(self::once())->method('deleteBySelector')->with($selector);

        $tamperedAuth = new AuthService(
            $users,
            $tamperedTokens,
            $this->createStub(AuditLogRepositoryInterface::class),
            $tamperedSession,
            new CsrfTokenManager($tamperedSession),
        );

        self::assertNull($tamperedAuth->restoreSessionFromRememberCookie($selector . ':' . str_repeat('c', 64)));
    }
}
