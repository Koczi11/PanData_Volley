<?php

declare(strict_types=1);

namespace App\Service;

interface MailerInterface
{
    public function buildAppUrl(string $path): string;

    public function sendInviteEmail(
        string $recipientEmail,
        string $recipientName,
        string $clubName,
        string $roleLabel,
        string $resetUrl,
        \DateTimeImmutable $expiresAt,
        string $locale = 'en',
    ): bool;

    public function sendPasswordResetEmail(
        string $recipientEmail,
        string $recipientName,
        string $resetUrl,
        \DateTimeImmutable $expiresAt,
        string $locale = 'en',
    ): bool;
}
