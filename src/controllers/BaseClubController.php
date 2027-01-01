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
use App\Repository\PlayerDirectoryRepositoryInterface;
use App\Security\AccessGuard;
use App\Security\CsrfTokenManager;
use App\Security\SessionManager;
use App\Service\AccountProfileService;
use App\Service\ClubDashboardService;
use App\Service\MatchManagementService;
use App\Service\MatchValidationException;
use App\Service\MatchVideoService;
use App\Service\MatchVideoValidationException;
use App\Service\PdfReportService;
use App\Service\RallyAnalysisService;
use App\Service\ScheduleService;
use App\Service\ScheduleValidationException;
use App\Service\YouTubeService;

abstract class BaseClubController extends BaseRoleController
{
    private const ALLOWED_MATCH_STATUSES = ['all', 'scheduled', 'live', 'finished', 'cancelled'];
    private const ALLOWED_PLAYER_POSITIONS = ['all', 'setter', 'outside_hitter', 'opposite', 'middle_blocker', 'libero'];
    private const ALLOWED_PLAYER_STATUSES = ['all', 'active', 'injured', 'inactive', 'suspended'];

    private const PLAYER_POSITION_LABELS = [
        'setter' => 'Setter',
        'outside_hitter' => 'Outside Hitter',
        'opposite' => 'Opposite',
        'middle_blocker' => 'Middle Blocker',
        'libero' => 'Libero',
    ];

    private const PLAYER_STATUS_LABELS = [
        'active' => 'Active',
        'injured' => 'Injured',
        'inactive' => 'Inactive',
        'suspended' => 'Suspended',
    ];

    public function __construct(
        AccessGuard $guard,
        CsrfTokenManager $csrf,
        SessionManager $session,
        Request $request,
        AccountProfileService $accountProfileService,
        protected readonly MatchRepositoryInterface $matches,
        protected readonly MatchVideoRepositoryInterface $matchVideos,
        protected readonly MatchVideoService $matchVideoService,
        protected readonly YouTubeService $youtubeService,
        protected readonly RallyAnalysisService $rallyAnalysisService,
        protected readonly PdfReportService $pdfReportService,
        protected readonly MatchManagementService $matchManagementService,
        protected readonly ScheduleService $scheduleService,
        protected readonly ClubDashboardService $clubDashboardService,
        protected readonly PlayerDirectoryRepositoryInterface $playerDirectory,
    ) {
        parent::__construct($guard, $csrf, $session, $request, $accountProfileService);
    }

    public function schedule(): void
    {
        $user = $this->requireClubUser();
        $view = (string) ($this->request->queryString('view', 'week') ?? 'week');
        $dateParam = $this->request->queryString('date', null);

        $this->renderSchedulePage(
            user: $user,
            view: $view,
            dateParam: $dateParam,
        );
    }

    public function createScheduleEvent(): void
    {
        $user = $this->requireClubUser();
        if (!$this->canEditSchedule()) {
            throw new ForbiddenException('Only club coaches can modify the team schedule.');
        }

        $submittedToken = $this->request->header('x-csrf-token') ?? $this->request->postString('_csrf_token');
        $this->csrf->assertValid($submittedToken, 'schedule_create');

        $returnView = $this->normalizeScheduleReturnView($this->request->postString('return_view', 'week'));
        $returnDate = trim($this->request->postString('return_date', ''));
        $input = $this->parseSchedulePostInput();

        try {
            $created = $this->scheduleService->createEvent($input, $user, $this->request->clientIp);
        } catch (ScheduleValidationException $exception) {
            $this->renderSchedulePage(
                user: $user,
                view: $returnView,
                dateParam: $returnDate !== '' ? $returnDate : null,
                openModal: true,
                modalMode: 'create',
                editingEventId: null,
                formValues: $input,
                formErrors: array_map(fn (string $m): string => $this->transMsg($m), $exception->errors),
                errorMessage: $this->transMsg($exception->getMessage()),
                statusCode: 422,
            );
            return;
        }

        $tz = new \DateTimeZone(ScheduleService::DISPLAY_TIMEZONE);
        $redirectDate = $created->startsAt->setTimezone($tz)->format('Y-m-d');
        $this->session->flash(
            'club_schedule_flash_success',
            $this->trans('flash.schedule_added', ['title' => $created->title])
        );
        $this->redirect(
            sprintf('%s/schedule?view=%s&date=%s', $this->routePrefix(), $returnView, $redirectDate),
            303
        );
    }

