<?php

declare(strict_types=1);

namespace App\Controller;

use App\Enum\UserRole;
use App\Http\Request;
use App\Model\User;
use App\Security\AccessGuard;
use App\Security\CsrfTokenManager;
use App\Security\SessionManager;
use App\Service\AccountProfileService;
use App\Service\AccountProfileValidationException;

abstract class BaseRoleController extends AppController
{
    public function __construct(
        protected readonly AccessGuard $guard,
        protected readonly CsrfTokenManager $csrf,
        protected readonly SessionManager $session,
        protected readonly Request $request,
        protected readonly AccountProfileService $accountProfileService,
    ) {
    }

    public function profile(): void
    {
        $user = $this->guard->requireRoles($this->requiredRole());
        $this->renderProfilePage($user);
    }

    public function updateProfile(): void
    {
        $user = $this->guard->requireRoles($this->requiredRole());
        $submittedToken = $this->request->header('x-csrf-token') ?? $this->request->postString('_csrf_token');
        $this->csrf->assertValid($submittedToken, 'profile_update');

        $action = strtolower(trim($this->request->postString('profile_action', 'details')));
        $firstName = $this->request->postString('first_name');
        $lastName = $this->request->postString('last_name');
        $avatarFile = $this->request->uploadedFile('avatar');

        try {
            if ($action === 'avatar') {
                $this->accountProfileService->updateAvatar($user, $avatarFile, $this->request->clientIp);
                $this->session->flash('account_profile_flash_success', $this->trans('flash.profile_avatar_updated'));
            } elseif ($action === 'remove_avatar') {
                $this->accountProfileService->removeAvatar($user, $this->request->clientIp);
                $this->session->flash('account_profile_flash_success', $this->trans('flash.profile_avatar_removed'));
            } else {
                $this->accountProfileService->updateProfile(
                    actor: $user,
                    firstName: $firstName,
                    lastName: $lastName,
                    avatarFile: $avatarFile,
                    ipAddress: $this->request->clientIp,
                );
                $this->session->flash('account_profile_flash_success', $this->trans('flash.profile_updated'));
            }
        } catch (AccountProfileValidationException $exception) {
            $profileValues = $action === 'details'
                ? ['first_name' => $firstName, 'last_name' => $lastName]
                : [];

            $translatedErrors = array_map(fn (string $msg): string => $this->transMsg($msg), $exception->errors);
            $this->renderProfilePage(
                user: $user,
                profileValues: $profileValues,
                profileErrors: $translatedErrors,
                errorMessage: $this->transMsg($exception->getMessage()),
                statusCode: 422,
            );
            return;
        }

        $this->redirect($this->requiredRole()->homePath() . '/profile', 303);
    }

    public function updatePassword(): void
    {
        $user = $this->guard->requireRoles($this->requiredRole());
        $submittedToken = $this->request->header('x-csrf-token') ?? $this->request->postString('_csrf_token');
        $this->csrf->assertValid($submittedToken, 'profile_password');

        $currentPassword = $this->request->postString('current_password');
        $newPassword = $this->request->postString('new_password');
        $confirmPassword = $this->request->postString('confirm_password');

        try {
            $this->accountProfileService->changePassword(
                actor: $user,
                currentPassword: $currentPassword,
                newPassword: $newPassword,
                confirmPassword: $confirmPassword,
                ipAddress: $this->request->clientIp,
            );
        } catch (AccountProfileValidationException $exception) {
            $translatedErrors = array_map(fn (string $msg): string => $this->transMsg($msg), $exception->errors);
            $this->renderProfilePage(
                user: $user,
                passwordErrors: $translatedErrors,
                openPasswordForm: true,
                errorMessage: $this->transMsg($exception->getMessage()),
                statusCode: 422,
            );
            return;
        }

        $this->session->regenerate();
        $this->csrf->regenerateToken('profile_password');
        $this->csrf->regenerateToken('profile_update');
        $this->session->flash('account_profile_flash_success', $this->trans('flash.profile_password_updated'));
        $this->redirect($this->requiredRole()->homePath() . '/profile', 303);
    }

    abstract protected function requiredRole(): UserRole;

    abstract protected function navAriaLabel(): string;

    /**
     * @return list<array{key: string, label: string, href: string, icon: string, mobileLabel?: string}>
     */
    abstract protected function navigationItems(): array;

