<?php

declare(strict_types=1);

namespace App\Controller;

use App\Enum\UserRole;
use App\Model\User;
use App\Security\AccessGuard;
use App\Security\CsrfTokenManager;

abstract class BaseRoleController extends AppController
{
    public function __construct(
        protected readonly AccessGuard $guard,
        protected readonly CsrfTokenManager $csrf,
    ) {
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
            'pageLang' => 'en',
            'useAppNavbar' => true,
            'stylesheets' => ['/css/app-shell.css'],
            'scripts' => ['/js/app-nav.js'],
            'routePrefix' => $role->homePath(),
            'brandHref' => $role->homePath(),
            'profileHref' => $role->homePath() . '/profile',
            'consoleLabel' => $this->consoleLabel(),
            'navAriaLabel' => $this->navAriaLabel(),
            'navItems' => $this->navigationItems(),
            'activeNav' => $activeNav,
            'userEmail' => $user->email,
            'userFullName' => $user->fullName(),
            'userInitials' => $this->computeUserInitials($user),
            'userAvatarPath' => $user->avatarPath,
            'userRoleLabel' => $user->role->label(),
            'clubName' => $user->clubName,
            'logoutCsrfToken' => $this->csrf->getToken('logout'),
            'headerBackHref' => null,
            'headerBackLabel' => 'Back',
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
