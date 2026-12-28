<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Club;
use App\Model\ClubOverview;
use App\Model\PlatformSummary;

interface ClubRepositoryInterface
{
    public function getPlatformSummary(): PlatformSummary;

    /**
     * @return list<ClubOverview>
     */
    public function findOverviewList(?string $search = null, ?bool $isActive = null): array;

    public function findOverviewById(int $clubId): ?ClubOverview;

    public function findById(int $clubId): ?Club;

    public function findBySlug(string $slug): ?Club;

    /**
     * @return list<Club>
     */
    public function findAllSimple(): array;

    public function create(
        string $name,
        string $shortName,
        string $slug,
        string $city,
        ?string $league,
        ?int $createdBy,
        ?string $homeVenue = null,
        ?string $contactEmail = null,
        ?string $currentSeason = null,
    ): Club;

    public function update(
        int $clubId,
        string $name,
        string $shortName,
        string $slug,
        string $city,
        ?string $league,
    ): ?Club;

    public function updateProfile(
        int $clubId,
        string $name,
        string $shortName,
        string $city,
        ?string $league,
        ?string $homeVenue,
        ?string $contactEmail,
        ?string $currentSeason,
    ): ?Club;

    public function updateLogoPath(int $clubId, ?string $logoPath): ?Club;

    public function setActive(int $clubId, bool $isActive): ?Club;
}
