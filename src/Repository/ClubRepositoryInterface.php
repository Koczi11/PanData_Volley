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
    ): Club;

    public function update(
        int $clubId,
        string $name,
        string $shortName,
        string $slug,
        string $city,
        ?string $league,
    ): ?Club;

    public function setActive(int $clubId, bool $isActive): ?Club;
}
