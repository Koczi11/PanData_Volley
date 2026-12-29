<?php

declare(strict_types=1);

namespace App\Controller;

use App\Enum\UserRole;

final class AdminController extends BaseClubController
{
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
        $this->renderRolePage(
            template: 'shared/section',
            pageTitle: 'PanData Volley - Club Settings',
            activeNav: 'club',
            sectionTitle: 'Club Profile',
            sectionDescription: 'Configure club identity, league details, and roster availability for your organization.',
        );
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
}