    public function updateScheduleEvent(int $id): void
    {
        $user = $this->requireClubUser();
        if (!$this->canEditSchedule()) {
            throw new ForbiddenException('Only club coaches can modify the team schedule.');
        }

        $submittedToken = $this->request->header('x-csrf-token') ?? $this->request->postString('_csrf_token');
        $this->csrf->assertValid($submittedToken, 'schedule_update');

        $returnView = $this->normalizeScheduleReturnView($this->request->postString('return_view', 'week'));
        $returnDate = trim($this->request->postString('return_date', ''));
        $input = $this->parseSchedulePostInput();

        try {
            $updated = $this->scheduleService->updateEvent($id, $input, $user, $this->request->clientIp);
        } catch (ScheduleValidationException $exception) {
            $this->renderSchedulePage(
                user: $user,
                view: $returnView,
                dateParam: $returnDate !== '' ? $returnDate : null,
                openModal: true,
                modalMode: 'edit',
                editingEventId: $id,
                formValues: $input,
                formErrors: array_map(fn (string $m): string => $this->transMsg($m), $exception->errors),
                errorMessage: $this->transMsg($exception->getMessage()),
                statusCode: 422,
            );
            return;
        }

        $tz = new \DateTimeZone(ScheduleService::DISPLAY_TIMEZONE);
        $redirectDate = $updated->startsAt->setTimezone($tz)->format('Y-m-d');
        $this->session->flash(
            'club_schedule_flash_success',
            $this->trans('flash.schedule_updated', ['title' => $updated->title])
        );
        $this->redirect(
            sprintf('%s/schedule?view=%s&date=%s', $this->routePrefix(), $returnView, $redirectDate),
            303
        );
    }

    public function deleteScheduleEvent(int $id): void
    {
        $user = $this->requireClubUser();
        if (!$this->canEditSchedule()) {
            throw new ForbiddenException('Only club coaches can modify the team schedule.');
        }

        $submittedToken = $this->request->header('x-csrf-token') ?? $this->request->postString('_csrf_token');
        $this->csrf->assertValid($submittedToken, 'schedule_delete');

        $returnView = $this->normalizeScheduleReturnView($this->request->postString('return_view', 'week'));
        $returnDate = trim($this->request->postString('return_date', ''));
        $removed = $this->scheduleService->deleteEvent($id, $user, $this->request->clientIp);

        $redirectQuery = 'view=' . $returnView;
        if ($returnDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $returnDate) === 1) {
            $redirectQuery .= '&date=' . $returnDate;
        }

        $this->session->flash(
            'club_schedule_flash_success',
            $this->trans('flash.schedule_removed', ['title' => $removed->title])
        );
        $this->redirect(sprintf('%s/schedule?%s', $this->routePrefix(), $redirectQuery), 303);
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
            $translatedErrors = array_map(fn (string $m): string => $this->transMsg($m), $exception->errors);
            $translatedMessage = $this->transMsg($exception->getMessage());
            if ($this->request->expectsJson()) {
                $this->json([
                    'error' => [
                        'status' => 422,
                        'code' => 'VALIDATION_ERROR',
                        'message' => $translatedMessage,
                        'errors' => $translatedErrors,
                    ],
                ], 422);
                return;
            }

