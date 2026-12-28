<?php

declare(strict_types=1);

namespace App\Service;

use App\Http\NotFoundException;
use App\Model\User;
use App\Repository\AuditLogRepositoryInterface;
use App\Repository\TokenRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Security\AuthService;

final class AccountProfileService
{
    public function __construct(
        private readonly \PDO $pdo,
        private readonly UserRepositoryInterface $users,
        private readonly TokenRepositoryInterface $tokens,
        private readonly AuditLogRepositoryInterface $auditLogs,
        private readonly FileUploadService $fileUpload,
    ) {
    }

    /**
     * Updates the authenticated user's own first/last name and optional avatar image.
     *
     * @param array{name: string, type: string, tmp_name: string, error: int, size: int}|null $avatarFile
     */
    public function updateProfile(
        User $actor,
        string $firstName,
        string $lastName,
        ?array $avatarFile = null,
        ?string $ipAddress = null,
    ): User {
        $freshUser = $this->users->findById($actor->id);
        if ($freshUser === null) {
            throw new NotFoundException('Account not found.');
        }

        $trimmedFirst = trim($firstName);
        $trimmedLast = trim($lastName);
        $errors = [];

        $firstLen = mb_strlen($trimmedFirst);
        if ($firstLen < 2 || $firstLen > 80) {
            $errors['first_name'] = 'First name must be between 2 and 80 characters.';
        }

        $lastLen = mb_strlen($trimmedLast);
        if ($lastLen < 2 || $lastLen > 80) {
            $errors['last_name'] = 'Last name must be between 2 and 80 characters.';
        }

        if ($errors !== []) {
            throw new AccountProfileValidationException('Please correct the highlighted fields.', $errors);
        }

        $hasNewAvatar = $avatarFile !== null && $avatarFile['error'] !== UPLOAD_ERR_NO_FILE;
        $newAvatarPath = null;
        $oldAvatarPath = $freshUser->avatarPath;

        if ($hasNewAvatar) {
            try {
                // Pass null so the previous avatar is removed only after DB commit.
                $newAvatarPath = $this->fileUpload->uploadAvatar($avatarFile, null);
            } catch (FileUploadException $exception) {
                throw new AccountProfileValidationException(
                    $exception->getMessage(),
                    ['avatar' => $exception->getMessage()],
                );
            }
        }

        $this->pdo->beginTransaction();

        try {
            $updated = $this->users->updateProfile(
                userId: $freshUser->id,
                firstName: $trimmedFirst,
                lastName: $trimmedLast,
                avatarPath: $newAvatarPath,
                updateAvatar: $hasNewAvatar,
            );
            if ($updated === null) {
                throw new NotFoundException('Account not found.');
            }

            $this->auditLogs->log(
                userId: $freshUser->id,
                clubId: $freshUser->clubId,
                action: 'account.profile_updated',
                entityType: 'users',
                entityId: $freshUser->id,
                ipAddress: $ipAddress,
                metadata: [
                    'avatar_updated' => $hasNewAvatar,
                ],
            );

            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            if ($newAvatarPath !== null) {
                $this->fileUpload->deleteManagedFile($newAvatarPath, FileUploadService::CATEGORY_AVATARS);
            }

            throw $exception;
        }

        if ($hasNewAvatar && $oldAvatarPath !== null && trim($oldAvatarPath) !== '') {
            $this->fileUpload->deleteManagedFile($oldAvatarPath, FileUploadService::CATEGORY_AVATARS);
        }

        return $updated;
    }

