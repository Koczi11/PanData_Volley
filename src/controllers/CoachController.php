<?php

declare(strict_types=1);

namespace App\Controller;

use App\Enum\UserRole;

final class CoachController extends BaseClubController
{
    public function index(): void
    {
        $this->renderRolePage(
            template: 'coach/home',
            pageTitle: 'PanData Volley - Coach Workspace',
            activeNav: 'home',
            sectionTitle: 'Coach Workspace',
            sectionDescription: 'Prepare match lineups, review squad readiness, and study tactical performance.',
        );
    }

    public function schedule(): void
    {
        $this->renderRolePage(
            template: 'shared/section',
            pageTitle: 'PanData Volley - Team Schedule',
            activeNav: 'schedule',
            sectionTitle: 'Team Schedule',
            sectionDescription: 'Plan and manage club trainings, video sessions, and upcoming match fixtures.',
        );
    }

    public function players(): void
    {
        $this->renderRolePage(
            template: 'shared/section',
            pageTitle: 'PanData Volley - Club Players',
            activeNav: 'players',
            sectionTitle: 'Club Players',
            sectionDescription: 'Inspect player positions, physical metrics, seasonal performance, and availability across your squad.',
        );
    }

    protected function matchesPageMeta(): array
    {
        return [
            'pageTitle' => 'PanData Volley - Coach Matches',
            'sectionTitle' => 'Match Preparation & Video',
            'sectionDescription' => 'Review fixtures, switch camera angles on YouTube Unlisted recordings, and manage scouting video links.',
        ];
    }

    protected function analyticsPageMeta(): array
    {
        return [
            'pageTitle' => 'PanData Volley - Coach Analytics',
            'sectionTitle' => 'Tactical Analytics',
            'sectionDescription' => 'Select a match to open the guided rally analysis studio or inspect tactical match reports.',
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
