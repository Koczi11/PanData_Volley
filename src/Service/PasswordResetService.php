<?php

declare(strict_types=1);

namespace App\Service;

use App\Http\BadRequestException;
use App\I18n\Translator;
use App\Model\User;
use App\Model\UserToken;
use App\Repository\AuditLogRepositoryInterface;
use App\Repository\TokenRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Security\AuthService;

final class PasswordResetService
{
    public const RESET_TOKEN_TYPE = 'password_reset';
    public const INVITE_TOKEN_TYPE = 'invite';
    public const RESET_TTL_MINUTES = 60;

    public function __construct(
        private readonly \PDO $pdo,
        private readonly UserRepositoryInterface $users,
        private readonly TokenRepositoryInterface $tokens,
        private readonly AuditLogRepositoryInterface $auditLogs,
        private readonly MailerInterface $mailer,
        private readonly ?Translator $translator = null,
    ) {
    }

    /**
     * Always completes silently for unknown/inactive emails to prevent account enumeration.
     */
    public function requestReset(
        string $email,
        ?string $ipAddress = null,
        ?string $preferredLocale = null,
    ): void {
        $normalizedEmail = mb_strtolower(trim($email));
        if ($normalizedEmail === '' || mb_strlen($normalizedEmail) > 255 || filter_var($normalizedEmail, FILTER_VALIDATE_EMAIL) === false) {
            throw new PasswordResetValidationException(
                $this->msg('validation.correct_fields', 'Please correct the highlighted fields.'),
                ['email' => $this->msg('validation.email_invalid', 'Provide a valid email address.')],
            );
        }

        $user = $this->users->findByEmail($normalizedEmail);
        if ($user === null || !$user->canAuthenticate()) {
            return;
        }

        $selector = bin2hex(random_bytes(16));
        $validator = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $validator);
        $expiresAt = (new \DateTimeImmutable())->modify(sprintf('+%d minutes', self::RESET_TTL_MINUTES));

        $this->pdo->beginTransaction();

        try {
            $this->tokens->deleteAllForUser($user->id, self::RESET_TOKEN_TYPE);
            $this->tokens->create(
                userId: $user->id,
                tokenType: self::RESET_TOKEN_TYPE,
                selector: $selector,
                tokenHash: $tokenHash,
                expiresAt: $expiresAt,
            );

            $this->auditLogs->log(
                userId: $user->id,
                clubId: $user->clubId,
                action: 'auth.password_reset_requested',
                entityType: 'users',
                entityId: $user->id,
                ipAddress: $ipAddress,
            );

            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }

        $resetUrl = $this->mailer->buildAppUrl(
            '/reset-password?selector=' . $selector . '&token=' . $validator
        );
        $emailLocale = Translator::normalizeLocale($preferredLocale) ?? $user->preferredLocale;

        $sent = $this->mailer->sendPasswordResetEmail(
            recipientEmail: $user->email,
            recipientName: $user->fullName() !== '' ? $user->fullName() : $user->email,
            resetUrl: $resetUrl,
            expiresAt: $expiresAt,
            locale: $emailLocale,
        );

        if (!$sent) {
            error_log(sprintf('PasswordResetService failed to deliver reset email to user_id=%d', $user->id));
        }
    }

    /**
     * @return array{token: UserToken, user: User}|null
     */
    public function verifyToken(string $selector, string $validator): ?array
    {
        $trimmedSelector = strtolower(trim($selector));
        $trimmedValidator = strtolower(trim($validator));

        if (
            preg_match('/^[0-9a-f]{32}$/', $trimmedSelector) !== 1
            || preg_match('/^[0-9a-f]{64}$/', $trimmedValidator) !== 1
        ) {
            return null;
        }

        $token = $this->tokens->findValidBySelector($trimmedSelector, self::RESET_TOKEN_TYPE)
            ?? $this->tokens->findValidBySelector($trimmedSelector, self::INVITE_TOKEN_TYPE);

        if ($token === null || !$token->isUsable()) {
            return null;
        }

        $validatorHash = hash('sha256', $trimmedValidator);
        if (!hash_equals($token->tokenHash, $validatorHash)) {
            return null;
        }

        $user = $this->users->findById($token->userId);
        if ($user === null || !$user->canAuthenticate()) {
            return null;
        }

        return [
            'token' => $token,
            'user' => $user,
        ];
    }

    public function completeReset(
        string $selector,
        string $validator,
        string $newPassword,
        string $confirmPassword,
        ?string $ipAddress = null,
    ): User {
        $verified = $this->verifyToken($selector, $validator);
        if ($verified === null) {
            throw new BadRequestException(
                $this->msg('error.message.invalid_reset_token', 'This password reset link is invalid, expired, or has already been used.')
            );
        }

        $errors = [];
        if ($newPassword === '') {
            $errors['password'] = $this->msg('validation.password_new_required', 'Enter a new password.');
        } elseif (strlen($newPassword) < 8 || strlen($newPassword) > 128) {
            $errors['password'] = $this->msg('validation.password_length', 'Password must be between 8 and 128 characters.');
        } elseif (!preg_match('/[A-Za-z]/', $newPassword) || !preg_match('/\d/', $newPassword)) {
            $errors['password'] = $this->msg('validation.password_strength', 'Password must contain at least one letter and one number.');
        }

        if ($confirmPassword === '') {
            $errors['password_confirmation'] = $this->msg('validation.password_confirm_required', 'Confirm your new password.');
        } elseif ($newPassword !== '' && $newPassword !== $confirmPassword) {
            $errors['password_confirmation'] = $this->msg('validation.password_confirm_mismatch', 'New password and confirmation do not match.');
        }

        if ($errors !== []) {
            throw new PasswordResetValidationException(
                $this->msg('validation.correct_fields', 'Please correct the highlighted fields.'),
                $errors,
            );
        }

        $token = $verified['token'];
        $user = $verified['user'];
        $newHash = password_hash($newPassword, PASSWORD_BCRYPT);

        $this->pdo->beginTransaction();

        try {
            $this->users->updatePassword($user->id, $newHash);
            $this->tokens->markUsed($token->id);
            $this->tokens->deleteAllForUser($user->id, AuthService::REMEMBER_TOKEN_TYPE);
            $this->tokens->deleteAllForUser($user->id, self::RESET_TOKEN_TYPE);

            $auditAction = $token->tokenType === self::INVITE_TOKEN_TYPE
                ? 'auth.invite_accepted'
                : 'auth.password_reset_completed';

            $this->auditLogs->log(
                userId: $user->id,
                clubId: $user->clubId,
                action: $auditAction,
                entityType: 'users',
                entityId: $user->id,
                ipAddress: $ipAddress,
            );

            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }

        return $this->users->findById($user->id) ?? $user;
    }

    private function msg(string $key, string $fallback): string
    {
        return $this->translator !== null ? $this->translator->trans($key) : $fallback;
    }
}
