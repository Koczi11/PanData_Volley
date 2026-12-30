<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enum\UserRole;
use App\Http\BadRequestException;
use App\Repository\AuditLogRepositoryInterface;
use App\Repository\TokenRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Security\AuthService;
use App\Service\MailerInterface;
use App\Service\PasswordResetService;
use App\Service\PasswordResetValidationException;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Support\FakePdo;
use Tests\Unit\Support\TestFixtures;

final class PasswordResetServiceTest extends TestCase
{
    public function testRequestResetIsSilentForUnknownUser(): void
    {
        $users = $this->createStub(UserRepositoryInterface::class);
        $users->method('findByEmail')->willReturn(null);

        $tokens = $this->createMock(TokenRepositoryInterface::class);
        $tokens->expects(self::never())->method('create');

        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::never())->method('sendPasswordResetEmail');

        $service = new PasswordResetService(
            new FakePdo(),
            $users,
            $tokens,
            $this->createStub(AuditLogRepositoryInterface::class),
            $mailer,
        );

        $service->requestReset('missing@example.com');
    }

    public function testRequestResetCreatesTokenLogsAndEmailsActiveUser(): void
    {
        $user = TestFixtures::user(id: 8, role: UserRole::Player, clubId: 1, email: 'player@krakow.com', preferredLocale: 'pl');

        $users = $this->createMock(UserRepositoryInterface::class);
        $users->method('findByEmail')->with('player@krakow.com')->willReturn($user);

        $tokens = $this->createMock(TokenRepositoryInterface::class);
        $tokens->expects(self::once())->method('deleteAllForUser')->with(8, PasswordResetService::RESET_TOKEN_TYPE);
        $tokens->expects(self::once())->method('create')->willReturn(TestFixtures::userToken(userId: 8, tokenType: PasswordResetService::RESET_TOKEN_TYPE));

        $auditLogs = $this->createMock(AuditLogRepositoryInterface::class);
        $auditLogs->expects(self::once())->method('log');

        $mailer = $this->createMock(MailerInterface::class);
        $mailer->method('buildAppUrl')->willReturnCallback(static fn (string $path): string => 'http://localhost:8080' . $path);
        $mailer->expects(self::once())->method('sendPasswordResetEmail')->willReturn(true);

        $pdo = new FakePdo();
        $service = new PasswordResetService($pdo, $users, $tokens, $auditLogs, $mailer);
        $service->requestReset('player@krakow.com', '127.0.0.1');

        self::assertSame(1, $pdo->commitCount);
    }

    public function testCompleteResetValidatesPasswordUpdatesHashAndRevokesSessions(): void
    {
        $selector = str_repeat('d', 32);
        $validator = str_repeat('e', 64);
        $token = TestFixtures::userToken(
            id: 77,
            userId: 8,
            tokenType: PasswordResetService::RESET_TOKEN_TYPE,
            selector: $selector,
            tokenHash: hash('sha256', $validator),
        );
        $user = TestFixtures::user(id: 8, role: UserRole::Player, clubId: 1);

        $users = $this->createMock(UserRepositoryInterface::class);
        $users->method('findById')->with(8)->willReturn($user);
        $users->expects(self::once())->method('updatePassword')->with(8, self::isString());

        $tokens = $this->createMock(TokenRepositoryInterface::class);
        $tokens->method('findValidBySelector')->with($selector, PasswordResetService::RESET_TOKEN_TYPE)->willReturn($token);
        $tokens->expects(self::once())->method('markUsed')->with(77);
        $tokens->expects(self::exactly(2))->method('deleteAllForUser');

        $pdo = new FakePdo();
        $service = new PasswordResetService(
            $pdo,
            $users,
            $tokens,
            $this->createStub(AuditLogRepositoryInterface::class),
            $this->createStub(MailerInterface::class),
        );

        try {
            $service->completeReset($selector, $validator, 'weak', 'mismatch');
            self::fail('Expected PasswordResetValidationException.');
        } catch (PasswordResetValidationException $exception) {
            self::assertArrayHasKey('password', $exception->errors);
            self::assertArrayHasKey('password_confirmation', $exception->errors);
        }

        $updated = $service->completeReset($selector, $validator, 'NewPass123!', 'NewPass123!');
        self::assertSame(8, $updated->id);
        self::assertSame(1, $pdo->commitCount);
    }

    public function testCompleteResetRejectsInvalidToken(): void
    {
        $tokens = $this->createStub(TokenRepositoryInterface::class);
        $tokens->method('findValidBySelector')->willReturn(null);

        $service = new PasswordResetService(
            new FakePdo(),
            $this->createStub(UserRepositoryInterface::class),
            $tokens,
            $this->createStub(AuditLogRepositoryInterface::class),
            $this->createStub(MailerInterface::class),
        );

        $this->expectException(BadRequestException::class);
        $service->completeReset(str_repeat('a', 32), str_repeat('b', 64), 'ValidPass123', 'ValidPass123');
    }
}
