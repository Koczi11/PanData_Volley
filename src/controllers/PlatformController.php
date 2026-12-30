<?php

declare(strict_types=1);

namespace App\Controller;

use App\Enum\UserRole;
use App\Http\BadRequestException;
use App\Http\NotFoundException;
use App\Http\Request;
use App\Repository\AuditLogRepositoryInterface;
use App\Repository\ClubRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Security\AccessGuard;
use App\Security\CsrfTokenManager;
use App\Security\SessionManager;
use App\Service\AccountProfileService;
use App\Service\PlatformManagementService;
use App\Service\PlatformValidationException;
use App\Service\ProvisionedAdminResult;

final class PlatformController extends BaseRoleController
{
    public function __construct(
        AccessGuard $guard,
        CsrfTokenManager $csrf,
        SessionManager $session,
        Request $request,
        AccountProfileService $accountProfileService,
        private readonly ClubRepositoryInterface $clubs,
        private readonly UserRepositoryInterface $users,
        private readonly AuditLogRepositoryInterface $auditLogs,
        private readonly PlatformManagementService $platformService,
    ) {
        parent::__construct($guard, $csrf, $session, $request, $accountProfileService);
    }

    public function index(): void
    {
        $this->guard->requireRoles(UserRole::SuperAdmin);

        $summary = $this->clubs->getPlatformSummary();
        $clubOverviews = $this->clubs->findOverviewList();
        $recentAuditLogs = $this->auditLogs->findFiltered(limit: 10);

        $this->renderPlatformPage(
            template: 'platform/home',
            pageTitle: 'PanData Volley - Platform Overview',
            activeNav: 'home',
            sectionTitle: 'Platform Overview',
            sectionDescription: 'Global system telemetry aggregated from v_club_overview and recent platform audit events.',
            extraVariables: [
                'summary' => $summary,
                'clubOverviews' => $clubOverviews,
                'recentAuditLogs' => $recentAuditLogs,
            ],
        );
    }

    public function clubs(): void
    {
        $this->guard->requireRoles(UserRole::SuperAdmin);

        $search = trim((string) ($this->request->queryString('q', '') ?? ''));
        $statusParam = strtolower(trim((string) ($this->request->queryString('status', 'all') ?? 'all')));
        if ($statusParam === '') {
            $statusParam = 'all';
        }
        $isActive = $this->parseStatusFilter($statusParam);

        $this->renderClubsPage(
            search: $search,
            statusParam: $statusParam,
            isActive: $isActive,
        );
    }

    public function createClub(): void
    {
        $actor = $this->guard->requireRoles(UserRole::SuperAdmin);
        $this->csrf->assertValid($this->request->postString('_csrf_token'), 'platform_club_create');

        $input = [
            'name' => $this->request->postString('name'),
            'short_name' => $this->request->postString('short_name'),
            'slug' => $this->request->postString('slug'),
            'city' => $this->request->postString('city'),
            'league' => $this->request->postString('league'),
            'admin_first_name' => $this->request->postString('admin_first_name'),
            'admin_last_name' => $this->request->postString('admin_last_name'),
            'admin_email' => $this->request->postString('admin_email'),
            'admin_locale' => $this->request->postString('admin_locale', 'pl'),
        ];

        try {
            $result = $this->platformService->createClubWithAdmin($input, $actor, $this->request->clientIp);
        } catch (PlatformValidationException $exception) {
            $this->renderClubsPage(
                search: '',
                statusParam: 'all',
                isActive: null,
                formErrors: array_map(fn (string $m): string => $this->transMsg($m), $exception->errors),
                formValues: $input,
                errorMessage: $this->transMsg($exception->getMessage()),
                statusCode: 422,
            );
            return;
        }

        $this->flashProvisionedResult(
            $result,
            $this->trans('flash.platform_club_created', ['name' => $result->club->name])
        );
        $this->redirect('/platform/clubs/' . $result->club->id, 303);
    }

    public function clubShow(int $id): void
    {
        $this->guard->requireRoles(UserRole::SuperAdmin);

        $this->renderClubDetailPage($id);
    }