    /**
     * Replaces the authenticated user's own avatar image.
     *
     * @param array{name: string, type: string, tmp_name: string, error: int, size: int}|null $avatarFile
     */
    public function updateAvatar(
        User $actor,
        ?array $avatarFile,
        ?string $ipAddress = null,
    ): User {
        if ($avatarFile === null || $avatarFile['error'] === UPLOAD_ERR_NO_FILE) {
            throw new AccountProfileValidationException(
                'Please choose an image file to upload.',
                ['avatar' => 'Please choose a JPG, PNG, or WebP image file.'],
            );
        }

        $freshUser = $this->users->findById($actor->id);
        if ($freshUser === null) {
            throw new NotFoundException('Account not found.');
        }

        return $this->updateProfile(
            actor: $freshUser,
            firstName: $freshUser->firstName,
            lastName: $freshUser->lastName,
            avatarFile: $avatarFile,
            ipAddress: $ipAddress,
        );
    }

    /**
     * Removes the authenticated user's own avatar image and clears avatar_path.
     */
    public function removeAvatar(User $actor, ?string $ipAddress = null): User
    {
        $freshUser = $this->users->findById($actor->id);
        if ($freshUser === null) {
            throw new NotFoundException('Account not found.');
        }

        $oldAvatarPath = $freshUser->avatarPath;
        if ($oldAvatarPath === null || trim($oldAvatarPath) === '') {
            return $freshUser;
        }

        $this->pdo->beginTransaction();

        try {
            $updated = $this->users->updateProfile(
                userId: $freshUser->id,
                firstName: $freshUser->firstName,
                lastName: $freshUser->lastName,
                avatarPath: null,
                updateAvatar: true,
            );
            if ($updated === null) {
                throw new NotFoundException('Account not found.');
            }

            $this->auditLogs->log(
                userId: $freshUser->id,
                clubId: $freshUser->clubId,
                action: 'account.avatar_removed',
                entityType: 'users',
                entityId: $freshUser->id,
                ipAddress: $ipAddress,
            );

            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }

        $this->fileUpload->deleteManagedFile($oldAvatarPath, FileUploadService::CATEGORY_AVATARS);

        return $updated;
    }

    /**
     * Changes the authenticated user's own password and revokes persistent remember-me tokens.
     */
    public function changePassword(
        User $actor,
        string $currentPassword,
        string $newPassword,
        string $confirmPassword,
        ?string $ipAddress = null,
    ): void {
        $freshUser = $this->users->findById($actor->id);
        if ($freshUser === null) {
            throw new NotFoundException('Account not found.');
        }

        $errors = [];

        if ($currentPassword === '') {
            $errors['current_password'] = 'Current password is required.';
        } elseif (!password_verify($currentPassword, $freshUser->passwordHash)) {
            $errors['current_password'] = 'Current password is incorrect.';
        }

        if (strlen($newPassword) < 8 || strlen($newPassword) > 128) {
            $errors['new_password'] = 'New password must be between 8 and 128 characters.';
        } elseif (!preg_match('/[A-Za-z]/', $newPassword) || !preg_match('/\d/', $newPassword)) {
            $errors['new_password'] = 'New password must contain at least one letter and one number.';
        } elseif ($currentPassword !== '' && hash_equals($currentPassword, $newPassword)) {
            $errors['new_password'] = 'New password must be different from your current password.';
        }

        if ($confirmPassword === '') {
            $errors['confirm_password'] = 'Please confirm your new password.';
        } elseif ($newPassword !== $confirmPassword) {
            $errors['confirm_password'] = 'New password confirmation does not match.';
        }

        if ($errors !== []) {
            throw new AccountProfileValidationException('Please correct the highlighted password fields.', $errors);
        }

        $newHash = password_hash($newPassword, PASSWORD_BCRYPT);

        $this->pdo->beginTransaction();

        try {
            $updated = $this->users->updatePassword($freshUser->id, $newHash);
            if (!$updated) {
                throw new NotFoundException('Account not found.');
            }

            $this->tokens->deleteAllForUser($freshUser->id, AuthService::REMEMBER_TOKEN_TYPE);

            $this->auditLogs->log(
                userId: $freshUser->id,
                clubId: $freshUser->clubId,
                action: 'account.password_changed',
                entityType: 'users',
                entityId: $freshUser->id,
                ipAddress: $ipAddress,
            );

            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }
}
