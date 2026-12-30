<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\User;

interface UserRepositoryInterface
{
    public function findById(int $id): ?User;

    public function findByEmail(string $email): ?User;

    public function updateLastLoginAt(int $userId): void;

    public function updatePasswordHash(int $userId, string $passwordHash): void;

    public function updateProfile(
        int $userId,
        string $firstName,
        string $lastName,
        ?string $avatarPath = null,
        bool $updateAvatar = false,
    ): ?User;

    public function updatePassword(int $userId, string $passwordHash): bool;

    public function updatePreferredLocale(int $userId, string $locale): void;

    public function findRoleIdByCode(string $roleCode): ?int;

    public function create(
        int $roleId,
        ?int $clubId,
        string $email,
        string $passwordHash,
        string $firstName,
        string $lastName,
        string $preferredLocale,
        ?int $createdBy,
        ?string $avatarPath = null,
    ): User;

    public function updateClubMember(
        int $userId,
        int $clubId,
        int $roleId,
        string $email,
        string $firstName,
        string $lastName,
        string $preferredLocale,
        ?string $avatarPath = null,
        bool $updateAvatar = false,
    ): ?User;

    /**
     * @return list<User>
     */
    public function findFiltered(
        ?string $search = null,
        ?string $roleCode = null,
        ?int $clubId = null,
        bool $onlyGlobal = false,
        ?bool $isActive = null,
    ): array;

    /**
     * @return list<User>
     */
    public function findByClubId(int $clubId): array;

    public function setActive(int $userId, bool $isActive): ?User;

    /**
     * @return array<string, int>
     */
    public function countByRole(): array;
}
