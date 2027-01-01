<?php

declare(strict_types=1);

namespace App\Controller;

use App\Enum\UserRole;
use App\Http\Request;
use App\Model\User;
use App\Repository\MatchRepositoryInterface;
use App\Repository\MatchVideoRepositoryInterface;
use App\Repository\PlayerDirectoryRepositoryInterface;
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
        PlayerDirectoryRepositoryInterface $playerDirectory,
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
            $playerDirectory,
        );
    }

    public function index(): void
    {
        $user = $this->requireClubUser();
        $dashboard = $this->clubDashboardService->buildAdminDashboard($user);

        $this->renderClubHome(
            user: $user,
            template: 'admin/home',
            pageTitle: $this->trans('home.page_title.admin'),
            sectionTitle: $this->trans('home.role_badge.admin'),
            sectionDescription: $this->trans('home.section_desc.admin'),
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
            $this->session->flash('admin_club_flash_success', $this->trans('flash.club_logo_removed'));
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
                formErrors: array_map(fn (string $m): string => $this->transMsg($m), $exception->errors),
                openEditForm: true,
                errorMessage: $this->transMsg($exception->getMessage()),
                statusCode: 422,
            );
            return;
        }

        $this->session->flash('admin_club_flash_success', $this->trans('flash.club_updated'));
        $this->redirect('/admin/club', 303);
    }

    public function accounts(): void
    {
        $user = $this->requireClubUser();
        $this->renderClubAccountsPage($user);
    }

    public function createAccount(): void
    {
        $user = $this->requireClubUser();
        $submittedToken = $this->request->header('x-csrf-token') ?? $this->request->postString('_csrf_token');
        $this->csrf->assertValid($submittedToken, 'admin_account_create');

        $input = $this->extractAccountFormInput(includeRemoveAvatar: false);
        $avatarFile = $this->request->uploadedFile('avatar');

        try {
            $created = $this->clubManagementService->createClubAccount(
                actor: $user,
                input: $input,
                avatarFile: $avatarFile,
                ipAddress: $this->request->clientIp,
            );
        } catch (ClubValidationException $exception) {
            unset($input['password']);
            $this->renderClubAccountsPage(
                user: $user,
                formValues: $input,
                formErrors: array_map(fn (string $m): string => $this->transMsg($m), $exception->errors),
                openModal: true,
                modalMode: 'create',
                errorMessage: $this->transMsg($exception->getMessage()),
                statusCode: 422,
            );
            return;
        }

        $this->session->flash(
            'admin_accounts_flash_success',
            $this->trans('flash.account_created_invited', [
                'name' => $created->fullName(),
                'role' => $this->trans('role.' . $created->role->value),
            ]),
        );
        $this->redirect('/admin/accounts', 303);
    }

    public function updateAccount(int $id): void
    {
        $user = $this->requireClubUser();
        $submittedToken = $this->request->header('x-csrf-token') ?? $this->request->postString('_csrf_token');
        $this->csrf->assertValid($submittedToken, 'admin_account_update');

        $input = $this->extractAccountFormInput(includeRemoveAvatar: true);
        $avatarFile = $this->request->uploadedFile('avatar');

        try {
            $updated = $this->clubManagementService->updateClubAccount(
                actor: $user,
                targetUserId: $id,
                input: $input,
                avatarFile: $avatarFile,
                ipAddress: $this->request->clientIp,
            );
        } catch (ClubValidationException $exception) {
            unset($input['password']);
            $this->renderClubAccountsPage(
                user: $user,
                formValues: $input,
                formErrors: array_map(fn (string $m): string => $this->transMsg($m), $exception->errors),
                openModal: true,
                modalMode: 'edit',
                editingUserId: $id,
                errorMessage: $this->transMsg($exception->getMessage()),
                statusCode: 422,
            );
            return;
        }

        $this->session->flash(
            'admin_accounts_flash_success',
            $this->trans('flash.account_updated', ['name' => $updated->fullName()]),
        );
        $this->redirect('/admin/accounts', 303);
    }

    public function toggleAccountActive(int $id): void
    {
        $user = $this->requireClubUser();
        $submittedToken = $this->request->header('x-csrf-token') ?? $this->request->postString('_csrf_token');
        $this->csrf->assertValid($submittedToken, 'admin_account_toggle');

        $updated = $this->clubManagementService->toggleClubAccountActive(
            actor: $user,
            targetUserId: $id,
            ipAddress: $this->request->clientIp,
        );

        $stateLabel = $this->trans($updated->isActive ? 'flash.state_activated' : 'flash.state_deactivated');
        $this->session->flash(
            'admin_accounts_flash_success',
            $this->trans('flash.account_toggled', ['name' => $updated->fullName(), 'state' => $stateLabel]),
        );
        $this->redirect('/admin/accounts', 303);
    }

    protected function matchesPageMeta(): array
    {
        return [
            'pageTitle' => $this->trans('matches.page_title'),
            'sectionTitle' => $this->trans('matches.title'),
            'sectionDescription' => $this->trans('matches.section_desc'),
        ];
    }

    protected function analyticsPageMeta(): array
    {
        return [
            'pageTitle' => $this->trans('analytics.page_title'),
            'sectionTitle' => $this->trans('analytics.title'),
            'sectionDescription' => $this->trans('analytics.section_desc'),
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
                    $this->trans('club.page_title'),
                    'club',
                    $this->trans('club.badge'),
                    $this->trans('home.shortcut.club_info_desc'),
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

    /**
     * @return array<string, mixed>
     */
    private function extractAccountFormInput(bool $includeRemoveAvatar): array
    {
        $input = [
            'first_name' => $this->request->postString('first_name'),
            'last_name' => $this->request->postString('last_name'),
            'email' => $this->request->postString('email'),
            'role' => $this->request->postString('role'),
            'preferred_locale' => $this->request->postString('preferred_locale', 'en'),
            'password' => $this->request->postString('password'),
            'position' => $this->request->postString('position'),
            'jersey_number' => $this->request->postString('jersey_number'),
            'height_cm' => $this->request->postString('height_cm'),
            'reach_attack_cm' => $this->request->postString('reach_attack_cm'),
            'reach_block_cm' => $this->request->postString('reach_block_cm'),
            'dominant_hand' => $this->request->postString('dominant_hand', 'right'),
            'birth_date' => $this->request->postString('birth_date'),
            'player_status' => $this->request->postString('player_status', 'active'),
        ];

        if ($includeRemoveAvatar) {
            $input['remove_avatar'] = $this->request->postBool('remove_avatar');
        }

        return $input;
    }

    /**
     * @param array<string, mixed> $formValues
     * @param array<string, string> $formErrors
     */
    private function renderClubAccountsPage(
        User $user,
        array $formValues = [],
        array $formErrors = [],
        bool $openModal = false,
        string $modalMode = 'create',
        ?int $editingUserId = null,
        ?string $errorMessage = null,
        int $statusCode = 200,
    ): void {
        $data = $this->clubManagementService->getClubAccountsData($user);

        $flashSuccess = $this->session->consumeFlash('admin_accounts_flash_success');
        $flashError = $errorMessage ?? $this->session->consumeFlash('admin_accounts_flash_error');

        $editingHasAvatar = false;
        if ($modalMode === 'edit' && $editingUserId !== null) {
            foreach ($data['accounts'] as $account) {
                if ($account->id === $editingUserId) {
                    $editingHasAvatar = $account->avatarPath !== null && trim($account->avatarPath) !== '';
                    break;
                }
            }
        }

        $this->render(
            'admin/accounts',
            array_merge(
                $this->buildShellVariables(
                    $user,
                    $this->trans('accounts.page_title'),
                    'accounts',
                    $this->trans('accounts.title'),
                    $this->trans('accounts.invite_note'),
                ),
                [
                    'stylesheets' => ['/css/app-shell.css', '/css/club-admin.css'],
                    'scripts' => ['/js/app-nav.js', '/js/club-accounts.js'],
                    'club' => $data['club'],
                    'accounts' => $data['accounts'],
                    'playerProfiles' => $data['playerProfiles'],
                    'roleCounts' => $data['roleCounts'],
                    'currentUserId' => $user->id,
                    'managedRoles' => [
                        'coach' => $this->trans('role.coach'),
                        'analyst' => $this->trans('role.analyst'),
                        'player' => $this->trans('role.player'),
                    ],
                    'playerPositions' => [
                        'setter' => $this->trans('players.position.setter'),
                        'outside_hitter' => $this->trans('players.position.outside_hitter'),
                        'opposite' => $this->trans('players.position.opposite'),
                        'middle_blocker' => $this->trans('players.position.middle_blocker'),
                        'libero' => $this->trans('players.position.libero'),
                    ],
                    'dominantHands' => [
                        'right' => $this->trans('players.hand.right'),
                        'left' => $this->trans('players.hand.left'),
                        'ambidextrous' => $this->trans('players.hand.ambidextrous'),
                    ],
                    'playerStatuses' => [
                        'active' => $this->trans('players.status.active'),
                        'injured' => $this->trans('players.status.injured'),
                        'inactive' => $this->trans('players.status.inactive'),
                        'suspended' => $this->trans('players.status.suspended'),
                    ],
                    'supportedLocales' => [
                        'en' => $this->trans('common.locale_en'),
                        'pl' => $this->trans('common.locale_pl'),
                    ],
                    'formValues' => $formValues,
                    'formErrors' => $formErrors,
                    'openModal' => $openModal,
                    'modalMode' => $modalMode,
                    'editingUserId' => $editingUserId,
                    'editingHasAvatar' => $editingHasAvatar,
                    'accountCreateCsrfToken' => $this->csrf->getToken('admin_account_create'),
                    'accountUpdateCsrfToken' => $this->csrf->getToken('admin_account_update'),
                    'accountToggleCsrfToken' => $this->csrf->getToken('admin_account_toggle'),
                    'flashSuccess' => is_string($flashSuccess) ? $flashSuccess : null,
                    'flashError' => is_string($flashError) ? $flashError : null,
                ],
            ),
            $statusCode,
        );
    }
}
