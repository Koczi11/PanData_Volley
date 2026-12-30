<?php

declare(strict_types=1);

namespace App\Service;

use App\Enum\UserRole;
use App\Http\BadRequestException;
use App\Http\NotFoundException;
use App\I18n\Translator;
use App\Model\Club;
use App\Model\User;
use App\Repository\AuditLogRepositoryInterface;
use App\Repository\ClubRepositoryInterface;
use App\Repository\TokenRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Security\AuthService;

final class PlatformManagementService
{
    public const INVITE_TOKEN_TYPE = 'invite';
    public const INVITE_TTL_DAYS = 7;

    public function __construct(
        private readonly \PDO $pdo,
        private readonly ClubRepositoryInterface $clubs,
        private readonly UserRepositoryInterface $users,
        private readonly TokenRepositoryInterface $tokens,
        private readonly AuditLogRepositoryInterface $auditLogs,
        private readonly ?MailerInterface $mailer = null,
        private readonly ?Translator $translator = null,
    ) {
    }

    /**
     * @param array<string, mixed> $input
     */
    public function createClubWithAdmin(array $input, User $actor, ?string $ipAddress = null): ProvisionedAdminResult
    {
        $clubData = $this->validateClubInput($input);
        $errors = $clubData['errors'];

        $adminFirstName = trim((string) ($input['admin_first_name'] ?? ''));
        $adminLastName = trim((string) ($input['admin_last_name'] ?? ''));
        $adminEmail = mb_strtolower(trim((string) ($input['admin_email'] ?? '')));
        $adminLocale = strtolower(trim((string) ($input['admin_locale'] ?? 'pl')));
        if ($adminLocale === '') {
            $adminLocale = 'pl';
        }

        if ($adminFirstName === '' || mb_strlen($adminFirstName) > 80) {
            $errors['admin_first_name'] = 'First name is required (1–80 characters).';
        }

        if ($adminLastName === '' || mb_strlen($adminLastName) > 80) {
            $errors['admin_last_name'] = 'Last name is required (1–80 characters).';
        }

        if ($adminEmail === '' || mb_strlen($adminEmail) > 255 || filter_var($adminEmail, FILTER_VALIDATE_EMAIL) === false) {
            $errors['admin_email'] = 'Provide a valid email address for the initial Club Admin.';
        }

        if (!in_array($adminLocale, ['pl', 'en'], true)) {
            $errors['admin_locale'] = 'Preferred language must be Polish (pl) or English (en).';
        }

        if ($errors !== []) {
            throw new PlatformValidationException('Please correct the highlighted fields.', $errors);
        }

        $this->pdo->beginTransaction();

        try {
            $roleId = $this->users->findRoleIdByCode(UserRole::ClubAdmin->value);
            if ($roleId === null) {
                throw new \RuntimeException('Club Admin role is not configured in the database.');
            }

            $club = $this->clubs->create(
                name: $clubData['name'],
                shortName: $clubData['short_name'],
                slug: $clubData['slug'],
                city: $clubData['city'],
                league: $clubData['league'],
                createdBy: $actor->id,
            );

            $temporaryPassword = $this->generateTemporaryPassword();
            $passwordHash = password_hash($temporaryPassword, PASSWORD_BCRYPT);

            $adminUser = $this->users->create(
                roleId: $roleId,
                clubId: $club->id,
                email: $adminEmail,
                passwordHash: $passwordHash,
                firstName: $adminFirstName,
                lastName: $adminLastName,
                preferredLocale: $adminLocale,
                createdBy: $actor->id,
            );

            $selector = bin2hex(random_bytes(16));
            $validator = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $validator);
            $inviteExpiresAt = (new \DateTimeImmutable())->modify(sprintf('+%d days', self::INVITE_TTL_DAYS));

            $this->tokens->create(
                userId: $adminUser->id,
                tokenType: self::INVITE_TOKEN_TYPE,
                selector: $selector,
                tokenHash: $tokenHash,
                expiresAt: $inviteExpiresAt,
            );

            $this->auditLogs->log(
                userId: $actor->id,
                clubId: $club->id,
                action: 'club.created',
                entityType: 'clubs',
                entityId: $club->id,
                ipAddress: $ipAddress,
                metadata: [
                    'slug' => $club->slug,
                    'short_name' => $club->shortName,
                    'city' => $club->city,
                    'league' => $club->league,
                ],
            );

            $this->auditLogs->log(
                userId: $actor->id,
                clubId: $club->id,
                action: 'user.club_admin_created',
                entityType: 'users',
                entityId: $adminUser->id,
                ipAddress: $ipAddress,
                metadata: [
                    'email' => $adminUser->email,
                    'initial_club_admin' => true,
                ],
            );

            $this->pdo->commit();

            $inviteUrl = '';
            $inviteEmailSent = false;
            if ($this->mailer !== null) {
                $inviteUrl = $this->mailer->buildAppUrl(
                    '/reset-password?selector=' . $selector . '&token=' . $validator
                );
                $roleLabel = $this->translator !== null
                    ? $this->translator->withLocale($adminLocale)->roleLabel(UserRole::ClubAdmin)
                    : UserRole::ClubAdmin->label();
                $inviteEmailSent = $this->mailer->sendInviteEmail(
                    recipientEmail: $adminUser->email,
                    recipientName: $adminUser->fullName() !== '' ? $adminUser->fullName() : $adminUser->email,
                    clubName: $club->name,
                    roleLabel: $roleLabel,
                    resetUrl: $inviteUrl,
                    expiresAt: $inviteExpiresAt,
                    locale: $adminLocale,
                );
            }

            return new ProvisionedAdminResult(
                club: $club,
                adminUser: $adminUser,
                temporaryPassword: $temporaryPassword,
                inviteToken: $selector . ':' . $validator,
                inviteExpiresAt: $inviteExpiresAt,
                inviteEmailSent: $inviteEmailSent,
                inviteUrl: $inviteUrl,
            );
        } catch (\PDOException $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            if ((string) $exception->getCode() === '23505') {
                $message = $exception->getMessage();
                if (str_contains($message, 'clubs_slug_key') || str_contains($message, '(slug)')) {
                    throw new PlatformValidationException(
                        'A club with this slug already exists.',
                        ['slug' => 'A club with this slug already exists.']
                    );
                }

                if (str_contains($message, 'users_email_key') || str_contains($message, '(email)')) {
                    throw new PlatformValidationException(
                        'An account with this email address already exists.',
                        ['admin_email' => 'An account with this email address already exists.']
                    );
                }
            }

            throw $exception;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * @param array<string, mixed> $input
     */
    public function updateClub(int $clubId, array $input, User $actor, ?string $ipAddress = null): Club
    {
        $existing = $this->clubs->findById($clubId);
        if ($existing === null) {
            throw new NotFoundException('Club not found.');
        }

        $clubData = $this->validateClubInput($input);
        if ($clubData['errors'] !== []) {
            throw new PlatformValidationException('Please correct the highlighted fields.', $clubData['errors']);
        }

        $this->pdo->beginTransaction();

        try {
            $updated = $this->clubs->update(
                clubId: $clubId,
                name: $clubData['name'],
                shortName: $clubData['short_name'],
                slug: $clubData['slug'],
                city: $clubData['city'],
                league: $clubData['league'],
            );

            if ($updated === null) {
                throw new NotFoundException('Club not found.');
            }

            $this->auditLogs->log(
                userId: $actor->id,
                clubId: $updated->id,
                action: 'club.updated',
                entityType: 'clubs',
                entityId: $updated->id,
                ipAddress: $ipAddress,
                metadata: [
                    'name' => $updated->name,
                    'short_name' => $updated->shortName,
                    'slug' => $updated->slug,
                    'city' => $updated->city,
                    'league' => $updated->league,
                ],
            );

            $this->pdo->commit();

            return $updated;
        } catch (\PDOException $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            if ((string) $exception->getCode() === '23505') {
                $message = $exception->getMessage();
                if (str_contains($message, 'clubs_slug_key') || str_contains($message, '(slug)')) {
                    throw new PlatformValidationException(
                        'A club with this slug already exists.',
                        ['slug' => 'A club with this slug already exists.']
                    );
                }
            }

            throw $exception;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    public function toggleClubActive(int $clubId, User $actor, ?string $ipAddress = null): Club
    {
        $this->pdo->beginTransaction();

        try {
            $club = $this->clubs->findById($clubId);
            if ($club === null) {
                throw new NotFoundException('Club not found.');
            }

            $nextActive = !$club->isActive;
            $updated = $this->clubs->setActive($clubId, $nextActive);
            if ($updated === null) {
                throw new NotFoundException('Club not found.');
            }

            if (!$nextActive) {
                $this->tokens->deleteAllForClub($clubId, AuthService::REMEMBER_TOKEN_TYPE);
            }

            $this->auditLogs->log(
                userId: $actor->id,
                clubId: $updated->id,
                action: $nextActive ? 'club.activated' : 'club.deactivated',
                entityType: 'clubs',
                entityId: $updated->id,
                ipAddress: $ipAddress,
                metadata: [
                    'slug' => $updated->slug,
                    'is_active' => $nextActive,
                ],
            );

            $this->pdo->commit();

            return $updated;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * @param array<string, mixed> $input
     */
    public function createClubAdmin(array $input, User $actor, ?string $ipAddress = null): ProvisionedAdminResult
    {
        $errors = [];

        $rawClubId = trim((string) ($input['club_id'] ?? ''));
        $clubId = filter_var($rawClubId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $club = $clubId !== false ? $this->clubs->findById($clubId) : null;
        if ($clubId === false || $club === null) {
            $errors['club_id'] = 'Select an existing club for this administrator.';
        }

        $firstName = trim((string) ($input['first_name'] ?? ''));
        $lastName = trim((string) ($input['last_name'] ?? ''));
        $email = mb_strtolower(trim((string) ($input['email'] ?? '')));
        $preferredLocale = strtolower(trim((string) ($input['preferred_locale'] ?? 'pl')));
        if ($preferredLocale === '') {
            $preferredLocale = 'pl';
        }

        if ($firstName === '' || mb_strlen($firstName) > 80) {
            $errors['first_name'] = 'First name is required (1–80 characters).';
        }

        if ($lastName === '' || mb_strlen($lastName) > 80) {
            $errors['last_name'] = 'Last name is required (1–80 characters).';
        }

        if ($email === '' || mb_strlen($email) > 255 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Provide a valid email address.';
        }

        if (!in_array($preferredLocale, ['pl', 'en'], true)) {
            $errors['preferred_locale'] = 'Preferred language must be Polish (pl) or English (en).';
        }

        if ($errors !== []) {
            throw new PlatformValidationException('Please correct the highlighted fields.', $errors);
        }

        assert($club instanceof Club);

        $this->pdo->beginTransaction();

        try {
            $roleId = $this->users->findRoleIdByCode(UserRole::ClubAdmin->value);
            if ($roleId === null) {
                throw new \RuntimeException('Club Admin role is not configured in the database.');
            }

            $temporaryPassword = $this->generateTemporaryPassword();
            $passwordHash = password_hash($temporaryPassword, PASSWORD_BCRYPT);

            $adminUser = $this->users->create(
                roleId: $roleId,
                clubId: $club->id,
                email: $email,
                passwordHash: $passwordHash,
                firstName: $firstName,
                lastName: $lastName,
                preferredLocale: $preferredLocale,
                createdBy: $actor->id,
            );

            $selector = bin2hex(random_bytes(16));
            $validator = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $validator);
            $inviteExpiresAt = (new \DateTimeImmutable())->modify(sprintf('+%d days', self::INVITE_TTL_DAYS));

            $this->tokens->create(
                userId: $adminUser->id,
                tokenType: self::INVITE_TOKEN_TYPE,
                selector: $selector,
                tokenHash: $tokenHash,
                expiresAt: $inviteExpiresAt,
            );

            $this->auditLogs->log(
                userId: $actor->id,
                clubId: $club->id,
                action: 'user.club_admin_created',
                entityType: 'users',
                entityId: $adminUser->id,
                ipAddress: $ipAddress,
                metadata: [
                    'email' => $adminUser->email,
                    'initial_club_admin' => false,
                ],
            );

            $this->pdo->commit();

            $inviteUrl = '';
            $inviteEmailSent = false;
            if ($this->mailer !== null) {
                $inviteUrl = $this->mailer->buildAppUrl(
                    '/reset-password?selector=' . $selector . '&token=' . $validator
                );
                $roleLabel = $this->translator !== null
                    ? $this->translator->withLocale($preferredLocale)->roleLabel(UserRole::ClubAdmin)
                    : UserRole::ClubAdmin->label();
                $inviteEmailSent = $this->mailer->sendInviteEmail(
                    recipientEmail: $adminUser->email,
                    recipientName: $adminUser->fullName() !== '' ? $adminUser->fullName() : $adminUser->email,
                    clubName: $club->name,
                    roleLabel: $roleLabel,
                    resetUrl: $inviteUrl,
                    expiresAt: $inviteExpiresAt,
                    locale: $preferredLocale,
                );
            }

            return new ProvisionedAdminResult(
                club: $club,
                adminUser: $adminUser,
                temporaryPassword: $temporaryPassword,
                inviteToken: $selector . ':' . $validator,
                inviteExpiresAt: $inviteExpiresAt,
                inviteEmailSent: $inviteEmailSent,
                inviteUrl: $inviteUrl,
            );
        } catch (\PDOException $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            if ((string) $exception->getCode() === '23505') {
                $message = $exception->getMessage();
                if (str_contains($message, 'users_email_key') || str_contains($message, '(email)')) {
                    throw new PlatformValidationException(
                        'An account with this email address already exists.',
                        ['email' => 'An account with this email address already exists.']
                    );
                }
            }

            throw $exception;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    public function toggleUserActive(int $userId, User $actor, ?string $ipAddress = null): User
    {
        if ($userId === $actor->id) {
            throw new BadRequestException('You cannot deactivate your own active Super Admin account.');
        }

        $this->pdo->beginTransaction();

        try {
            $user = $this->users->findById($userId);
            if ($user === null) {
                throw new NotFoundException('User not found.');
            }

            $nextActive = !$user->isActive;
            $updated = $this->users->setActive($userId, $nextActive);
            if ($updated === null) {
                throw new NotFoundException('User not found.');
            }

            if (!$nextActive) {
                $this->tokens->deleteAllForUser($userId, AuthService::REMEMBER_TOKEN_TYPE);
            }

            $this->auditLogs->log(
                userId: $actor->id,
                clubId: $updated->clubId,
                action: $nextActive ? 'user.activated' : 'user.deactivated',
                entityType: 'users',
                entityId: $updated->id,
                ipAddress: $ipAddress,
                metadata: [
                    'email' => $updated->email,
                    'role' => $updated->role->value,
                    'is_active' => $nextActive,
                ],
            );

            $this->pdo->commit();

            return $updated;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * @param array<string, mixed> $input
     * @return array{name: string, short_name: string, slug: string, city: string, league: ?string, errors: array<string, string>}
     */
    private function validateClubInput(array $input): array
    {
        $errors = [];

        $name = trim((string) ($input['name'] ?? ''));
        $shortName = trim((string) ($input['short_name'] ?? ''));
        $rawSlug = strtolower(trim((string) ($input['slug'] ?? '')));
        $slug = $rawSlug !== '' ? $rawSlug : $this->slugify($name);
        $city = trim((string) ($input['city'] ?? ''));
        $leagueRaw = trim((string) ($input['league'] ?? ''));
        $league = $leagueRaw !== '' ? $leagueRaw : null;

        if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
            $errors['name'] = 'Club name must be between 2 and 150 characters.';
        }

        if (mb_strlen($shortName) < 2 || mb_strlen($shortName) > 32) {
            $errors['short_name'] = 'Short code must be between 2 and 32 characters.';
        }

        if ($slug === '' || mb_strlen($slug) < 2 || mb_strlen($slug) > 100 || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
            $errors['slug'] = 'Slug must contain lowercase letters, digits, and single hyphens (e.g. pandata-krakow).';
        }

        if (mb_strlen($city) < 2 || mb_strlen($city) > 100) {
            $errors['city'] = 'City must be between 2 and 100 characters.';
        }

        if ($league !== null && mb_strlen($league) > 100) {
            $errors['league'] = 'League name cannot exceed 100 characters.';
        }

        return [
            'name' => $name,
            'short_name' => $shortName,
            'slug' => $slug,
            'city' => $city,
            'league' => $league,
            'errors' => $errors,
        ];
    }

    private function slugify(string $value): string
    {
        $transliterated = strtr($value, [
            'ą' => 'a', 'ć' => 'c', 'ę' => 'e', 'ł' => 'l', 'ń' => 'n', 'ó' => 'o', 'ś' => 's', 'ź' => 'z', 'ż' => 'z',
            'Ą' => 'a', 'Ć' => 'c', 'Ę' => 'e', 'Ł' => 'l', 'Ń' => 'n', 'Ó' => 'o', 'Ś' => 's', 'Ź' => 'z', 'Ż' => 'z',
        ]);

        $lowercased = strtolower($transliterated);
        $replaced = preg_replace('/[^a-z0-9]+/', '-', $lowercased);
        if (!is_string($replaced)) {
            return '';
        }

        return trim($replaced, '-');
    }

    private function generateTemporaryPassword(int $length = 14): string
    {
        $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $lower = 'abcdefghijkmnopqrstuvwxyz';
        $digits = '23456789';
        $symbols = '!@#$%&*?';
        $all = $upper . $lower . $digits . $symbols;

        $chars = [
            $upper[random_int(0, strlen($upper) - 1)],
            $lower[random_int(0, strlen($lower) - 1)],
            $digits[random_int(0, strlen($digits) - 1)],
            $symbols[random_int(0, strlen($symbols) - 1)],
        ];

        $maxIndex = strlen($all) - 1;
        for ($i = count($chars); $i < $length; $i++) {
            $chars[] = $all[random_int(0, $maxIndex)];
        }

        for ($i = count($chars) - 1; $i > 0; $i--) {
            $swapIndex = random_int(0, $i);
            [$chars[$i], $chars[$swapIndex]] = [$chars[$swapIndex], $chars[$i]];
        }

        return implode('', $chars);
    }
}
