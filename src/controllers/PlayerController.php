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
            pageTitle: $this->trans('home.page_title.player'),
            sectionTitle: $this->trans('home.role_badge.player'),
            sectionDescription: $this->trans('home.section_desc.player'),
            dashboard: $dashboard,
        );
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
