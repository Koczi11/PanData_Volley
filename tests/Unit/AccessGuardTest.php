<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enum\UserRole;
use App\Http\ForbiddenException;
use App\Http\RedirectException;
use App\Http\Request;
use App\Http\UnauthorizedException;
use App\Repository\AuditLogRepositoryInterface;
use App\Repository\TokenRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Security\AccessGuard;
use App\Security\AuthService;
use App\Security\CsrfTokenManager;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Support\InMemorySession;
use Tests\Unit\Support\TestFixtures;

final class AccessGuardTest extends TestCase
{
    public function testUnauthenticatedBrowserGetRedirectsToLogin(): void
    {
        $guard = $this->makeGuard(
            request: new Request('GET', '/coach', '/coach', headers: ['accept' => 'text/html']),
            sessionUserId: null,
            user: null,
        );

        try {
            $guard->requireAuthenticated();
            self::fail('Expected RedirectException.');
        } catch (RedirectException $redirect) {
            self::assertSame('/login', $redirect->location);
            self::assertSame(302, $redirect->statusCode);
        }
    }

    public function testUnauthenticatedApiRequestThrowsUnauthorized(): void
    {
        $guard = $this->makeGuard(
            request: new Request('GET', '/api/matches', '/api/matches', headers: ['accept' => 'application/json']),
            sessionUserId: null,
            user: null,
        );

        $this->expectException(UnauthorizedException::class);
        $guard->requireAuthenticated();
    }

    public function testRequireRolesAllowsMatchingRoleAndBlocksMismatch(): void
    {
        $coach = TestFixtures::user(id: 7, role: UserRole::Coach, clubId: 1);
        $guard = $this->makeGuard(
            request: new Request('GET', '/coach', '/coach'),
            sessionUserId: 7,
            user: $coach,
        );

        self::assertSame(7, $guard->requireRoles(UserRole::Coach, UserRole::ClubAdmin)->id);

        $this->expectException(ForbiddenException::class);
        $guard->requireRoles(UserRole::ClubAdmin);
    }

    public function testRequireClubAccessEnforcesTenantIsolation(): void
    {
        $club1Coach = TestFixtures::user(id: 2, role: UserRole::Coach, clubId: 1);
        $guardClub = $this->makeGuard(new Request('GET', '/coach', '/coach'), 2, $club1Coach);
        self::assertSame(2, $guardClub->requireClubAccess(1)->id);

        $superAdmin = TestFixtures::user(id: 1, role: UserRole::SuperAdmin, clubId: null);
        $guardSuper = $this->makeGuard(new Request('GET', '/platform', '/platform'), 1, $superAdmin);
        self::assertSame(1, $guardSuper->requireClubAccess(99)->id);

        $this->expectException(ForbiddenException::class);
        $guardClub->requireClubAccess(2);
    }

    private function makeGuard(
        Request $request,
        ?int $sessionUserId,
        ?\App\Model\User $user,
    ): AccessGuard {
        $session = new InMemorySession();
        if ($sessionUserId !== null) {
            $session->set('auth_user_id', $sessionUserId);
        }

        $users = $this->createStub(UserRepositoryInterface::class);
        $users->method('findById')->willReturn($user);

        $tokens = $this->createStub(TokenRepositoryInterface::class);
        $auditLogs = $this->createStub(AuditLogRepositoryInterface::class);
        $csrf = new CsrfTokenManager($session);
        $auth = new AuthService($users, $tokens, $auditLogs, $session, $csrf);

        return new AccessGuard($auth, $session, $request);
    }
}
