<?php

declare(strict_types=1);

namespace App\Service;

use App\Enum\UserRole;
use App\Http\ForbiddenException;
use App\Http\NotFoundException;
use App\I18n\Translator;
use App\Model\Club;
use App\Model\ClubOverview;
use App\Model\PlayerProfile;
use App\Model\User;
use App\Repository\AuditLogRepositoryInterface;
use App\Repository\ClubRepositoryInterface;
use App\Repository\PlayerProfileRepositoryInterface;
use App\Repository\TokenRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Security\AuthService;

final class ClubManagementService
{
    /** @var array<string, string> */
    public const MANAGED_ROLES = [
        'coach' => 'Coach',
        'analyst' => 'Analyst',
        'player' => 'Player',
    ];

    /** @var array<string, string> */
    public const PLAYER_POSITIONS = [
        'setter' => 'Setter',
        'outside_hitter' => 'Outside Hitter',
        'opposite' => 'Opposite',
        'middle_blocker' => 'Middle Blocker',
        'libero' => 'Libero',
    ];

    /** @var array<string, string> */
    public const DOMINANT_HANDS = [
        'right' => 'Right',
        'left' => 'Left',
        'ambidextrous' => 'Ambidextrous',
    ];

    /** @var array<string, string> */
    public const PLAYER_STATUSES = [
        'active' => 'Active',
        'injured' => 'Injured',
        'inactive' => 'Inactive',
        'suspended' => 'Suspended',
    ];

    /** @var array<string, string> */
    public const SUPPORTED_LOCALES = [
        'en' => 'English (EN)',
        'pl' => 'Polski (PL)',
    ];

    public function __construct(
        private readonly \PDO $pdo,
        private readonly ClubRepositoryInterface $clubs,
        private readonly UserRepositoryInterface $users,
        private readonly PlayerProfileRepositoryInterface $playerProfiles,
        private readonly TokenRepositoryInterface $tokens,
        private readonly AuditLogRepositoryInterface $auditLogs,
        private readonly FileUploadService $fileUpload,
        private readonly ?MailerInterface $mailer = null,
        private readonly ?Translator $translator = null,
    ) {
    }

    /**
     * @return array{club: Club, overview: ?ClubOverview}
     */
    public function getClubProfileData(User $actor): array
    {
        $clubId = $this->requireClubAdminContext($actor);
        $club = $this->clubs->findById($clubId);
        if ($club === null) {
            throw new NotFoundException('Club not found.');
        }

        $overview = $this->clubs->findOverviewById($clubId);

        return [
            'club' => $club,
            'overview' => $overview,
        ];
    }

