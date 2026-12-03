<?php

declare(strict_types=1);

namespace App\Controller;

use App\Enum\UserRole;

final class PlayerController extends BaseRoleController
{
    public function index(): void
    {
        $this->renderRolePage(
            template: 'player/home',
            pageTitle: 'PanData Volley - Player Portal',
            activeNav: 'home',
            sectionTitle: 'Player Portal',
            sectionDescription: 'Track your personal match performance, seasonal statistics, and tagged video clips.',
        );
    }

    public function schedule(): void
    {
        $this->renderRolePage(
            template: 'shared/section',
            pageTitle: 'PanData Volley - Team Schedule',
            activeNav: 'schedule',
            sectionTitle: 'Team Schedule',
            sectionDescription: 'View upcoming club trainings, video sessions, and scheduled matches in read-only mode.',
        );
    }

    public function matches(): void
    {
        $this->renderRolePage(
            template: 'shared/section',
            pageTitle: 'PanData Volley - Player Matches',
            activeNav: 'matches',
            sectionTitle: 'My Matches',
            sectionDescription: 'View club fixtures, match results, and sets played during the season.',
        );
    }

    public function analytics(): void
    {
        $this->renderRolePage(
            template: 'shared/section',
            pageTitle: 'PanData Volley - Player Analytics',
            activeNav: 'analytics',
            sectionTitle: 'Match Analytics',
            sectionDescription: 'Inspect your personal match cards, seasonal performance metrics, and tagged video clips.',
        );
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
            ['key' => 'home', 'label' => 'Home', 'href' => '/player'],
            ['key' => 'schedule', 'label' => 'Schedule', 'href' => '/player/schedule'],
            ['key' => 'matches', 'label' => 'Matches', 'href' => '/player/matches'],
            ['key' => 'analytics', 'label' => 'Analytics', 'href' => '/player/analytics'],
        ];
    }
}