    public function clubBySlug(string $slug): void
    {
        $this->guard->requireRoles(UserRole::SuperAdmin);

        $club = $this->clubs->findBySlug($slug);
        if ($club === null) {
            throw new NotFoundException('Club not found.');
        }

        $this->renderClubDetailPage($club->id);
    }

    public function updateClub(int $id): void
    {
        $actor = $this->guard->requireRoles(UserRole::SuperAdmin);
        $this->csrf->assertValid($this->request->postString('_csrf_token'), 'platform_club_update');

        $input = [
            'name' => $this->request->postString('name'),
            'short_name' => $this->request->postString('short_name'),
            'slug' => $this->request->postString('slug'),
            'city' => $this->request->postString('city'),
            'league' => $this->request->postString('league'),
        ];

        try {
            $updatedClub = $this->platformService->updateClub($id, $input, $actor, $this->request->clientIp);
        } catch (PlatformValidationException $exception) {
            $this->renderClubDetailPage(
                clubId: $id,
                clubFormErrors: array_map(fn (string $m): string => $this->transMsg($m), $exception->errors),
                clubFormValues: $input,
                errorMessage: $this->transMsg($exception->getMessage()),
                statusCode: 422,
            );
            return;
        }

        $this->session->flash(
            'platform_flash_success',
            $this->trans('flash.platform_club_updated', ['name' => $updatedClub->name])
        );
        $this->redirect('/platform/clubs/' . $id, 303);
    }

    public function admins(): void
    {
        $this->guard->requireRoles(UserRole::SuperAdmin);

        $search = trim((string) ($this->request->queryString('q', '') ?? ''));
        $clubFilter = $this->parseClubFilter($this->request->queryString('club_id', 'all'), allowGlobal: false);
        $statusParam = strtolower(trim((string) ($this->request->queryString('status', 'all') ?? 'all')));
        if ($statusParam === '') {
            $statusParam = 'all';
        }
        $isActive = $this->parseStatusFilter($statusParam);

        $this->renderAdminsPage(
            search: $search,
            clubIdParam: $clubFilter['raw'],
            clubId: $clubFilter['clubId'],
            statusParam: $statusParam,
            isActive: $isActive,
        );
    }

    public function createClubAdmin(): void
    {
        $actor = $this->guard->requireRoles(UserRole::SuperAdmin);
        $this->csrf->assertValid($this->request->postString('_csrf_token'), 'platform_admin_create');

        $input = [
            'club_id' => $this->request->postString('club_id'),
            'first_name' => $this->request->postString('first_name'),
            'last_name' => $this->request->postString('last_name'),
            'email' => $this->request->postString('email'),
            'preferred_locale' => $this->request->postString('preferred_locale', 'pl'),
        ];

        $redirectTarget = $this->sanitizeClubDetailRedirect($this->request->postString('redirect_to'));

        try {
            $result = $this->platformService->createClubAdmin($input, $actor, $this->request->clientIp);
        } catch (PlatformValidationException $exception) {
            $translatedErrors = array_map(fn (string $m): string => $this->transMsg($m), $exception->errors);
            $translatedMessage = $this->transMsg($exception->getMessage());
            if ($redirectTarget !== null) {
                $this->renderClubDetailPage(
                    clubId: $redirectTarget['clubId'],
                    adminFormErrors: $translatedErrors,
                    adminFormValues: $input,
                    errorMessage: $translatedMessage,
                    statusCode: 422,
                );
                return;
            }

            $this->renderAdminsPage(
                search: '',
                clubIdParam: 'all',
                clubId: null,
                statusParam: 'all',
                isActive: null,
                formErrors: $translatedErrors,
                formValues: $input,
                errorMessage: $translatedMessage,
                statusCode: 422,
            );
            return;
        }

        $this->flashProvisionedResult(
            $result,
            $this->trans('flash.platform_admin_created', [
                'email' => $result->adminUser->email,
                'club' => $result->club->name,
            ])
        );
        $this->redirect($redirectTarget !== null ? $redirectTarget['path'] : '/platform/admins', 303);
    }

