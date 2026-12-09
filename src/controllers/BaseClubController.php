<?php

declare(strict_types=1);

namespace App\Controller;

use App\Enum\UserRole;
use App\Http\BadRequestException;
use App\Http\ForbiddenException;
use App\Http\NotFoundException;
use App\Http\Request;
use App\Model\MatchEntity;
use App\Model\User;
use App\Repository\MatchRepositoryInterface;
use App\Repository\MatchVideoRepositoryInterface;
use App\Security\AccessGuard;
use App\Security\CsrfTokenManager;
use App\Security\SessionManager;
use App\Service\MatchManagementService;
use App\Service\MatchValidationException;
use App\Service\MatchVideoService;
use App\Service\MatchVideoValidationException;
use App\Service\PdfReportService;
use App\Service\RallyAnalysisService;
use App\Service\YouTubeService;

abstract class BaseClubController extends BaseRoleController
{
    private const ALLOWED_MATCH_STATUSES = ['all', 'scheduled', 'live', 'finished', 'cancelled'];

    public function __construct(
        AccessGuard $guard,
        CsrfTokenManager $csrf,
        protected readonly SessionManager $session,
        protected readonly Request $request,
        protected readonly MatchRepositoryInterface $matches,
        protected readonly MatchVideoRepositoryInterface $matchVideos,
        protected readonly MatchVideoService $matchVideoService,
        protected readonly YouTubeService $youtubeService,
        protected readonly RallyAnalysisService $rallyAnalysisService,
        protected readonly PdfReportService $pdfReportService,
        protected readonly MatchManagementService $matchManagementService,
    ) {
        parent::__construct($guard, $csrf);
    }

    public function matches(): void
    {
        $user = $this->requireClubUser();
        $this->renderMatchesListPage($user);
    }

    public function createMatch(): void
    {
        $user = $this->requireClubUser();
        if (!$this->canManageMatches()) {
            throw new ForbiddenException('Only club staff can create matches.');
        }

        $submittedToken = $this->request->header('x-csrf-token') ?? $this->request->postString('_csrf_token');
        $this->csrf->assertValid($submittedToken, 'match_create');

        $input = [
            'opponent_name' => $this->request->postString('opponent_name'),
            'competition' => $this->request->postString('competition'),
            'season' => $this->request->postString('season'),
            'match_date' => $this->request->postString('match_date'),
            'location' => $this->request->postString('location'),
            'is_home' => $this->request->postString('is_home', 'home'),
            'status' => $this->request->postString('status', 'scheduled'),
            'notes' => $this->request->postString('notes'),
            'youtube_url' => $this->request->postString('youtube_url'),
            'video_title' => $this->request->postString('video_title'),
            'camera_angle' => $this->request->postString('camera_angle', 'main'),
        ];

        try {
            $match = $this->matchManagementService->createMatch($input, $user, $this->request->clientIp);
        } catch (MatchValidationException $exception) {
            if ($this->request->expectsJson()) {
                $this->json([
                    'error' => [
                        'status' => 422,
                        'code' => 'VALIDATION_ERROR',
                        'message' => $exception->getMessage(),
                        'errors' => $exception->errors,
                    ],
                ], 422);
                return;
            }

            $this->renderMatchesListPage(
                user: $user,
                formErrors: $exception->errors,
                formValues: $input,
                errorMessage: $exception->getMessage(),
                openCreateForm: true,
                statusCode: 422,
            );
            return;
        }

        $this->session->flash(
            'club_matches_flash_success',
            sprintf('Match vs %s was created.', $match->opponentName)
        );
        $this->redirect(sprintf('%s/matches/%d', $this->routePrefix(), $match->id), 303);
    }

    public function deleteMatch(int $id): void
    {
        $user = $this->requireClubUser();
        if (!$this->canManageMatches()) {
            throw new ForbiddenException('Only club staff can delete matches.');
        }

        $submittedToken = $this->request->header('x-csrf-token') ?? $this->request->postString('_csrf_token');
        $this->csrf->assertValid($submittedToken, 'match_delete');

        $removed = $this->matchManagementService->deleteMatch($id, $user, $this->request->clientIp);

        $this->session->flash(
            'club_matches_flash_success',
            sprintf('Match vs %s was deleted.', $removed->opponentName)
        );
        $this->redirect($this->routePrefix() . '/matches', 303);
    }