    protected function consoleLabel(): string
    {
        return $this->requiredRole()->consoleLabel();
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildShellVariables(
        User $user,
        string $pageTitle,
        string $activeNav,
        string $sectionTitle,
        string $sectionDescription,
    ): array {
        $role = $this->requiredRole();

        return [
            'pageTitle' => $pageTitle,
            'pageLang' => $this->currentLocale(),
            'useAppNavbar' => true,
            'stylesheets' => ['/css/app-shell.css'],
            'scripts' => ['/js/app-nav.js'],
            'routePrefix' => $role->homePath(),
            'brandHref' => $role->homePath(),
            'profileHref' => $role->homePath() . '/profile',
            'consoleLabel' => $this->trans('console.' . $role->value),
            'navAriaLabel' => $this->trans('nav.aria.' . ($role === UserRole::SuperAdmin ? 'platform' : $role->value)),
            'navItems' => $this->navigationItems(),
            'activeNav' => $activeNav,
            'userEmail' => $user->email,
            'userFullName' => $user->fullName(),
            'userInitials' => $this->computeUserInitials($user),
            'userAvatarPath' => $user->avatarPath,
            'userRoleLabel' => $this->trans('role.' . $user->role->value),
            'clubName' => $user->clubName,
            'logoutCsrfToken' => $this->csrf->getToken('logout'),
            'headerBackHref' => null,
            'headerBackLabel' => $this->trans('nav.back'),
            'hideMobileBottomNav' => false,
            'sectionTitle' => $sectionTitle,
            'sectionDescription' => $sectionDescription,
        ];
    }

    /**
     * @param array<string, mixed> $extraVariables
     */
    protected function renderRolePage(
        string $template,
        string $pageTitle,
        string $activeNav,
        string $sectionTitle,
        string $sectionDescription,
        array $extraVariables = [],
        int $statusCode = 200,
    ): void {
        $user = $this->guard->requireRoles($this->requiredRole());

        $this->render(
            $template,
            array_merge(
                $this->buildShellVariables($user, $pageTitle, $activeNav, $sectionTitle, $sectionDescription),
                $extraVariables,
            ),
            $statusCode,
        );
    }

    /**
     * @param array<string, string> $profileValues
     * @param array<string, string> $profileErrors
     * @param array<string, string> $passwordErrors
     */
    private function renderProfilePage(
        User $user,
        array $profileValues = [],
        array $profileErrors = [],
        array $passwordErrors = [],
        bool $openPasswordForm = false,
        ?string $errorMessage = null,
        int $statusCode = 200,
    ): void {
        $role = $this->requiredRole();
        $prefix = $role->homePath();
        $flashSuccess = $this->session->consumeFlash('account_profile_flash_success');
        $flashError = $errorMessage ?? $this->session->consumeFlash('account_profile_flash_error');

        $resolvedProfileValues = array_merge([
            'first_name' => $user->firstName,
            'last_name' => $user->lastName,
        ], $profileValues);

        $this->render(
            'shared/account-profile',
            array_merge(
                $this->buildShellVariables(
                    $user,
                    $this->trans('profile.page_title'),
                    'profile',
                    $this->trans('profile.title'),
                    $this->trans('profile.subtitle'),
                ),
                [
                    'stylesheets' => ['/css/app-shell.css', '/css/profile.css'],
                    'scripts' => ['/js/app-nav.js', '/js/profile.js'],
                    'headerBackHref' => $prefix,
                    'headerBackLabel' => $this->trans('nav.back_to_workspace'),
                    'hideMobileBottomNav' => true,
                    'user' => $user,
                    'profileActionUrl' => $prefix . '/profile',
                    'passwordActionUrl' => $prefix . '/profile/password',
                    'profileCsrfToken' => $this->csrf->getToken('profile_update'),
                    'passwordCsrfToken' => $this->csrf->getToken('profile_password'),
                    'profileValues' => $resolvedProfileValues,
                    'profileErrors' => $profileErrors,
                    'passwordErrors' => $passwordErrors,
                    'openPasswordForm' => $openPasswordForm,
                    'flashSuccess' => is_string($flashSuccess) ? $flashSuccess : null,
                    'flashError' => is_string($flashError) ? $flashError : null,
                ],
            ),
            $statusCode,
        );
    }

    private function computeUserInitials(User $user): string
    {
        $first = trim($user->firstName);
        $last = trim($user->lastName);
        $initials = '';

        if ($first !== '') {
            $initials .= mb_substr($first, 0, 1);
        }
        if ($last !== '') {
            $initials .= mb_substr($last, 0, 1);
        }
        if ($initials === '') {
            $initials = mb_substr(trim($user->email), 0, 1);
        }

        return $initials !== '' ? mb_strtoupper($initials) : 'U';
    }
}