    /**
     * @return array{
     *     club: Club,
     *     accounts: list<User>,
     *     playerProfiles: array<int, PlayerProfile>,
     *     roleCounts: array{admin: int, coach: int, analyst: int, player: int}
     * }
     */
    public function getClubAccountsData(User $actor): array
    {
        $clubId = $this->requireClubAdminContext($actor);
        $club = $this->clubs->findById($clubId);
        if ($club === null) {
            throw new NotFoundException('Club not found.');
        }

        $accounts = $this->users->findByClubId($clubId);
        $profiles = $this->playerProfiles->findByClubId($clubId);

        $roleCounts = [
            'admin' => 0,
            'coach' => 0,
            'analyst' => 0,
            'player' => 0,
        ];

        foreach ($accounts as $account) {
            $code = $account->role->value;
            if (array_key_exists($code, $roleCounts)) {
                $roleCounts[$code]++;
            }
        }

        return [
            'club' => $club,
            'accounts' => $accounts,
            'playerProfiles' => $profiles,
            'roleCounts' => $roleCounts,
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @param array{name: string, type: string, tmp_name: string, error: int, size: int}|null $logoFile
     */
    public function updateClubProfile(
        User $actor,
        array $input,
        ?array $logoFile = null,
        ?string $ipAddress = null,
    ): Club {
        $clubId = $this->requireClubAdminContext($actor);
        $existing = $this->clubs->findById($clubId);
        if ($existing === null) {
            throw new NotFoundException('Club not found.');
        }

        $name = trim((string) ($input['name'] ?? ''));
        $shortName = trim((string) ($input['short_name'] ?? ''));
        $city = trim((string) ($input['city'] ?? ''));

        $leagueRaw = trim((string) ($input['league'] ?? ''));
        $league = $leagueRaw !== '' ? $leagueRaw : null;

        $currentSeasonRaw = trim((string) ($input['current_season'] ?? ''));
        $currentSeason = $currentSeasonRaw !== '' ? $currentSeasonRaw : null;

        $homeVenueRaw = trim((string) ($input['home_venue'] ?? ''));
        $homeVenue = $homeVenueRaw !== '' ? $homeVenueRaw : null;

        $contactEmailRaw = mb_strtolower(trim((string) ($input['contact_email'] ?? '')));
        $contactEmail = $contactEmailRaw !== '' ? $contactEmailRaw : null;

        $errors = [];

        $nameLen = mb_strlen($name);
        if ($nameLen < 2 || $nameLen > 150) {
            $errors['name'] = 'Club name must be between 2 and 150 characters.';
        }

        $shortNameLen = mb_strlen($shortName);
        if ($shortNameLen < 2 || $shortNameLen > 32) {
            $errors['short_name'] = 'Short code must be between 2 and 32 characters.';
        }

        $cityLen = mb_strlen($city);
        if ($cityLen < 2 || $cityLen > 100) {
            $errors['city'] = 'City must be between 2 and 100 characters.';
        }

        if ($league !== null && mb_strlen($league) > 100) {
            $errors['league'] = 'League name cannot exceed 100 characters.';
        }

        if ($currentSeason !== null) {
            $seasonLen = mb_strlen($currentSeason);
            if ($seasonLen < 2 || $seasonLen > 32 || preg_match('/^[0-9A-Za-z\/\- ]{2,32}$/', $currentSeason) !== 1) {
                $errors['current_season'] = 'Season must be 2–32 characters (e.g. 2025/2026).';
            }
        }

        if ($homeVenue !== null && mb_strlen($homeVenue) > 200) {
            $errors['home_venue'] = 'Home venue cannot exceed 200 characters.';
        }

        if ($contactEmail !== null && (mb_strlen($contactEmail) > 255 || filter_var($contactEmail, FILTER_VALIDATE_EMAIL) === false)) {
            $errors['contact_email'] = 'Provide a valid contact email address.';
        }

        if ($errors !== []) {
            throw new ClubValidationException('Please correct the highlighted fields.', $errors);
        }

        $hasNewLogo = $logoFile !== null && $logoFile['error'] !== UPLOAD_ERR_NO_FILE;
        $newLogoPath = null;
        $oldLogoPath = $existing->logoPath;

        if ($hasNewLogo) {
            try {
                // Pass null so the previous crest is removed only after DB commit.
                $newLogoPath = $this->fileUpload->uploadClubLogo($logoFile, null);
            } catch (FileUploadException $exception) {
                throw new ClubValidationException(
                    $exception->getMessage(),
                    ['logo' => $exception->getMessage()],
                );
            }
        }

        $this->pdo->beginTransaction();

        try {
            $updated = $this->clubs->updateProfile(
                clubId: $clubId,
                name: $name,
                shortName: $shortName,
                city: $city,
                league: $league,
                homeVenue: $homeVenue,
                contactEmail: $contactEmail,
                currentSeason: $currentSeason,
            );
            if ($updated === null) {
                throw new NotFoundException('Club not found.');
            }

            if ($hasNewLogo && $newLogoPath !== null) {
                $updated = $this->clubs->updateLogoPath($clubId, $newLogoPath);
                if ($updated === null) {
                    throw new NotFoundException('Club not found.');
                }
            }

            $this->auditLogs->log(
                userId: $actor->id,
                clubId: $clubId,
                action: 'club.updated',
                entityType: 'clubs',
                entityId: $clubId,
                ipAddress: $ipAddress,
                metadata: [
                    'name' => $updated->name,
                    'short_name' => $updated->shortName,
                    'city' => $updated->city,
                    'league' => $updated->league,
                    'current_season' => $updated->currentSeason,
                    'home_venue' => $updated->homeVenue,
                    'contact_email' => $updated->contactEmail,
                    'logo_updated' => $hasNewLogo,
                ],
            );

            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            if ($newLogoPath !== null) {
                $this->fileUpload->deleteManagedFile($newLogoPath, FileUploadService::CATEGORY_CLUBS);
            }

            throw $exception;
        }

        if ($hasNewLogo && $oldLogoPath !== null && trim($oldLogoPath) !== '' && $oldLogoPath !== $newLogoPath) {
            $this->fileUpload->deleteManagedFile($oldLogoPath, FileUploadService::CATEGORY_CLUBS);
        }

        return $updated;
    }

    public function removeClubLogo(User $actor, ?string $ipAddress = null): Club
    {
        $clubId = $this->requireClubAdminContext($actor);
        $existing = $this->clubs->findById($clubId);
        if ($existing === null) {
            throw new NotFoundException('Club not found.');
        }

        $oldLogoPath = $existing->logoPath;
        if ($oldLogoPath === null || trim($oldLogoPath) === '') {
            return $existing;
        }

        $this->pdo->beginTransaction();

        try {
            $updated = $this->clubs->updateLogoPath($clubId, null);
            if ($updated === null) {
                throw new NotFoundException('Club not found.');
            }

            $this->auditLogs->log(
                userId: $actor->id,
                clubId: $clubId,
                action: 'club.logo_removed',
                entityType: 'clubs',
                entityId: $clubId,
                ipAddress: $ipAddress,
            );

            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }

        $this->fileUpload->deleteManagedFile($oldLogoPath, FileUploadService::CATEGORY_CLUBS);

        return $updated;
    }

    /**
     * @param array<string, mixed> $input
     * @param array{name: string, type: string, tmp_name: string, error: int, size: int}|null $avatarFile
     */
    public function createClubAccount(
        User $actor,
        array $input,
        ?array $avatarFile = null,
        ?string $ipAddress = null,
    ): User {
        $clubId = $this->requireClubAdminContext($actor);
        $validated = $this->validateClubAccountInput($input, requirePassword: true);

        $hasNewAvatar = $avatarFile !== null && $avatarFile['error'] !== UPLOAD_ERR_NO_FILE;
        $newAvatarPath = null;

        if ($hasNewAvatar) {
            try {
                $newAvatarPath = $this->fileUpload->uploadAvatar($avatarFile, null);
            } catch (FileUploadException $exception) {
                throw new ClubValidationException(
                    $exception->getMessage(),
                    ['avatar' => $exception->getMessage()],
                );
            }
        }

        $this->pdo->beginTransaction();

        try {
            $roleId = $this->users->findRoleIdByCode($validated['role']);
            if ($roleId === null) {
                throw new \RuntimeException(sprintf('Role "%s" is not configured in the database.', $validated['role']));
            }

            $passwordHash = password_hash($validated['password'], PASSWORD_BCRYPT);

            $created = $this->users->create(
                roleId: $roleId,
                clubId: $clubId,
                email: $validated['email'],
                passwordHash: $passwordHash,
                firstName: $validated['first_name'],
                lastName: $validated['last_name'],
                preferredLocale: $validated['preferred_locale'],
                createdBy: $actor->id,
                avatarPath: $newAvatarPath,
            );

            if ($validated['role'] === 'player' && $validated['profile'] !== null) {
                $profile = $validated['profile'];
                $this->playerProfiles->upsert(
                    userId: $created->id,
                    jerseyNumber: $profile['jersey_number'],
                    position: $profile['position'],
                    heightCm: $profile['height_cm'],
                    reachAttackCm: $profile['reach_attack_cm'],
                    reachBlockCm: $profile['reach_block_cm'],
                    dominantHand: $profile['dominant_hand'],
                    birthDate: $profile['birth_date'],
                    status: $profile['status'],
                );
            }

            $inviteSelector = bin2hex(random_bytes(16));
            $inviteValidator = bin2hex(random_bytes(32));
            $inviteTokenHash = hash('sha256', $inviteValidator);
            $inviteExpiresAt = (new \DateTimeImmutable())->modify('+7 days');

            $this->tokens->create(
                userId: $created->id,
                tokenType: PasswordResetService::INVITE_TOKEN_TYPE,
                selector: $inviteSelector,
                tokenHash: $inviteTokenHash,
                expiresAt: $inviteExpiresAt,
            );

            $this->auditLogs->log(
                userId: $actor->id,
                clubId: $clubId,
                action: 'club_account.created',
                entityType: 'users',
                entityId: $created->id,
                ipAddress: $ipAddress,
                metadata: [
                    'email' => $created->email,
                    'role' => $validated['role'],
                    'avatar_uploaded' => $hasNewAvatar,
                ],
            );

            $this->pdo->commit();

            if ($this->mailer !== null) {
                $club = $this->clubs->findById($clubId);
                $inviteUrl = $this->mailer->buildAppUrl(
                    '/reset-password?selector=' . $inviteSelector . '&token=' . $inviteValidator
                );
                $roleLabel = $this->translator !== null
                    ? $this->translator->withLocale($created->preferredLocale)->roleLabel($created->role)
                    : $created->role->label();
                $sent = $this->mailer->sendInviteEmail(
                    recipientEmail: $created->email,
                    recipientName: $created->fullName() !== '' ? $created->fullName() : $created->email,
                    clubName: $club?->name ?? 'PanData Volley',
                    roleLabel: $roleLabel,
                    resetUrl: $inviteUrl,
                    expiresAt: $inviteExpiresAt,
                    locale: $created->preferredLocale,
                );
                if (!$sent) {
                    error_log(sprintf('ClubManagementService failed to send invite email to user_id=%d', $created->id));
                }
            }

            return $created;
        } catch (\PDOException $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            if ($newAvatarPath !== null) {
                $this->fileUpload->deleteManagedFile($newAvatarPath, FileUploadService::CATEGORY_AVATARS);
            }

            if ((string) $exception->getCode() === '23505') {
                $message = $exception->getMessage();
                if (str_contains($message, 'users_email_key') || str_contains($message, '(email)')) {
                    throw new ClubValidationException(
                        'An account with this email address already exists.',
                        ['email' => 'An account with this email address already exists.'],
                    );
                }
            }

            throw $exception;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            if ($newAvatarPath !== null) {
                $this->fileUpload->deleteManagedFile($newAvatarPath, FileUploadService::CATEGORY_AVATARS);
            }

            throw $exception;
        }
    }

    /**
     * @param array<string, mixed> $input
     * @param array{name: string, type: string, tmp_name: string, error: int, size: int}|null $avatarFile
     */
    public function updateClubAccount(
        User $actor,
        int $targetUserId,
        array $input,
        ?array $avatarFile = null,
        ?string $ipAddress = null,
    ): User {
        $clubId = $this->requireClubAdminContext($actor);
        $target = $this->users->findById($targetUserId);

        if ($target === null || $target->clubId !== $clubId) {
            throw new NotFoundException('Club account not found.');
        }

        if ($target->role === UserRole::ClubAdmin || $target->role === UserRole::SuperAdmin) {
            throw new ForbiddenException('Club Administrator accounts cannot be edited here.');
        }

        $validated = $this->validateClubAccountInput($input, requirePassword: false);

        $removeAvatar = filter_var($input['remove_avatar'] ?? false, FILTER_VALIDATE_BOOL);
        $hasNewAvatar = $avatarFile !== null && $avatarFile['error'] !== UPLOAD_ERR_NO_FILE;
        $newAvatarPath = null;
        $oldAvatarPath = $target->avatarPath;

        if ($hasNewAvatar) {
            try {
                // Keep previous avatar on disk until DB commit succeeds.
                $newAvatarPath = $this->fileUpload->uploadAvatar($avatarFile, null);
            } catch (FileUploadException $exception) {
                throw new ClubValidationException(
                    $exception->getMessage(),
                    ['avatar' => $exception->getMessage()],
                );
            }
        }

        $updateAvatar = $hasNewAvatar || $removeAvatar;
        $avatarValue = $hasNewAvatar ? $newAvatarPath : null;
        $passwordChanged = $validated['password'] !== '';

        $this->pdo->beginTransaction();

        try {
            $roleId = $this->users->findRoleIdByCode($validated['role']);
            if ($roleId === null) {
                throw new \RuntimeException(sprintf('Role "%s" is not configured in the database.', $validated['role']));
            }

            $updated = $this->users->updateClubMember(
                userId: $target->id,
                clubId: $clubId,
                roleId: $roleId,
                email: $validated['email'],
                firstName: $validated['first_name'],
                lastName: $validated['last_name'],
                preferredLocale: $validated['preferred_locale'],
                avatarPath: $avatarValue,
                updateAvatar: $updateAvatar,
            );
            if ($updated === null) {
                throw new NotFoundException('Club account not found.');
            }

            if ($passwordChanged) {
                $passwordHash = password_hash($validated['password'], PASSWORD_BCRYPT);
                $this->users->updatePassword($target->id, $passwordHash);
                $this->tokens->deleteAllForUser($target->id, AuthService::REMEMBER_TOKEN_TYPE);
            }

            if ($validated['role'] === 'player' && $validated['profile'] !== null) {
                $profile = $validated['profile'];
                $this->playerProfiles->upsert(
                    userId: $target->id,
                    jerseyNumber: $profile['jersey_number'],
                    position: $profile['position'],
                    heightCm: $profile['height_cm'],
                    reachAttackCm: $profile['reach_attack_cm'],
                    reachBlockCm: $profile['reach_block_cm'],
                    dominantHand: $profile['dominant_hand'],
                    birthDate: $profile['birth_date'],
                    status: $profile['status'],
                );
            }

            $this->auditLogs->log(
                userId: $actor->id,
                clubId: $clubId,
                action: 'club_account.updated',
                entityType: 'users',
                entityId: $target->id,
                ipAddress: $ipAddress,
                metadata: [
                    'email' => $updated->email,
                    'role' => $validated['role'],
                    'password_changed' => $passwordChanged,
                    'avatar_updated' => $hasNewAvatar,
                    'avatar_removed' => !$hasNewAvatar && $removeAvatar,
                ],
            );

            $this->pdo->commit();
        } catch (\PDOException $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            if ($newAvatarPath !== null) {
                $this->fileUpload->deleteManagedFile($newAvatarPath, FileUploadService::CATEGORY_AVATARS);
            }

            if ((string) $exception->getCode() === '23505') {
                $message = $exception->getMessage();
                if (str_contains($message, 'users_email_key') || str_contains($message, '(email)')) {
                    throw new ClubValidationException(
                        'An account with this email address already exists.',
                        ['email' => 'An account with this email address already exists.'],
                    );
                }
            }

            throw $exception;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            if ($newAvatarPath !== null) {
                $this->fileUpload->deleteManagedFile($newAvatarPath, FileUploadService::CATEGORY_AVATARS);
            }

            throw $exception;
        }

        if ($updateAvatar && $oldAvatarPath !== null && trim($oldAvatarPath) !== '' && $oldAvatarPath !== $newAvatarPath) {
            $this->fileUpload->deleteManagedFile($oldAvatarPath, FileUploadService::CATEGORY_AVATARS);
        }

        return $updated;
    }

    public function toggleClubAccountActive(User $actor, int $targetUserId, ?string $ipAddress = null): User
    {
        $clubId = $this->requireClubAdminContext($actor);
        $target = $this->users->findById($targetUserId);

        if ($target === null || $target->clubId !== $clubId) {
            throw new NotFoundException('Club account not found.');
        }

        if (
            $target->id === $actor->id
            || $target->role === UserRole::ClubAdmin
            || $target->role === UserRole::SuperAdmin
        ) {
            throw new ForbiddenException('Club Administrator accounts cannot be deactivated here.');
        }

        $nextActive = !$target->isActive;

        $this->pdo->beginTransaction();

        try {
            $updated = $this->users->setActive($target->id, $nextActive);
            if ($updated === null) {
                throw new NotFoundException('Club account not found.');
            }

            if (!$nextActive) {
                $this->tokens->deleteAllForUser($target->id, AuthService::REMEMBER_TOKEN_TYPE);
            }

            $this->auditLogs->log(
                userId: $actor->id,
                clubId: $clubId,
                action: $nextActive ? 'club_account.activated' : 'club_account.deactivated',
                entityType: 'users',
                entityId: $target->id,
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
     * @return array{
     *     first_name: string,
     *     last_name: string,
     *     email: string,
     *     role: string,
     *     preferred_locale: string,
     *     password: string,
     *     profile: array{
     *         jersey_number: ?int,
     *         position: string,
     *         height_cm: ?int,
     *         reach_attack_cm: ?int,
     *         reach_block_cm: ?int,
     *         dominant_hand: string,
     *         birth_date: ?\DateTimeImmutable,
     *         status: string
     *     }|null
     * }
     */
    private function validateClubAccountInput(array $input, bool $requirePassword): array
    {
        $firstName = trim((string) ($input['first_name'] ?? ''));
        $lastName = trim((string) ($input['last_name'] ?? ''));
        $email = mb_strtolower(trim((string) ($input['email'] ?? '')));
        $role = strtolower(trim((string) ($input['role'] ?? '')));
        $preferredLocale = strtolower(trim((string) ($input['preferred_locale'] ?? 'en')));
        if ($preferredLocale === '') {
            $preferredLocale = 'en';
        }
        $password = (string) ($input['password'] ?? '');

        $errors = [];

        $firstLen = mb_strlen($firstName);
        if ($firstLen < 2 || $firstLen > 80) {
            $errors['first_name'] = 'First name must be between 2 and 80 characters.';
        }

        $lastLen = mb_strlen($lastName);
        if ($lastLen < 2 || $lastLen > 80) {
            $errors['last_name'] = 'Last name must be between 2 and 80 characters.';
        }

        if ($email === '' || mb_strlen($email) > 255 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Provide a valid email address.';
        }

        if (!array_key_exists($role, self::MANAGED_ROLES)) {
            $errors['role'] = 'Role must be Coach, Analyst, or Player.';
        }

        if (!array_key_exists($preferredLocale, self::SUPPORTED_LOCALES)) {
            $errors['preferred_locale'] = 'Preferred language must be English (en) or Polish (pl).';
        }

        if ($requirePassword || $password !== '') {
            if (strlen($password) < 8 || strlen($password) > 128) {
                $errors['password'] = 'Password must be between 8 and 128 characters.';
            } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
                $errors['password'] = 'Password must contain at least one letter and one number.';
            }
        }

        $profileData = null;
        if ($role === 'player') {
            $position = strtolower(trim((string) ($input['position'] ?? '')));
            if (!array_key_exists($position, self::PLAYER_POSITIONS)) {
                $errors['position'] = 'Select a valid playing position.';
            }

            $jerseyNumber = $this->parseOptionalIntInRange($input['jersey_number'] ?? '', 1, 99, 'jersey_number', 'Jersey number', $errors);
            $heightCm = $this->parseOptionalIntInRange($input['height_cm'] ?? '', 140, 235, 'height_cm', 'Height (cm)', $errors);
            $reachAttackCm = $this->parseOptionalIntInRange($input['reach_attack_cm'] ?? '', 200, 400, 'reach_attack_cm', 'Attack reach (cm)', $errors);
            $reachBlockCm = $this->parseOptionalIntInRange($input['reach_block_cm'] ?? '', 190, 380, 'reach_block_cm', 'Block reach (cm)', $errors);

            $dominantHand = strtolower(trim((string) ($input['dominant_hand'] ?? 'right')));
            if ($dominantHand === '') {
                $dominantHand = 'right';
            }
            if (!array_key_exists($dominantHand, self::DOMINANT_HANDS)) {
                $errors['dominant_hand'] = 'Select a valid dominant hand.';
            }

            $playerStatus = strtolower(trim((string) ($input['player_status'] ?? 'active')));
            if ($playerStatus === '') {
                $playerStatus = 'active';
            }
            if (!array_key_exists($playerStatus, self::PLAYER_STATUSES)) {
                $errors['player_status'] = 'Select a valid roster status.';
            }

            $birthDate = null;
            $birthDateRaw = trim((string) ($input['birth_date'] ?? ''));
            if ($birthDateRaw !== '') {
                $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $birthDateRaw);
                $parseErrors = \DateTimeImmutable::getLastErrors();
                $hasParseWarnings = is_array($parseErrors) && ($parseErrors['warning_count'] > 0 || $parseErrors['error_count'] > 0);
                if ($parsed === false || $hasParseWarnings || $parsed->format('Y-m-d') !== $birthDateRaw) {
                    $errors['birth_date'] = 'Birth date must use YYYY-MM-DD format.';
                } else {
                    $minDate = new \DateTimeImmutable('1940-01-01');
                    $today = new \DateTimeImmutable('today');
                    if ($parsed < $minDate || $parsed > $today) {
                        $errors['birth_date'] = 'Birth date must be between 1940-01-01 and today.';
                    } else {
                        $birthDate = $parsed;
                    }
                }
            }

            if ($errors === []) {
                $profileData = [
                    'jersey_number' => $jerseyNumber,
                    'position' => $position,
                    'height_cm' => $heightCm,
                    'reach_attack_cm' => $reachAttackCm,
                    'reach_block_cm' => $reachBlockCm,
                    'dominant_hand' => $dominantHand,
                    'birth_date' => $birthDate,
                    'status' => $playerStatus,
                ];
            }
        }

        if ($errors !== []) {
            throw new ClubValidationException('Please correct the highlighted fields.', $errors);
        }

        return [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'role' => $role,
            'preferred_locale' => $preferredLocale,
            'password' => $password,
            'profile' => $profileData,
        ];
    }

    /**
     * @param array<string, string> $errors
     */
    private function parseOptionalIntInRange(
        mixed $raw,
        int $min,
        int $max,
        string $fieldKey,
        string $label,
        array &$errors,
    ): ?int {
        $trimmed = trim((string) $raw);
        if ($trimmed === '') {
            return null;
        }

        $parsed = filter_var($trimmed, FILTER_VALIDATE_INT);
        if ($parsed === false || $parsed < $min || $parsed > $max) {
            $errors[$fieldKey] = sprintf('%s must be a whole number between %d and %d.', $label, $min, $max);
            return null;
        }

        return $parsed;
    }

    private function requireClubAdminContext(User $actor): int
    {
        if ($actor->role !== UserRole::ClubAdmin || $actor->clubId === null) {
            throw new ForbiddenException('Only a Club Admin with an assigned club can manage club settings.');
        }

        return $actor->clubId;
    }
}