    public function matchShow(int $id): void
    {
        $user = $this->requireClubUser();
        $this->renderMatchDetailPage($user, $id);
    }

    public function addMatchVideo(int $id): void
    {
        $user = $this->requireClubUser();
        if (!$this->canManageVideos()) {
            throw new ForbiddenException('Only club staff can link match videos.');
        }

        $submittedToken = $this->request->header('x-csrf-token') ?? $this->request->postString('_csrf_token');
        $this->csrf->assertValid($submittedToken, 'match_video_add');

        $input = [
            'title' => $this->request->postString('title'),
            'camera_angle' => $this->request->postString('camera_angle', 'main'),
            'youtube_url' => $this->request->postString('youtube_url'),
            'duration_seconds' => $this->request->postString('duration_seconds'),
        ];

        try {
            $video = $this->matchVideoService->addVideo($id, $input, $user, $this->request->clientIp);
        } catch (MatchVideoValidationException $exception) {
            if ($this->request->expectsJson()) {
                $this->json([
                    'error' => [
                        'status' => 422,
                        'code' => 'VALIDATION_ERROR',
                        'message' => $exception->getMessage(),
                        'errors' => $exception->errors,
                    ],
                ], 422);
                return;
            }

            $this->renderMatchDetailPage(
                user: $user,
                matchId: $id,
                formErrors: $exception->errors,
                formValues: $input,
                errorMessage: $exception->getMessage(),
                statusCode: 422,
            );
            return;
        }

        $this->session->flash(
            'club_matches_flash_success',
            sprintf('YouTube recording "%s" was linked to the match.', $video->title)
        );
        $this->redirect(sprintf('%s/matches/%d?video=%d', $this->routePrefix(), $id, $video->id), 303);
    }

    public function deleteMatchVideo(int $id, int $videoId): void
    {
        $user = $this->requireClubUser();
        if (!$this->canManageVideos()) {
            throw new ForbiddenException('Only club staff can remove match videos.');
        }

        $submittedToken = $this->request->header('x-csrf-token') ?? $this->request->postString('_csrf_token');
        $this->csrf->assertValid($submittedToken, 'match_video_delete');

        $removed = $this->matchVideoService->removeVideo($id, $videoId, $user, $this->request->clientIp);

        $this->session->flash(
            'club_matches_flash_success',
            sprintf('YouTube recording "%s" was removed from the match.', $removed->title)
        );
        $this->redirect(sprintf('%s/matches/%d', $this->routePrefix(), $id), 303);
    }

    public function analytics(): void
    {
        $user = $this->requireClubUser();
        assert($user->clubId !== null);

        $filters = $this->parseMatchFilters();
        $matchSummaries = $this->matches->findByClubFiltered(
            clubId: $user->clubId,
            search: $filters['search'] !== '' ? $filters['search'] : null,
            season: $filters['season'] !== '' ? $filters['season'] : null,
            status: $filters['status'] !== 'all' ? $filters['status'] : null,
        );
        $seasons = $this->matches->findDistinctSeasonsByClub($user->clubId);
        $meta = $this->analyticsPageMeta();

        $this->renderClubPage(
            user: $user,
            template: 'shared/analytics-hub',
            pageTitle: $meta['pageTitle'],
            activeNav: 'analytics',
            sectionTitle: $meta['sectionTitle'],
            sectionDescription: $meta['sectionDescription'],
            extraVariables: [
                'matchSummaries' => $matchSummaries,
                'seasons' => $seasons,
                'filterQuery' => $filters['search'],
                'filterSeason' => $filters['season'],
                'filterStatus' => $filters['status'],
                'routePrefix' => $this->routePrefix(),
                'canCreateAnalysis' => $this->canCreateAnalysis(),
                'canManageVideos' => $this->canManageVideos(),
            ],
        );
    }