            $this->renderMatchesListPage(
                user: $user,
                formErrors: $translatedErrors,
                formValues: $input,
                errorMessage: $translatedMessage,
                openCreateForm: true,
                statusCode: 422,
            );
            return;
        }

        $this->session->flash(
            'club_matches_flash_success',
            $this->trans('flash.match_created', ['opponent' => $match->opponentName])
        );
        $this->redirect(sprintf('%s/matches?match=%d', $this->routePrefix(), $match->id), 303);
    }

    public function editMatch(int $id): void
    {
        $user = $this->requireClubUser();
        if (!$this->canManageMatches()) {
            throw new ForbiddenException('Only club staff can edit matches.');
        }

        $submittedToken = $this->request->header('x-csrf-token') ?? $this->request->postString('_csrf_token');
        $this->csrf->assertValid($submittedToken, 'match_edit');

        $input = [
            'opponent_name' => $this->request->postString('opponent_name'),
            'competition' => $this->request->postString('competition'),
            'season' => $this->request->postString('season'),
            'match_date' => $this->request->postString('match_date'),
            'location' => $this->request->postString('location'),
            'is_home' => $this->request->postString('is_home', 'home'),
            'status' => $this->request->postString('status', 'scheduled'),
            'notes' => $this->request->postString('notes'),
            'sets_submitted' => $this->request->postBool('sets_submitted') ? '1' : '0',
            'video_submitted' => $this->request->postBool('video_submitted') ? '1' : '0',
            'youtube_url' => $this->request->postString('youtube_url'),
            'video_title' => $this->request->postString('video_title'),
        ];

        for ($n = 1; $n <= 5; $n++) {
            $input["set_{$n}_club_points"] = $this->request->postString("set_{$n}_club_points");
            $input["set_{$n}_opponent_points"] = $this->request->postString("set_{$n}_opponent_points");
            $input["set_{$n}_duration_minutes"] = $this->request->postString("set_{$n}_duration_minutes");
        }

        try {
            $updated = $this->matchManagementService->updateMatch($id, $input, $user, $this->request->clientIp);
        } catch (MatchValidationException $exception) {
            $translatedErrors = array_map(fn (string $m): string => $this->transMsg($m), $exception->errors);
            $translatedMessage = $this->transMsg($exception->getMessage());
            if ($this->request->expectsJson()) {
                $this->json([
                    'error' => [
                        'status' => 422,
                        'code' => 'VALIDATION_ERROR',
                        'message' => $translatedMessage,
                        'errors' => $translatedErrors,
                    ],
                ], 422);
                return;
            }

            $this->renderMatchesListPage(
                user: $user,
                selectedMatchId: $id,
                editMatchId: $id,
                editFormErrors: $translatedErrors,
                editFormValues: $input,
                openEditModal: true,
                errorMessage: $translatedMessage,
                statusCode: 422,
            );
            return;
        }

        $this->session->flash(
            'club_matches_flash_success',
            $this->trans('flash.match_updated', ['opponent' => $updated->opponentName . ' (' . $updated->scoreLabel() . ')'])
        );

        $this->redirect(sprintf('%s/matches?match=%d', $this->routePrefix(), $updated->id), 303);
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
            $this->trans('flash.match_deleted', ['opponent' => $removed->opponentName])
        );
        $this->redirect($this->routePrefix() . '/matches', 303);
    }

    public function matchShow(int $id): void
    {
        $user = $this->requireClubUser();
        $this->renderMatchesListPage(user: $user, selectedMatchId: $id);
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
            'youtube_url' => $this->request->postString('youtube_url'),
        ];

        try {
            $video = $this->matchVideoService->addVideo($id, $input, $user, $this->request->clientIp);
        } catch (MatchVideoValidationException $exception) {
            $translatedErrors = array_map(fn (string $m): string => $this->transMsg($m), $exception->errors);
            $translatedMessage = $this->transMsg($exception->getMessage());
            if ($this->request->expectsJson()) {
                $this->json([
                    'error' => [
                        'status' => 422,
                        'code' => 'VALIDATION_ERROR',
                        'message' => $translatedMessage,
                        'errors' => $translatedErrors,
                    ],
                ], 422);
                return;
            }

            $this->renderMatchesListPage(
                user: $user,
                selectedMatchId: $id,
                errorMessage: $translatedMessage,
                statusCode: 422,
            );
            return;
        }

        $this->session->flash(
            'club_matches_flash_success',
            $this->trans('flash.video_linked')
        );
        $this->redirect(sprintf('%s/matches?match=%d', $this->routePrefix(), $id), 303);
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
            $this->trans('flash.video_removed')
        );
        $this->redirect(sprintf('%s/matches?match=%d', $this->routePrefix(), $id), 303);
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

        $sessionArr = is_array($studioState['session'] ?? null) ? $studioState['session'] : null;
        $currentSet = (int) ($sessionArr['currentSet'] ?? 1);
        $currentRotation = (int) ($sessionArr['currentRotation'] ?? 1);
        $clubPts = 0;
        $oppPts = 0;
        foreach ($studioState['sets'] ?? [] as $setRow) {
            if (is_array($setRow) && (int) ($setRow['setNumber'] ?? 0) === $currentSet) {
                $clubPts = (int) ($setRow['clubPoints'] ?? 0);
                $oppPts = (int) ($setRow['opponentPoints'] ?? 0);
                break;
            }
        }

        $this->renderClubPage(
            user: $user,
            template: 'shared/analysis-studio',
            pageTitle: sprintf('%s — vs %s', $this->trans('studio.page_title'), $opponentName),
            activeNav: 'analytics',
            sectionTitle: sprintf('%s — vs %s', $this->trans('studio.page_title_short'), $opponentName),
            sectionDescription: $this->trans('studio.section_desc'),
            extraVariables: [
                'stylesheets' => ['/css/app-shell.css', '/css/matches.css', '/css/analysis-studio.css'],
                'scripts' => ['/js/app-nav.js', '/js/analysis-studio.js'],
                'mobileBackHref' => $this->routePrefix() . '/analytics',
                'mobileBackLabel' => $this->trans('nav.back_to_analytics'),
                'mobileHeaderTitle' => 'vs ' . $opponentName,
                'mobileHeaderMeta' => sprintf('%s %d · %d:%d · R%d', $this->trans('js.studio.set_label'), $currentSet, $clubPts, $oppPts, $currentRotation),
                'hideMobileBottomNav' => false,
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
                ? sprintf('%s — vs %s', $this->trans('report.player_card_title'), $match->opponentName)
                : sprintf('%s — vs %s', $this->trans('report.page_title'), $match->opponentName),
            activeNav: 'analytics',
            sectionTitle: $isPlayerView
                ? sprintf('%s — vs %s', $this->trans('report.mobile_player_title'), $match->opponentName)
                : sprintf('%s — vs %s', $this->trans('report.mobile_title'), $match->opponentName),
            sectionDescription: sprintf(
                '%s · %s · %s',
                $match->competition,
                $match->season,
                $match->matchDate->format('Y-m-d H:i')
            ),
            extraVariables: [
                'stylesheets' => ['/css/app-shell.css', '/css/matches.css', '/css/analysis-studio.css'],
                'scripts' => ['/js/app-nav.js', '/js/analysis-report.js'],
                'headerBackHref' => $this->routePrefix() . '/analytics',
                'headerBackLabel' => $this->trans('nav.back_to_analytics'),
                'headerBackTitle' => $isPlayerView
                    ? $this->trans('report.mobile_player_title')
                    : $this->trans('report.mobile_title'),
                'hideMobileBottomNav' => true,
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

    protected function canEditSchedule(): bool
    {
        return $this->requiredRole() === UserRole::Coach;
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
    protected function schedulePageMeta(): array
    {
        return [
            'pageTitle' => $this->trans('schedule.page_title'),
            'sectionTitle' => $this->trans('schedule.title'),
            'sectionDescription' => $this->canEditSchedule()
                ? $this->trans('schedule.subtitle')
                : $this->trans('schedule.subtitle_readonly'),
        ];
    }

    /**
     * @return array{pageTitle: string, sectionTitle: string, sectionDescription: string}
     */
    protected function matchesPageMeta(): array
    {
        return [
            'pageTitle' => $this->trans('matches.page_title'),
            'sectionTitle' => $this->trans('matches.title'),
            'sectionDescription' => $this->trans('matches.section_desc'),
        ];
    }

    /**
     * @return array{pageTitle: string, sectionTitle: string, sectionDescription: string}
     */
    protected function playersPageMeta(): array
    {
        return [
            'pageTitle' => $this->trans('players.page_title'),
            'sectionTitle' => $this->trans('players.title'),
            'sectionDescription' => $this->trans('players.section_desc'),
        ];
    }

    protected function renderPlayersDirectory(): void
    {
        $user = $this->requireClubUser();
        if (!in_array($user->role, [UserRole::Coach, UserRole::Analyst], true)) {
            throw new ForbiddenException('Only coaches and analysts can access the players directory.');
        }

        assert($user->clubId !== null);

        $search = trim((string) ($this->request->queryString('q', '') ?? ''));
        $position = strtolower(trim((string) ($this->request->queryString('position', 'all') ?? 'all')));
        if ($position === '') {
            $position = 'all';
        }
        if (!in_array($position, self::ALLOWED_PLAYER_POSITIONS, true)) {
            throw new BadRequestException('Query parameter "position" must be all, setter, outside_hitter, opposite, middle_blocker, or libero.');
        }

        $status = strtolower(trim((string) ($this->request->queryString('status', 'all') ?? 'all')));
        if ($status === '') {
            $status = 'all';
        }
        if (!in_array($status, self::ALLOWED_PLAYER_STATUSES, true)) {
            throw new BadRequestException('Query parameter "status" must be all, active, injured, inactive, or suspended.');
        }

        $requestedPlayerId = $this->request->queryInt('player', null, 1);

        $totalClubPlayers = $this->playerDirectory->countClubPlayers($user->clubId);
        $players = $this->playerDirectory->findClubSquadFiltered(
            clubId: $user->clubId,
            search: $search !== '' ? $search : null,
            position: $position !== 'all' ? $position : null,
            status: $status !== 'all' ? $status : null,
        );

        $selectedPlayer = null;
        if ($requestedPlayerId !== null) {
            foreach ($players as $candidate) {
                if ($candidate->userId === $requestedPlayerId) {
                    $selectedPlayer = $candidate;
                    break;
                }
            }

            if ($selectedPlayer === null) {
                $selectedPlayer = $this->playerDirectory->findClubPlayerById($user->clubId, $requestedPlayerId);
            }

            if ($selectedPlayer === null) {
                throw new NotFoundException('Player not found.');
            }
        } elseif ($players !== []) {
            $selectedPlayer = $players[0];
        }

        $matchHistory = $selectedPlayer !== null
            ? $this->playerDirectory->findMatchHistoryForClubPlayer($user->clubId, $selectedPlayer->userId)
            : [];

        $meta = $this->playersPageMeta();

        $this->renderClubPage(
            user: $user,
            template: 'shared/players-directory',
            pageTitle: $meta['pageTitle'],
            activeNav: 'players',
            sectionTitle: $meta['sectionTitle'],
            sectionDescription: $meta['sectionDescription'],
            extraVariables: [
                'stylesheets' => ['/css/app-shell.css', '/css/players.css'],
                'scripts' => ['/js/app-nav.js', '/js/players.js'],
                'routePrefix' => $this->routePrefix(),
                'players' => $players,
                'totalClubPlayers' => $totalClubPlayers,
                'selectedPlayer' => $selectedPlayer,
                'matchHistory' => $matchHistory,
                'filterQuery' => $search,
                'filterPosition' => $position,
                'filterStatus' => $status,
                'positionLabels' => [
                    'setter' => $this->trans('players.position.setter'),
                    'outside_hitter' => $this->trans('players.position.outside_hitter'),
                    'opposite' => $this->trans('players.position.opposite'),
                    'middle_blocker' => $this->trans('players.position.middle_blocker'),
                    'libero' => $this->trans('players.position.libero'),
                ],
                'statusLabels' => [
                    'active' => $this->trans('players.status.active'),
                    'injured' => $this->trans('players.status.injured'),
                    'inactive' => $this->trans('players.status.inactive'),
                    'suspended' => $this->trans('players.status.suspended'),
                ],
            ],
        );
    }

    /**
     * @return array{pageTitle: string, sectionTitle: string, sectionDescription: string}
     */
    protected function analyticsPageMeta(): array
    {
        return [
            'pageTitle' => $this->trans('analytics.page_title'),
            'sectionTitle' => $this->trans('analytics.title'),
            'sectionDescription' => $this->trans('analytics.section_desc'),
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
     * @param array<string, string> $formValues
     * @param array<string, string> $formErrors
     */
    private function renderSchedulePage(
        User $user,
        string $view = 'week',
        ?string $dateParam = null,
        bool $openModal = false,
        string $modalMode = 'create',
        ?int $editingEventId = null,
        array $formValues = [],
        array $formErrors = [],
        ?string $errorMessage = null,
        int $statusCode = 200,
    ): void {
        assert($user->clubId !== null);

        $scheduleData = $this->scheduleService->getScheduleViewData($user->clubId, $view, $dateParam);
        $meta = $this->schedulePageMeta();
        $canEdit = $this->canEditSchedule();

        $flashSuccess = $this->session->consumeFlash('club_schedule_flash_success');
        $flashError = $errorMessage ?? $this->session->consumeFlash('club_schedule_flash_error');

        $this->renderClubPage(
            user: $user,
            template: 'shared/schedule',
            pageTitle: $meta['pageTitle'],
            activeNav: 'schedule',
            sectionTitle: $meta['sectionTitle'],
            sectionDescription: $meta['sectionDescription'],
            extraVariables: [
                'stylesheets' => ['/css/app-shell.css', '/css/schedule.css'],
                'scripts' => ['/js/app-nav.js', '/js/schedule.js'],
                'routePrefix' => $this->routePrefix(),
                'clubName' => $user->clubName ?? 'Club',
                'scheduleData' => $scheduleData,
                'canEditSchedule' => $canEdit,
                'eventTypes' => [
                    'training' => $this->trans('schedule.type.training'),
                    'match' => $this->trans('schedule.type.match'),
                    'video_session' => $this->trans('schedule.type.video_session'),
                    'gym' => $this->trans('schedule.type.gym'),
                    'rest' => $this->trans('schedule.type.rest'),
                    'other' => $this->trans('schedule.type.other'),
                ],
                'scheduleCreateCsrfToken' => $canEdit ? $this->csrf->getToken('schedule_create') : '',
                'scheduleUpdateCsrfToken' => $canEdit ? $this->csrf->getToken('schedule_update') : '',
                'scheduleDeleteCsrfToken' => $canEdit ? $this->csrf->getToken('schedule_delete') : '',
                'openModal' => $openModal,
                'modalMode' => $modalMode,
                'editingEventId' => $editingEventId,
                'formValues' => $formValues,
                'formErrors' => $formErrors,
                'flashSuccess' => is_string($flashSuccess) ? $flashSuccess : null,
                'flashError' => is_string($flashError) ? $flashError : null,
            ],
            statusCode: $statusCode,
        );
    }

    /**
     * @return array<string, string>
     */
    private function parseSchedulePostInput(): array
    {
        return [
            'title' => $this->request->postString('title'),
            'event_type' => $this->request->postString('event_type', 'training'),
            'event_date' => $this->request->postString('event_date'),
            'start_time' => $this->request->postString('start_time'),
            'end_time' => $this->request->postString('end_time'),
            'location' => $this->request->postString('location'),
            'notes' => $this->request->postString('notes'),
        ];
    }

    private function normalizeScheduleReturnView(string $rawView): string
    {
        $normalized = strtolower(trim($rawView));
        return in_array($normalized, ScheduleService::ALLOWED_VIEWS, true) ? $normalized : 'week';
    }

    /**
     * @param array<string, string> $formErrors
     * @param array<string, string> $formValues
     * @param array<string, string> $editFormErrors
     * @param array<string, string> $editFormValues
     */
    private function renderMatchesListPage(
        User $user,
        array $formErrors = [],
        array $formValues = [],
        ?string $errorMessage = null,
        bool $openCreateForm = false,
        ?int $selectedMatchId = null,
        ?int $editMatchId = null,
        array $editFormErrors = [],
        array $editFormValues = [],
        bool $openEditModal = false,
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
        $canManageVideos = $this->canManageVideos();

        $requestedMatchId = $selectedMatchId ?? $this->request->queryInt('match', null, 1);
        $selectedMatch = null;
        $selectedMatchSets = [];

        if ($requestedMatchId !== null) {
            foreach ($matchSummaries as $summary) {
                if ($summary->match->id === $requestedMatchId) {
                    $selectedMatch = $summary->match;
                    $selectedMatchSets = $summary->sets;
                    break;
                }
            }

            if ($selectedMatch === null) {
                $selectedMatch = $this->matches->findByIdForClub($requestedMatchId, $user->clubId);
                if ($selectedMatch === null) {
                    throw new NotFoundException('Match not found.');
                }
                $selectedMatchSets = $this->matches->findSetsByMatchId($selectedMatch->id);
            }
        } elseif ($matchSummaries !== []) {
            $selectedMatch = $matchSummaries[0]->match;
            $selectedMatchSets = $matchSummaries[0]->sets;
        }

        $videoMatchIds = array_map(
            static fn ($summary): int => $summary->match->id,
            $matchSummaries,
        );
        if ($selectedMatch !== null && !in_array($selectedMatch->id, $videoMatchIds, true)) {
            $videoMatchIds[] = $selectedMatch->id;
        }
        $videosByMatchId = $this->matchVideos->findPrimaryByMatchIds($videoMatchIds);
        $activeVideo = $selectedMatch !== null ? ($videosByMatchId[$selectedMatch->id] ?? null) : null;

        $activeEmbedUrl = $activeVideo !== null
            ? $this->youtubeService->buildEmbedUrl($activeVideo->youtubeVideoId)
            : null;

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
                'selectedMatch' => $selectedMatch,
                'selectedMatchSets' => $selectedMatchSets,
                'videosByMatchId' => $videosByMatchId,
                'activeVideo' => $activeVideo,
                'activeEmbedUrl' => $activeEmbedUrl,
                'filterQuery' => $filters['search'],
                'filterSeason' => $filters['season'],
                'filterStatus' => $filters['status'],
                'routePrefix' => $this->routePrefix(),
                'canManageMatches' => $canManageMatches,
                'canManageVideos' => $canManageVideos,
                'canCreateAnalysis' => $this->canCreateAnalysis(),
                'createMatchCsrfToken' => $canManageMatches ? $this->csrf->getToken('match_create') : '',
                'editMatchCsrfToken' => $canManageMatches ? $this->csrf->getToken('match_edit') : '',
                'deleteMatchCsrfToken' => $canManageMatches ? $this->csrf->getToken('match_delete') : '',
                'deleteVideoCsrfToken' => $canManageVideos ? $this->csrf->getToken('match_video_delete') : '',
                'matchStatuses' => MatchManagementService::ALLOWED_STATUSES,
                'formErrors' => $formErrors,
                'formValues' => $formValues,
                'openCreateForm' => $openCreateForm,
                'openEditModal' => $openEditModal,
                'editMatchId' => $editMatchId ?? $selectedMatch?->id,
                'editFormErrors' => $editFormErrors,
                'editFormValues' => $editFormValues,
                'flashSuccess' => is_string($flashSuccess) ? $flashSuccess : null,
                'flashError' => is_string($flashError) ? $flashError : null,
            ],
            statusCode: $statusCode,
        );
    }

    /**
     * @param array<string, mixed> $dashboard
     */
    protected function renderClubHome(
        User $user,
        string $template,
        string $pageTitle,
        string $sectionTitle,
        string $sectionDescription,
        array $dashboard,
    ): void {
        $this->render(
            $template,
            array_merge(
                $this->buildShellVariables($user, $pageTitle, 'home', $sectionTitle, $sectionDescription),
                [
                    'stylesheets' => ['/css/app-shell.css', '/css/home.css'],
                    'scripts' => ['/js/app-nav.js'],
                    'dashboard' => $dashboard,
                    'routePrefix' => $this->routePrefix(),
                ],
            ),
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
        $this->render(
            $template,
            array_merge(
                $this->buildShellVariables($user, $pageTitle, $activeNav, $sectionTitle, $sectionDescription),
                [
                    'stylesheets' => ['/css/app-shell.css', '/css/matches.css'],
                    'scripts' => ['/js/app-nav.js', '/js/matches.js'],
                ],
                $extraVariables,
            ),
            $statusCode,
        );
    }
}
