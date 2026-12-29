<?php

declare(strict_types=1);

namespace App\Controller;

use App\Enum\UserRole;
use App\Http\BadRequestException;
use App\Http\ForbiddenException;
use App\Http\Request;
use App\Model\MatchSummary;
use App\Repository\MatchRepositoryInterface;
use App\Repository\MatchVideoRepositoryInterface;
use App\Security\AccessGuard;

final class MatchApiController extends AppController
{
    private const ALLOWED_MATCH_STATUSES = ['all', 'scheduled', 'live', 'finished', 'cancelled'];

    public function __construct(
        private readonly AccessGuard $guard,
        private readonly Request $request,
        private readonly MatchRepositoryInterface $matches,
        private readonly MatchVideoRepositoryInterface $matchVideos,
    ) {
    }

    public function index(): void
    {
        $user = $this->guard->requireAuthenticated(false);
        if (!$user->role->isClubScoped() || $user->clubId === null) {
            throw new ForbiddenException('Club workspace context is required to query club matches.');
        }

        $search = trim((string) ($this->request->queryString('q', '') ?? ''));
        $season = trim((string) ($this->request->queryString('season', '') ?? ''));
        $status = strtolower(trim((string) ($this->request->queryString('status', 'all') ?? 'all')));
        if ($status === '') {
            $status = 'all';
        }

        if (!in_array($status, self::ALLOWED_MATCH_STATUSES, true)) {
            throw new BadRequestException('Query parameter "status" must be all, scheduled, live, finished, or cancelled.');
        }

        $summaries = $this->matches->findByClubFiltered(
            clubId: $user->clubId,
            search: $search !== '' ? $search : null,
            season: $season !== '' ? $season : null,
            status: $status !== 'all' ? $status : null,
        );
        $seasons = $this->matches->findDistinctSeasonsByClub($user->clubId);

        $routePrefix = $user->role->homePath();
        $canManageMatches = $user->role !== UserRole::Player;
        $canManageVideos = $user->role !== UserRole::Player;
        $canCreateAnalysis = $user->role !== UserRole::Player;

        $matchIds = array_map(
            static fn (MatchSummary $summary): int => $summary->match->id,
            $summaries,
        );
        $primaryVideos = $this->matchVideos->findPrimaryByMatchIds($matchIds);

        $serializedMatches = array_map(
            static function (MatchSummary $summary) use ($routePrefix, $canCreateAnalysis, $primaryVideos): array {
                $matchId = $summary->match->id;
                $primaryVideo = $primaryVideos[$matchId] ?? null;

                return array_merge($summary->toArray(), [
                    'selectUrl' => sprintf('%s/matches?match=%d', $routePrefix, $matchId),
                    'matchUrl' => sprintf('%s/matches/%d', $routePrefix, $matchId),
                    'reportUrl' => sprintf('%s/analytics/%d/report', $routePrefix, $matchId),
                    'studioUrl' => $canCreateAnalysis ? sprintf('%s/analytics/%d/studio', $routePrefix, $matchId) : null,
                    'matchDateInput' => $summary->match->matchDate->format('Y-m-d\TH:i'),
                    'matchDateDay' => $summary->match->matchDate->format('Y-m-d'),
                    'youtubeUrl' => $primaryVideo?->youtubeUrl ?? '',
                    'videoTitle' => $primaryVideo?->title ?? '',
                ]);
            },
            $summaries,
        );

        $this->json([
            'ok' => true,
            'clubName' => $user->clubName ?? 'Club',
            'routePrefix' => $routePrefix,
            'canManageMatches' => $canManageMatches,
            'canManageVideos' => $canManageVideos,
            'canCreateAnalysis' => $canCreateAnalysis,
            'filters' => [
                'q' => $search,
                'season' => $season,
                'status' => $status,
            ],
            'seasons' => $seasons,
            'count' => count($serializedMatches),
            'matches' => $serializedMatches,
        ]);
    }
}
