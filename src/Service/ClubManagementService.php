<?php

declare(strict_types=1);

namespace App\Service;

use App\Enum\UserRole;
use App\Http\ForbiddenException;
use App\Http\NotFoundException;
use App\Model\Club;
use App\Model\ClubOverview;
use App\Model\User;
use App\Repository\AuditLogRepositoryInterface;
use App\Repository\ClubRepositoryInterface;

final class ClubManagementService
{
    public function __construct(
        private readonly \PDO $pdo,
        private readonly ClubRepositoryInterface $clubs,
        private readonly AuditLogRepositoryInterface $auditLogs,
        private readonly FileUploadService $fileUpload,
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

    private function requireClubAdminContext(User $actor): int
    {
        if ($actor->role !== UserRole::ClubAdmin || $actor->clubId === null) {
            throw new ForbiddenException('Only a Club Admin with an assigned club can manage club settings.');
        }

        return $actor->clubId;
    }
}