    public function users(): void
    {
        $actor = $this->guard->requireRoles(UserRole::SuperAdmin);

        $search = trim((string) ($this->request->queryString('q', '') ?? ''));
        $roleParam = strtolower(trim((string) ($this->request->queryString('role', 'all') ?? 'all')));
        if ($roleParam === '') {
            $roleParam = 'all';
        }
        $roleCode = $this->parseRoleFilter($roleParam);

        $clubFilter = $this->parseClubFilter($this->request->queryString('club_id', 'all'), allowGlobal: true);
        $statusParam = strtolower(trim((string) ($this->request->queryString('status', 'all') ?? 'all')));
        if ($statusParam === '') {
            $statusParam = 'all';
        }
        $isActive = $this->parseStatusFilter($statusParam);

        $usersList = $this->users->findFiltered(
            search: $search,
            roleCode: $roleCode,
            clubId: $clubFilter['clubId'],
            onlyGlobal: $clubFilter['onlyGlobal'],
            isActive: $isActive,
        );
        $allClubs = $this->clubs->findAllSimple();
        $roleCounts = $this->users->countByRole();

        $this->renderPlatformPage(
            template: 'platform/users',
            pageTitle: 'PanData Volley - Platform Users',
            activeNav: 'users',
            sectionTitle: 'Global Users Directory',
            sectionDescription: 'Inspect all platform accounts across clubs and manage activation status.',
            extraVariables: [
                'usersList' => $usersList,
                'allClubs' => $allClubs,
                'roleCounts' => $roleCounts,
                'currentUserId' => $actor->id,
                'filterQuery' => $search,
                'filterRole' => $roleParam,
                'filterClubId' => $clubFilter['raw'],
                'filterStatus' => $statusParam,
                'toggleCsrfToken' => $this->csrf->getToken('platform_toggle'),
            ],
        );
    }

    public function audit(): void
    {
        $this->guard->requireRoles(UserRole::SuperAdmin);

        $actionParam = trim((string) ($this->request->queryString('action', '') ?? ''));
        $clubFilter = $this->parseClubFilter($this->request->queryString('club_id', 'all'), allowGlobal: true);
        $search = trim((string) ($this->request->queryString('q', '') ?? ''));
        $limit = $this->request->queryInt('limit', 50, 1, 500) ?? 50;

        $entries = $this->auditLogs->findFiltered(
            action: $actionParam !== '' ? $actionParam : null,
            clubId: $clubFilter['clubId'],
            onlyGlobal: $clubFilter['onlyGlobal'],
            search: $search !== '' ? $search : null,
            limit: $limit,
        );
        $distinctActions = $this->auditLogs->findDistinctActions();
        $allClubs = $this->clubs->findAllSimple();

        $this->renderPlatformPage(
            template: 'platform/audit',
            pageTitle: 'PanData Volley - Platform Audit Logs',
            activeNav: 'audit',
            sectionTitle: 'Security Audit Logs',
            sectionDescription: 'Filter and review authentication, tenant lifecycle, and administrative events across the platform.',
            extraVariables: [
                'auditEntries' => $entries,
                'distinctActions' => $distinctActions,
                'allClubs' => $allClubs,
                'filterAction' => $actionParam,
                'filterClubId' => $clubFilter['raw'],
                'filterQuery' => $search,
                'filterLimit' => $limit,
            ],
        );
    }

    public function toggleClubApi(int $id): void
    {
        $actor = $this->guard->requireRoles(UserRole::SuperAdmin);
        $submittedToken = $this->request->header('x-csrf-token') ?? $this->request->postString('_csrf_token');
        $this->csrf->assertValid($submittedToken, 'platform_toggle');

        $updatedClub = $this->platformService->toggleClubActive($id, $actor, $this->request->clientIp);

        $this->json([
            'ok' => true,
            'club' => [
                'id' => $updatedClub->id,
                'name' => $updatedClub->name,
                'slug' => $updatedClub->slug,
                'isActive' => $updatedClub->isActive,
            ],
            'message' => $updatedClub->isActive
                ? sprintf('Club "%s" has been activated.', $updatedClub->name)
                : sprintf('Club "%s" has been deactivated.', $updatedClub->name),
        ]);
    }

