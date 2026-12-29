<?php

declare(strict_types=1);

namespace App\Controller;

use App\Enum\UserRole;
use App\Http\Request;
use App\Model\User;
use App\Repository\MatchRepositoryInterface;
use App\Repository\MatchVideoRepositoryInterface;
use App\Security\AccessGuard;
use App\Security\CsrfTokenManager;
use App\Security\SessionManager;
use App\Service\AccountProfileService;
use App\Service\ClubDashboardService;
use App\Service\ClubManagementService;
use App\Service\ClubValidationException;
use App\Service\MatchManagementService;
use App\Service\MatchVideoService;
use App\Service\PdfReportService;
use App\Service\RallyAnalysisService;
use App\Service\ScheduleService;
use App\Service\YouTubeService;

final class AdminController extends BaseClubController
{
    public function __construct(
        AccessGuard $guard,
        CsrfTokenManager $csrf,
        SessionManager $session,
        Request $request,
        AccountProfileService $accountProfileService,
        MatchRepositoryInterface $matches,
        MatchVideoRepositoryInterface $matchVideos,
        MatchVideoService $matchVideoService,
        YouTubeService $youtubeService,
        RallyAnalysisService $rallyAnalysisService,
        PdfReportService $pdfReportService,
        MatchManagementService $matchManagementService,
        ScheduleService $scheduleService,
        ClubDashboardService $clubDashboardService,
        private readonly ClubManagementService $clubManagementService,
    ) {
        parent::__construct(
            $guard,
            $csrf,
            $session,
            $request,
            $accountProfileService,
            $matches,
            $matchVideos,
            $matchVideoService,
            $youtubeService,
            $rallyAnalysisService,
            $pdfReportService,
            $matchManagementService,
            $scheduleService,
            $clubDashboardService,
        );
    }

    public function index(): void
    {
        $user = $this->requireClubUser();
        $dashboard = $this->clubDashboardService->buildAdminDashboard($user);

        $this->renderClubHome(
            user: $user,
            template: 'admin/home',
            pageTitle: 'PanData Volley - Club Admin Home',
            sectionTitle: 'Club Administration',
            sectionDescription: 'Manage club operations, staff and player accounts, match schedules, and club analytics.',
            dashboard: $dashboard,
        );
    }

    public function club(): void
    {
        $user = $this->requireClubUser();
        $this->renderClubInfoPage($user);
    }

    public function updateClub(): void
    {
        $user = $this->requireClubUser();
        $submittedToken = $this->request->header('x-csrf-token') ?? $this->request->postString('_csrf_token');
        $this->csrf->assertValid($submittedToken, 'admin_club_update');

        $action = strtolower(trim($this->request->postString('club_action', 'update')));
        if ($action === 'remove_logo') {
            $this->clubManagementService->removeClubLogo($user, $this->request->clientIp);
            $this->session->flash('admin_club_flash_success', 'Club crest has been removed.');
            $this->redirect('/admin/club', 303);
            return;
        }

        $input = [
            'name' => $this->request->postString('name'),
            'short_name' => $this->request->postString('short_name'),
            'city' => $this->request->postString('city'),
            'league' => $this->request->postString('league'),
            'current_season' => $this->request->postString('current_season'),
            'home_venue' => $this->request->postString('home_venue'),
            'contact_email' => $this->request->postString('contact_email'),
        ];
        $logoFile = $this->request->uploadedFile('logo');

        try {
            $this->clubManagementService->updateClubProfile(
                actor: $user,
                input: $input,
                logoFile: $logoFile,
                ipAddress: $this->request->clientIp,
            );
        } catch (ClubValidationException $exception) {
            $this->renderClubInfoPage(
                user: $user,
                formValues: $input,
                formErrors: $exception->errors,
                openEditForm: true,
                errorMessage: $exception->getMessage(),
                statusCode: 422,
            );
            return;
        }

        $this->session->flash('admin_club_flash_success', 'Club profile has been updated.');
        $this->redirect('/admin/club', 303);
    }