    public function analyticsStudio(int $id): void
    {
        $user = $this->requireClubUser();
        if (!$this->canCreateAnalysis()) {
            throw new ForbiddenException('Only club staff can access the Analysis Studio.');
        }

        $studioState = $this->rallyAnalysisService->getStudioState($id, $user);
        /** @var array<string, mixed> $matchArr */
        $matchArr = $studioState['match'];
        $opponentName = (string) ($matchArr['opponentName'] ?? 'Opponent');

        $this->renderClubPage(
            user: $user,
            template: 'shared/analysis-studio',
            pageTitle: sprintf('PanData Volley - Analysis Studio vs %s', $opponentName),
            activeNav: 'analytics',
            sectionTitle: sprintf('Guided Rally Studio — vs %s', $opponentName),
            sectionDescription: 'Synchronize YouTube playback with sequential volleyball rally coding, rotation tracking, and live PostgreSQL telemetry.',
            extraVariables: [
                'stylesheets' => ['/css/app-shell.css', '/css/matches.css', '/css/analysis-studio.css'],
                'scripts' => ['/js/app-nav.js', '/js/analysis-studio.js'],
                'routePrefix' => $this->routePrefix(),
                'studioState' => $studioState,
                'studioCsrfToken' => $this->csrf->getToken('analysis_studio'),
            ],
        );
    }

    public function analyticsReport(int $id): void
    {
        $user = $this->requireClubUser();
        $reportData = $this->rallyAnalysisService->getMatchReportData($id, $user);

        /** @var MatchEntity $match */
        $match = $reportData['match'];
        $isPlayerView = $user->role === UserRole::Player;

        $this->renderClubPage(
            user: $user,
            template: $isPlayerView ? 'player/analysis-report' : 'shared/analysis-report',
            pageTitle: $isPlayerView
                ? sprintf('PanData Volley - Player Card vs %s', $match->opponentName)
                : sprintf('PanData Volley - Match Report vs %s', $match->opponentName),
            activeNav: 'analytics',
            sectionTitle: $isPlayerView
                ? sprintf('Personal Player Card — vs %s', $match->opponentName)
                : sprintf('Match Telemetry Report — vs %s', $match->opponentName),
            sectionDescription: sprintf(
                '%s · %s · %s',
                $match->competition,
                $match->season,
                $match->matchDate->format('Y-m-d H:i')
            ),
            extraVariables: [
                'stylesheets' => ['/css/app-shell.css', '/css/matches.css', '/css/analysis-studio.css'],
                'scripts' => ['/js/app-nav.js', '/js/analysis-report.js'],
                'routePrefix' => $this->routePrefix(),
                'canCreateAnalysis' => $this->canCreateAnalysis(),
                'reportData' => $reportData,
                'currentUser' => $user,
            ],
        );
    }

    public function analyticsReportPdf(int $id): void
    {
        $user = $this->requireClubUser();
        $reportData = $this->rallyAnalysisService->getMatchReportData($id, $user);

        /** @var MatchEntity $match */
        $match = $reportData['match'];
        $clubName = (string) ($user->clubName ?? 'PanData Volley');

        $isPlayerView = $user->role === UserRole::Player;
        $pdfBinary = $isPlayerView
            ? $this->pdfReportService->renderPlayerCardPdf($reportData, $clubName)
            : $this->pdfReportService->renderMatchReportPdf($reportData, $clubName);

        $safeOpponent = preg_replace('/[^a-zA-Z0-9_-]+/', '-', $match->opponentName) ?? 'match';
        $safeOpponent = trim($safeOpponent, '-') !== '' ? trim($safeOpponent, '-') : 'match';
        $filename = $isPlayerView
            ? sprintf('player-card-match-%d-%s.pdf', $match->id, strtolower($safeOpponent))
            : sprintf('match-report-%d-%s.pdf', $match->id, strtolower($safeOpponent));

        http_response_code(200);
        if (!headers_sent()) {
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($pdfBinary));
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('X-Content-Type-Options: nosniff');
        }

