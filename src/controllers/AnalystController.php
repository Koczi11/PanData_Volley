<?php

declare(strict_types=1);

namespace App\Controller;

use App\Enum\UserRole;

final class AnalystController extends BaseClubController
{
    public function index(): void
    {
        $this->renderRolePage(
            template: 'analyst/home',
            pageTitle: 'PanData Volley - Analyst Workspace',
            activeNav: 'home',
            sectionTitle: 'Analyst Workspace',
            sectionDescription: 'Code volleyball rallies, synchronize match video timestamps, and publish telemetry reports.',
        );
    }

    public function schedule(): void
    {
        $this->renderRolePage(
            template: 'shared/section',
            pageTitle: 'PanData Volley - Club Schedule',
            activeNav: 'schedule',
            sectionTitle: 'Club Schedule',
            sectionDescription: 'View upcoming club trainings, video review sessions, and scheduled fixtures in read-only mode.',
        );
    }

    public function players(): void
    {
        $this->renderRolePage(
            template: 'shared/section',
            pageTitle: 'PanData Volley - Club Players',
            activeNav: 'players',
            sectionTitle: 'Club Players',
            sectionDescription: 'Review the club roster, player profiles, and seasonal statistical summaries.',
        );
    }

    protected function matchesPageMeta(): array
    {
        return [
            'pageTitle' => 'PanData Volley - Analyst Matches',
            'sectionTitle' => 'Match Recordings & Telemetry',
            'sectionDescription' => 'Browse club fixtures, watch linked YouTube Unlisted recordings, and manage match video links.',
        ];
    }

    protected function analyticsPageMeta(): array
    {
        return [
            'pageTitle' => 'PanData Volley - Match Analytics',
            'sectionTitle' => 'Match Analytics',
            'sectionDescription' => 'Launch guided rally coding studio sessions and review published match telemetry reports.',
        ];
    }

    protected function requiredRole(): UserRole
    {
        return UserRole::Analyst;
    }

    protected function navAriaLabel(): string
    {
        return 'Analyst primary navigation';
    }

    protected function navigationItems(): array
    {
        return [
            ['key' => 'home', 'label' => 'Home', 'href' => '/analyst', 'icon' => 'fa-house'],
            ['key' => 'schedule', 'label' => 'Schedule', 'href' => '/analyst/schedule', 'icon' => 'fa-calendar-days'],
            ['key' => 'matches', 'label' => 'Matches', 'href' => '/analyst/matches', 'icon' => 'fa-volleyball'],
            ['key' => 'analytics', 'label' => 'Analytics', 'href' => '/analyst/analytics', 'icon' => 'fa-chart-line'],
            ['key' => 'players', 'label' => 'Players', 'href' => '/analyst/players', 'icon' => 'fa-users'],
        ];
    }
}
