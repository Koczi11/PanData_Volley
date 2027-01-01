<?php

declare(strict_types=1);

namespace App\Controller;

use App\Enum\UserRole;

final class CoachController extends BaseClubController
{
    public function index(): void
    {
        $user = $this->requireClubUser();
        $dashboard = $this->clubDashboardService->buildCoachDashboard($user);

        $this->renderClubHome(
            user: $user,
            template: 'coach/home',
            pageTitle: $this->trans('home.page_title.coach'),
            sectionTitle: $this->trans('home.role_badge.coach'),
            sectionDescription: $this->trans('home.section_desc.coach'),
            dashboard: $dashboard,
        );
    }

    public function players(): void
    {
        $this->renderPlayersDirectory();
    }

    protected function playersPageMeta(): array
    {
        return [
            'pageTitle' => $this->trans('players.page_title'),
            'sectionTitle' => $this->trans('players.title'),
            'sectionDescription' => $this->trans('players.section_desc'),
        ];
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
        return UserRole::Coach;
    }

    protected function navAriaLabel(): string
    {
        return 'Coach primary navigation';
    }

    protected function navigationItems(): array
    {
        return [
            ['key' => 'home', 'label' => 'Home', 'href' => '/coach', 'icon' => 'fa-house'],
            ['key' => 'schedule', 'label' => 'Schedule', 'href' => '/coach/schedule', 'icon' => 'fa-calendar-days'],
            ['key' => 'matches', 'label' => 'Matches', 'href' => '/coach/matches', 'icon' => 'fa-volleyball'],
            ['key' => 'analytics', 'label' => 'Analytics', 'href' => '/coach/analytics', 'icon' => 'fa-chart-line'],
            ['key' => 'players', 'label' => 'Players', 'href' => '/coach/players', 'icon' => 'fa-users'],
        ];
    }
}