    public function toggleUserApi(int $id): void
    {
        $actor = $this->guard->requireRoles(UserRole::SuperAdmin);
        $submittedToken = $this->request->header('x-csrf-token') ?? $this->request->postString('_csrf_token');
        $this->csrf->assertValid($submittedToken, 'platform_toggle');

        $updatedUser = $this->platformService->toggleUserActive($id, $actor, $this->request->clientIp);

        $this->json([
            'ok' => true,
            'user' => [
                'id' => $updatedUser->id,
                'fullName' => $updatedUser->fullName(),
                'email' => $updatedUser->email,
                'role' => $updatedUser->role->value,
                'isActive' => $updatedUser->isActive,
            ],
            'message' => $updatedUser->isActive
                ? sprintf('Account "%s" has been activated.', $updatedUser->email)
                : sprintf('Account "%s" has been deactivated.', $updatedUser->email),
        ]);
    }

    protected function requiredRole(): UserRole
    {
        return UserRole::SuperAdmin;
    }

    protected function navAriaLabel(): string
    {
        return 'Platform primary navigation';
    }

    protected function navigationItems(): array
    {
        return [
            ['key' => 'home', 'label' => 'Overview', 'href' => '/platform', 'icon' => 'fa-gauge-high'],
            ['key' => 'clubs', 'label' => 'Clubs', 'href' => '/platform/clubs', 'icon' => 'fa-building'],
            ['key' => 'admins', 'label' => 'Club Admins', 'mobileLabel' => 'Admins', 'href' => '/platform/admins', 'icon' => 'fa-user-shield'],
            ['key' => 'users', 'label' => 'Users', 'href' => '/platform/users', 'icon' => 'fa-users'],
            ['key' => 'audit', 'label' => 'Audit Logs', 'mobileLabel' => 'Audit', 'href' => '/platform/audit', 'icon' => 'fa-clipboard-list'],
        ];
    }

    /**
     * @param array<string, mixed> $extraVariables
     */
    private function renderPlatformPage(
        string $template,
        string $pageTitle,
        string $activeNav,
        string $sectionTitle,
        string $sectionDescription,
        array $extraVariables = [],
        int $statusCode = 200,
    ): void {
        $this->renderRolePage(
            template: $template,
            pageTitle: $pageTitle,
            activeNav: $activeNav,
            sectionTitle: $sectionTitle,
            sectionDescription: $sectionDescription,
            extraVariables: array_merge([
                'stylesheets' => ['/css/app-shell.css', '/css/platform.css'],
                'scripts' => ['/js/app-nav.js', '/js/platform-admin.js'],
            ], $extraVariables),
            statusCode: $statusCode,
        );
    }

    /**
     * @param array<string, string> $formErrors
     * @param array<string, string> $formValues
     */
    private function renderClubsPage(
        string $search,
        string $statusParam,
        ?bool $isActive,
        array $formErrors = [],
        array $formValues = [],
        ?string $errorMessage = null,
        int $statusCode = 200,
    ): void {
        $clubOverviews = $this->clubs->findOverviewList(
            search: $search !== '' ? $search : null,
            isActive: $isActive,
        );
        $summary = $this->clubs->getPlatformSummary();
        $flashSuccess = $this->session->consumeFlash('platform_flash_success');
        $flashError = $errorMessage ?? $this->session->consumeFlash('platform_flash_error');

        $this->renderPlatformPage(
            template: 'platform/clubs',
            pageTitle: 'PanData Volley - Platform Clubs',
            activeNav: 'clubs',
            sectionTitle: 'Clubs Management',
            sectionDescription: 'Search tenant clubs, provision a club with its initial Club Admin atomically, and toggle club availability.',
            extraVariables: [
                'clubOverviews' => $clubOverviews,
                'summary' => $summary,
                'filterQuery' => $search,
                'filterStatus' => $statusParam,
                'formErrors' => $formErrors,
                'formValues' => $formValues,
                'flashSuccess' => is_string($flashSuccess) ? $flashSuccess : null,
                'flashError' => is_string($flashError) ? $flashError : null,
                'createClubCsrfToken' => $this->csrf->getToken('platform_club_create'),
                'toggleCsrfToken' => $this->csrf->getToken('platform_toggle'),
            ],
            statusCode: $statusCode,
        );
    }

