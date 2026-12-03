<?php

declare(strict_types=1);

namespace App\Controller;

use App\Enum\UserRole;

final class AnalystController extends BaseRoleController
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

    public function matches(): void
    {
        $this->renderRolePage(
            template: 'shared/section',
            pageTitle: 'PanData Volley - Analyst Matches',
            activeNav: 'matches',
            sectionTitle: 'Match Recordings & Telemetry',
            sectionDescription: 'Browse club fixtures, watch linked YouTube recordings, and manage match video links.',
        );
    }

    public function analytics(): void
    {
        $this->renderRolePage(
            template: 'shared/section',
            pageTitle: 'PanData Volley - Match Analytics',
            activeNav: 'analytics',
            sectionTitle: 'Match Analytics',
            sectionDescription: 'Launch guided rally coding studio sessions and review published match telemetry reports.',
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
            ['key' => 'home', 'label' => 'Home', 'href' => '/analyst'],
            ['key' => 'schedule', 'label' => 'Schedule', 'href' => '/analyst/schedule'],
            ['key' => 'matches', 'label' => 'Matches', 'href' => '/analyst/matches'],
            ['key' => 'analytics', 'label' => 'Analytics', 'href' => '/analyst/analytics'],
            ['key' => 'players', 'label' => 'Players', 'href' => '/analyst/players'],
        ];
    }
}
