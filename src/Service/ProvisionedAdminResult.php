<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Club;
use App\Model\User;

final readonly class ProvisionedAdminResult
{
    public function __construct(
        public Club $club,
        public User $adminUser,
        public string $temporaryPassword,
        public string $inviteToken,
        public \DateTimeImmutable $inviteExpiresAt,
        public bool $inviteEmailSent = false,
        public string $inviteUrl = '',
    ) {
    }
}