    /**
     * @param array<string, string> $clubFormErrors
     * @param array<string, string> $clubFormValues
     * @param array<string, string> $adminFormErrors
     * @param array<string, string> $adminFormValues
     */
    private function renderClubDetailPage(
        int $clubId,
        array $clubFormErrors = [],
        array $clubFormValues = [],
        array $adminFormErrors = [],
        array $adminFormValues = [],
        ?string $errorMessage = null,
        int $statusCode = 200,
    ): void {
        $club = $this->clubs->findById($clubId);
        $clubOverview = $this->clubs->findOverviewById($clubId);
        if ($club === null || $clubOverview === null) {
            throw new NotFoundException('Club not found.');
        }

        $actor = $this->guard->requireRoles(UserRole::SuperAdmin);
        $clubUsers = $this->users->findByClubId($clubId);
        $clubAuditLogs = $this->auditLogs->findFiltered(clubId: $clubId, limit: 20);
        $flashSuccess = $this->session->consumeFlash('platform_flash_success');
        $flashError = $errorMessage ?? $this->session->consumeFlash('platform_flash_error');
        $provisionedCredentials = $this->session->consumeFlash('platform_provisioned_credentials');

        $defaultClubValues = [
            'name' => $club->name,
            'short_name' => $club->shortName,
            'slug' => $club->slug,
            'city' => $club->city,
            'league' => $club->league ?? '',
        ];

        $this->renderPlatformPage(
            template: 'platform/club-detail',
            pageTitle: sprintf('PanData Volley - %s', $club->name),
            activeNav: 'clubs',
            sectionTitle: $club->name,
            sectionDescription: sprintf('Tenant profile, club staff & player roster, and recent audit activity (%s).', $club->slug),
            extraVariables: [
                'club' => $club,
                'clubOverview' => $clubOverview,
                'clubUsers' => $clubUsers,
                'clubAuditLogs' => $clubAuditLogs,
                'currentUserId' => $actor->id,
                'clubFormErrors' => $clubFormErrors,
                'clubFormValues' => array_merge($defaultClubValues, $clubFormValues),
                'adminFormErrors' => $adminFormErrors,
                'adminFormValues' => $adminFormValues,
                'flashSuccess' => is_string($flashSuccess) ? $flashSuccess : null,
                'flashError' => is_string($flashError) ? $flashError : null,
                'provisionedCredentials' => is_array($provisionedCredentials) ? $provisionedCredentials : null,
                'updateClubCsrfToken' => $this->csrf->getToken('platform_club_update'),
                'createAdminCsrfToken' => $this->csrf->getToken('platform_admin_create'),
                'toggleCsrfToken' => $this->csrf->getToken('platform_toggle'),
            ],
            statusCode: $statusCode,
        );
    }