        echo $pdfBinary;
    }

    protected function canManageMatches(): bool
    {
        return $this->requiredRole() !== UserRole::Player;
    }

    protected function canManageVideos(): bool
    {
        return $this->requiredRole() !== UserRole::Player;
    }

    protected function canCreateAnalysis(): bool
    {
        return $this->requiredRole() !== UserRole::Player;
    }

    protected function routePrefix(): string
    {
        return $this->requiredRole()->homePath();
    }

    protected function requireClubUser(): User
    {
        $user = $this->guard->requireRoles($this->requiredRole());
        if ($user->clubId === null) {
            throw new ForbiddenException('Club context is required to access this workspace.');
        }

        return $user;
    }

    /**
     * @return array{pageTitle: string, sectionTitle: string, sectionDescription: string}
     */
    protected function matchesPageMeta(): array
    {
        return [
            'pageTitle' => 'PanData Volley - Club Matches',
            'sectionTitle' => 'Club Matches & Video Library',
            'sectionDescription' => 'Browse club fixtures, filter by season or status, and watch linked YouTube Unlisted recordings.',
        ];
    }

    /**
     * @return array{pageTitle: string, sectionTitle: string, sectionDescription: string}
     */
    protected function analyticsPageMeta(): array
    {
        return [
            'pageTitle' => 'PanData Volley - Match Analytics',
            'sectionTitle' => 'Match Analytics Hub',
            'sectionDescription' => 'Select a club match to inspect rally reports or launch the guided video analysis studio.',
        ];
    }

    /**
     * @return array{search: string, season: string, status: string}
     */
    private function parseMatchFilters(): array
    {
        $search = trim((string) ($this->request->queryString('q', '') ?? ''));
        $season = trim((string) ($this->request->queryString('season', '') ?? ''));
        $status = strtolower(trim((string) ($this->request->queryString('status', 'all') ?? 'all')));
        if ($status === '') {
            $status = 'all';
        }

        if (!in_array($status, self::ALLOWED_MATCH_STATUSES, true)) {
            throw new BadRequestException('Query parameter "status" must be all, scheduled, live, finished, or cancelled.');
        }

        return [
            'search' => $search,
            'season' => $season,
            'status' => $status,
        ];
    }

    /**
     * @param array<string, string> $formErrors
     * @param array<string, string> $formValues
     */
    private function renderMatchDetailPage(
        User $user,
        int $matchId,
        array $formErrors = [],
        array $formValues = [],
        ?string $errorMessage = null,
        int $statusCode = 200,
    ): void {
        assert($user->clubId !== null);

        $match = $this->matches->findByIdForClub($matchId, $user->clubId);
        if ($match === null) {
            throw new NotFoundException('Match not found.');
        }

        $sets = $this->matches->findSetsByMatchId($match->id);
        $videos = $this->matchVideos->findByMatchId($match->id);
        $selectedVideoId = $this->request->queryInt('video', null, 1);

        $activeVideo = $videos[0] ?? null;
        if ($selectedVideoId !== null) {
            foreach ($videos as $candidate) {
                if ($candidate->id === $selectedVideoId) {
                    $activeVideo = $candidate;
                    break;
                }
            }
        }

        $activeEmbedUrl = $activeVideo !== null
            ? $this->youtubeService->buildEmbedUrl($activeVideo->youtubeVideoId)
            : null;

        $flashSuccess = $this->session->consumeFlash('club_matches_flash_success');
        $flashError = $errorMessage ?? $this->session->consumeFlash('club_matches_flash_error');

        $this->renderClubPage(
            user: $user,
            template: 'shared/match-video',
            pageTitle: sprintf('PanData Volley - vs %s', $match->opponentName),
            activeNav: 'matches',
            sectionTitle: sprintf('vs %s', $match->opponentName),
            sectionDescription: sprintf(
                '%s · %s · %s',
                $match->competition,
                $match->season,
                $match->matchDate->format('Y-m-d H:i')
            ),
            extraVariables: [
                'match' => $match,
                'sets' => $sets,
                'videos' => $videos,
                'activeVideo' => $activeVideo,
                'activeEmbedUrl' => $activeEmbedUrl,
                'routePrefix' => $this->routePrefix(),
                'canManageMatches' => $this->canManageMatches(),
                'canManageVideos' => $this->canManageVideos(),
                'canCreateAnalysis' => $this->canCreateAnalysis(),
                'cameraAngles' => MatchVideoService::ALLOWED_CAMERA_ANGLES,
                'formErrors' => $formErrors,
                'formValues' => $formValues,
                'flashSuccess' => is_string($flashSuccess) ? $flashSuccess : null,
                'flashError' => is_string($flashError) ? $flashError : null,
                'addVideoCsrfToken' => $this->csrf->getToken('match_video_add'),
                'deleteVideoCsrfToken' => $this->csrf->getToken('match_video_delete'),
                'deleteMatchCsrfToken' => $this->canManageMatches() ? $this->csrf->getToken('match_delete') : '',
            ],
            statusCode: $statusCode,
        );
    }

    /**
     * @param array<string, string> $formErrors
     * @param array<string, string> $formValues
     */
    private function renderMatchesListPage(
        User $user,
        array $formErrors = [],
        array $formValues = [],
        ?string $errorMessage = null,
        bool $openCreateForm = false,
        int $statusCode = 200,
    ): void {
        assert($user->clubId !== null);

        $filters = $this->parseMatchFilters();
        $matchSummaries = $this->matches->findByClubFiltered(
            clubId: $user->clubId,
            search: $filters['search'] !== '' ? $filters['search'] : null,
            season: $filters['season'] !== '' ? $filters['season'] : null,
            status: $filters['status'] !== 'all' ? $filters['status'] : null,
        );
        $seasons = $this->matches->findDistinctSeasonsByClub($user->clubId);
        $meta = $this->matchesPageMeta();
        $canManageMatches = $this->canManageMatches();

        $flashSuccess = $this->session->consumeFlash('club_matches_flash_success');
        $flashError = $errorMessage ?? $this->session->consumeFlash('club_matches_flash_error');

        $this->renderClubPage(
            user: $user,
            template: 'shared/matches-list',
            pageTitle: $meta['pageTitle'],
            activeNav: 'matches',
            sectionTitle: $meta['sectionTitle'],
            sectionDescription: $meta['sectionDescription'],
            extraVariables: [
                'matchSummaries' => $matchSummaries,
                'seasons' => $seasons,
                'filterQuery' => $filters['search'],
                'filterSeason' => $filters['season'],
                'filterStatus' => $filters['status'],
                'routePrefix' => $this->routePrefix(),
                'canManageMatches' => $canManageMatches,
                'canManageVideos' => $this->canManageVideos(),
                'canCreateAnalysis' => $this->canCreateAnalysis(),
                'createMatchCsrfToken' => $canManageMatches ? $this->csrf->getToken('match_create') : '',
                'deleteMatchCsrfToken' => $canManageMatches ? $this->csrf->getToken('match_delete') : '',
                'cameraAngles' => MatchVideoService::ALLOWED_CAMERA_ANGLES,
                'matchStatuses' => MatchManagementService::ALLOWED_STATUSES,
                'formErrors' => $formErrors,
                'formValues' => $formValues,
                'openCreateForm' => $openCreateForm,
                'flashSuccess' => is_string($flashSuccess) ? $flashSuccess : null,
                'flashError' => is_string($flashError) ? $flashError : null,
            ],
            statusCode: $statusCode,
        );
    }

    /**
     * @param array<string, mixed> $extraVariables
     */
    private function renderClubPage(
        User $user,
        string $template,
        string $pageTitle,
        string $activeNav,
        string $sectionTitle,
        string $sectionDescription,
        array $extraVariables = [],
        int $statusCode = 200,
    ): void {
        $role = $this->requiredRole();

        $this->render($template, array_merge([
            'pageTitle' => $pageTitle,
            'pageLang' => 'en',
            'useAppNavbar' => true,
            'stylesheets' => ['/css/app-shell.css', '/css/matches.css?v=2'],
            'scripts' => ['/js/app-nav.js', '/js/matches.js?v=2'],
            'brandHref' => $role->homePath(),
            'consoleLabel' => $this->consoleLabel(),
            'navAriaLabel' => $this->navAriaLabel(),
            'navItems' => $this->navigationItems(),
            'activeNav' => $activeNav,
            'userEmail' => $user->email,
            'userFullName' => $user->fullName(),
            'userRoleLabel' => $user->role->label(),
            'clubName' => $user->clubName,
            'logoutCsrfToken' => $this->csrf->getToken('logout'),
            'sectionTitle' => $sectionTitle,
            'sectionDescription' => $sectionDescription,
        ], $extraVariables), $statusCode);
    }
}
