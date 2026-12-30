<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\ForbiddenException;
use App\Security\CsrfTokenManager;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Support\InMemorySession;

final class CsrfTokenManagerTest extends TestCase
{
    public function testGeneratesPersistsAndValidatesToken(): void
    {
        $session = new InMemorySession();
        $csrf = new CsrfTokenManager($session);

        $token = $csrf->getToken('login');

        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $token);
        self::assertSame($token, $csrf->getToken('login'));
        self::assertTrue($csrf->validate($token, 'login'));
        self::assertFalse($csrf->validate($token, 'logout'));
        self::assertFalse($csrf->validate('', 'login'));
        self::assertFalse($csrf->validate(null, 'login'));
        self::assertFalse($csrf->validate('wrong-token', 'login'));
    }

    public function testRegenerateInvalidatesPreviousToken(): void
    {
        $csrf = new CsrfTokenManager(new InMemorySession());
        $oldToken = $csrf->getToken('form');
        $newToken = $csrf->regenerateToken('form');

        self::assertNotSame($oldToken, $newToken);
        self::assertFalse($csrf->validate($oldToken, 'form'));
        self::assertTrue($csrf->validate($newToken, 'form'));
    }

    public function testAssertValidThrowsForbiddenOnInvalidToken(): void
    {
        $csrf = new CsrfTokenManager(new InMemorySession());
        $csrf->getToken('profile');

        $this->expectException(ForbiddenException::class);
        $csrf->assertValid('tampered', 'profile');
    }

    public function testClearAllRemovesStoredTokens(): void
    {
        $csrf = new CsrfTokenManager(new InMemorySession());
        $token = $csrf->getToken('a');
        $csrf->clearAll();

        self::assertFalse($csrf->validate($token, 'a'));
    }
}