    public function accounts(): void
    {
        $this->renderRolePage(
            template: 'shared/section',
            pageTitle: 'PanData Volley - Club Accounts',
            activeNav: 'accounts',
            sectionTitle: 'Club Accounts',
            sectionDescription: 'Manage coaches, analysts, and player accounts scoped to your club.',
        );
    }

    protected function matchesPageMeta(): array
    {
        return [
            'pageTitle' => 'PanData Volley - Club Matches',
            'sectionTitle' => 'Club Matches',
            'sectionDescription' => 'Browse club fixtures, watch linked YouTube Unlisted recordings, and manage match video feeds.',
        ];
    }

    protected function analyticsPageMeta(): array
    {
        return [
            'pageTitle' => 'PanData Volley - Club Analytics',
            'sectionTitle' => 'Club Analytics',
            'sectionDescription' => 'Select a club match to create a guided rally analysis or inspect published match reports.',
        ];
    }

    protected function requiredRole(): UserRole
    {
        return UserRole::ClubAdmin;
    }

    protected function navAriaLabel(): string
    {
        return 'Admin primary navigation';
    }

    protected function navigationItems(): array
    {
        return [
            ['key' => 'home', 'label' => 'Home', 'href' => '/admin', 'icon' => 'fa-house'],
            ['key' => 'club', 'label' => 'Club', 'href' => '/admin/club', 'icon' => 'fa-shield-halved'],
            ['key' => 'matches', 'label' => 'Matches', 'href' => '/admin/matches', 'icon' => 'fa-volleyball'],
            ['key' => 'analytics', 'label' => 'Analytics', 'href' => '/admin/analytics', 'icon' => 'fa-chart-line'],
            ['key' => 'accounts', 'label' => 'Accounts', 'href' => '/admin/accounts', 'icon' => 'fa-users-gear'],
        ];
    }

    /**
     * @param array<string, string> $formValues
     * @param array<string, string> $formErrors
     */
    private function renderClubInfoPage(
        User $user,
        array $formValues = [],
        array $formErrors = [],
        bool $openEditForm = false,
        ?string $errorMessage = null,
        int $statusCode = 200,
    ): void {
        $data = $this->clubManagementService->getClubProfileData($user);
        $club = $data['club'];
        $overview = $data['overview'];

        $flashSuccess = $this->session->consumeFlash('admin_club_flash_success');
        $flashError = $errorMessage ?? $this->session->consumeFlash('admin_club_flash_error');

        $resolvedFormValues = array_merge([
            'name' => $club->name,
            'short_name' => $club->shortName,
            'city' => $club->city,
            'league' => $club->league ?? '',
            'current_season' => $club->currentSeason ?? '',
            'home_venue' => $club->homeVenue ?? '',
            'contact_email' => $club->contactEmail ?? '',
        ], $formValues);

        $this->render(
            'admin/club',
            array_merge(
                $this->buildShellVariables(
                    $user,
                    'PanData Volley - Club Info',
                    'club',
                    'Club Profile',
                    'Manage club identity, league metadata, venue details, and club crest.',
                ),
                [
                    'stylesheets' => ['/css/app-shell.css', '/css/club-admin.css'],
                    'scripts' => ['/js/app-nav.js', '/js/club-admin.js'],
                    'club' => $club,
                    'overview' => $overview,
                    'formValues' => $resolvedFormValues,
                    'formErrors' => $formErrors,
                    'openEditForm' => $openEditForm,
                    'clubUpdateCsrfToken' => $this->csrf->getToken('admin_club_update'),
                    'flashSuccess' => is_string($flashSuccess) ? $flashSuccess : null,
                    'flashError' => is_string($flashError) ? $flashError : null,
                ],
            ),
            $statusCode,
        );
    }
}