    /**
     * @param array<string, string> $formErrors
     * @param array<string, string> $formValues
     */
    private function renderAdminsPage(
        string $search,
        string $clubIdParam,
        ?int $clubId,
        string $statusParam,
        ?bool $isActive,
        array $formErrors = [],
        array $formValues = [],
        ?string $errorMessage = null,
        int $statusCode = 200,
    ): void {
        $actor = $this->guard->requireRoles(UserRole::SuperAdmin);
        $clubAdmins = $this->users->findFiltered(
            search: $search !== '' ? $search : null,
            roleCode: UserRole::ClubAdmin->value,
            clubId: $clubId,
            isActive: $isActive,
        );
        $allClubs = $this->clubs->findAllSimple();
        $flashSuccess = $this->session->consumeFlash('platform_flash_success');
        $flashError = $errorMessage ?? $this->session->consumeFlash('platform_flash_error');
        $provisionedCredentials = $this->session->consumeFlash('platform_provisioned_credentials');

        $this->renderPlatformPage(
            template: 'platform/admins',
            pageTitle: 'PanData Volley - Club Administrators',
            activeNav: 'admins',
            sectionTitle: 'Club Administrators',
            sectionDescription: 'Provision additional Club Admin accounts for existing clubs and manage administrator access.',
            extraVariables: [
                'clubAdmins' => $clubAdmins,
                'allClubs' => $allClubs,
                'currentUserId' => $actor->id,
                'filterQuery' => $search,
                'filterClubId' => $clubIdParam,
                'filterStatus' => $statusParam,
                'formErrors' => $formErrors,
                'formValues' => $formValues,
                'flashSuccess' => is_string($flashSuccess) ? $flashSuccess : null,
                'flashError' => is_string($flashError) ? $flashError : null,
                'provisionedCredentials' => is_array($provisionedCredentials) ? $provisionedCredentials : null,
                'createAdminCsrfToken' => $this->csrf->getToken('platform_admin_create'),
                'toggleCsrfToken' => $this->csrf->getToken('platform_toggle'),
            ],
            statusCode: $statusCode,
        );
    }

    private function flashProvisionedResult(ProvisionedAdminResult $result, string $successMessage): void
    {
        $this->session->flash('platform_flash_success', $successMessage);
        $this->session->flash('platform_provisioned_credentials', [
            'clubName' => $result->club->name,
            'fullName' => $result->adminUser->fullName(),
            'email' => $result->adminUser->email,
            'temporaryPassword' => $result->temporaryPassword,
            'inviteToken' => $result->inviteToken,
            'inviteExpiresAt' => $result->inviteExpiresAt->format('Y-m-d H:i T'),
            'inviteEmailSent' => $result->inviteEmailSent,
            'inviteUrl' => $result->inviteUrl,
        ]);
    }

    private function parseStatusFilter(string $status): ?bool
    {
        return match ($status) {
            '', 'all' => null,
            'active' => true,
            'inactive' => false,
            default => throw new BadRequestException('Query parameter "status" must be all, active, or inactive.'),
        };
    }

    /**
     * @return array{raw: string, clubId: ?int, onlyGlobal: bool}
     */
    private function parseClubFilter(?string $rawValue, bool $allowGlobal): array
    {
        $normalized = strtolower(trim((string) ($rawValue ?? 'all')));
        if ($normalized === '' || $normalized === 'all') {
            return ['raw' => 'all', 'clubId' => null, 'onlyGlobal' => false];
        }

        if ($allowGlobal && $normalized === 'global') {
            return ['raw' => 'global', 'clubId' => null, 'onlyGlobal' => true];
        }

        $parsed = filter_var($normalized, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($parsed === false) {
            throw new BadRequestException('Query parameter "club_id" must be a valid club identifier.');
        }

        return ['raw' => (string) $parsed, 'clubId' => $parsed, 'onlyGlobal' => false];
    }

    private function parseRoleFilter(string $role): ?string
    {
        if ($role === '' || $role === 'all') {
            return null;
        }

        $allowed = array_map(static fn (UserRole $r): string => $r->value, UserRole::cases());
        if (!in_array($role, $allowed, true)) {
            throw new BadRequestException('Query parameter "role" is not a recognized user role.');
        }

        return $role;
    }

    /**
     * @return array{path: string, clubId: int}|null
     */
    private function sanitizeClubDetailRedirect(string $rawPath): ?array
    {
        $trimmed = trim($rawPath);
        if (preg_match('~^/platform/clubs/([1-9]\d*)$~', $trimmed, $matches) !== 1) {
            return null;
        }

        $clubId = (int) $matches[1];
        if ($this->clubs->findById($clubId) === null) {
            return null;
        }

        return ['path' => $trimmed, 'clubId' => $clubId];
    }
}
