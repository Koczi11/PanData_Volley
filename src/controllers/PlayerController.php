<?php

declare(strict_types=1);

namespace App\Controller;

use App\Enum\UserRole;

final class PlayerController extends BaseClubController
{
    public function index(): void
    {
        $user = $this->requireClubUser();
        $dashboard = $this->clubDashboardService->buildPlayerDashboard($user);

        $this->renderClubHome(
            user: $user,
            template: 'player/home',
            pageTitle: 'PanData Volley - Player Portal',
            sectionTitle: 'Player Portal',
            sectionDescription: 'Track your personal match performance, seasonal statistics, and tagged video clips.',
            dashboard: $dashboard,
        );
    }

    protected function matchesPageMeta(): array
    {
        return [
            'pageTitle' => 'PanData Volley - Player Matches',
            'sectionTitle' => 'Club Matches & Video',
            'sectionDescription' => 'Browse club fixtures, inspect set results, and watch linked YouTube Unlisted match recordings.',
        ];
    }

    protected function analyticsPageMeta(): array
    {
        return [
            'pageTitle' => 'PanData Volley - Player Analytics',
            'sectionTitle' => 'Match Analytics',
            'sectionDescription' => 'Inspect your personal match cards, seasonal performance metrics, and tagged video clips.',
        ];
    }

    protected function requiredRole(): UserRole
    {
        return UserRole::Player;
    }

    protected function navAriaLabel(): string
    {
        return 'Player primary navigation';
    }

    protected function navigationItems(): array
    {
        return [
            ['key' => 'home', 'label' => 'Home', 'href' => '/player', 'icon' => 'fa-house'],
            ['key' => 'schedule', 'label' => 'Schedule', 'href' => '/player/schedule', 'icon' => 'fa-calendar-days'],
            ['key' => 'matches', 'label' => 'Matches', 'href' => '/player/matches', 'icon' => 'fa-volleyball'],
            ['key' => 'analytics', 'label' => 'Analytics', 'href' => '/player/analytics', 'icon' => 'fa-chart-line'],
        ];
    }
}
