<?php

declare(strict_types=1);

namespace App\Service;

use App\Http\ForbiddenException;
use App\Model\User;
use App\Repository\ClubRepositoryInterface;
use App\Repository\MatchAnalysisRepositoryInterface;
use App\Repository\MatchRepositoryInterface;
use App\Repository\ScheduleRepositoryInterface;
use App\Repository\UserRepositoryInterface;

final class ClubDashboardService
{
    public function __construct(
        private readonly ClubRepositoryInterface $clubs,
        private readonly UserRepositoryInterface $users,
        private readonly MatchRepositoryInterface $matches,
        private readonly ScheduleRepositoryInterface $scheduleEvents,
        private readonly MatchAnalysisRepositoryInterface $matchAnalysis,
        private readonly ScheduleService $scheduleService,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function buildAdminDashboard(User $user): array
    {
        $clubId = $this->requireClubId($user);
        $club = $this->clubs->findById($clubId);
        $clubName = $club?->name ?? $user->clubName ?? 'Club';
        $clubShortName = $club?->shortName ?? strtoupper(mb_substr($clubName, 0, 3));

        $overview = $this->clubs->findOverviewById($clubId);
        $activeUsersCount = count($this->users->findFiltered(clubId: $clubId, isActive: true));

        return [
            'hero' => [
                'badge' => 'CLUB ADMINISTRATION',
                'desktopTitle' => 'Welcome, ' . $user->fullName(),
                'mobileTitle' => $user->fullName(),
                'mobileSubtitle' => 'Club Admin · ' . $clubName,
                'metaTiles' => [
                    [
                        'label' => 'ROLE',
                        'value' => 'Club Admin',
                        'href' => null,
                        'accent' => false,
                        'muted' => false,
                    ],
                    [
                        'label' => 'CLUB',
                        'value' => $clubName,
                        'href' => null,
                        'accent' => false,
                        'muted' => false,
                    ],
                ],
            ],
            'clubOverview' => [
                'clubName' => $clubName,
                'clubShortName' => $clubShortName,
                'clubLogoPath' => $club?->logoPath,
                'coachesCount' => $overview?->coachesCount ?? 0,
                'analystsCount' => $overview?->analystsCount ?? 0,
                'playersCount' => $overview?->playersCount ?? 0,
                'activeUsersCount' => $activeUsersCount,
            ],
            'desktopShortcuts' => [
                [
                    'category' => 'MATCHES',
                    'title' => 'Watch Match Video',
                    'href' => '/admin/matches',
                    'icon' => 'matches',
                    'tone' => 'info',
                ],
                [
                    'category' => 'ANALYTICS',
                    'title' => 'Match Report',
                    'href' => '/admin/analytics',
                    'icon' => 'analytics',
                    'tone' => 'secondary',
                ],
                [
                    'category' => 'ACCOUNTS',
                    'title' => 'Manage Club Accounts',
                    'href' => '/admin/accounts',
                    'icon' => 'accounts',
                    'tone' => 'primary',
                ],
            ],
            'mobileShortcuts' => [
                [
                    'title' => 'Club Info',
                    'subtitle' => $clubName,
                    'href' => '/admin/club',
                    'icon' => 'club',
                    'tone' => 'primary',
                ],
                [
                    'title' => 'Accounts',
                    'subtitle' => sprintf('%d Active %s', $activeUsersCount, $activeUsersCount === 1 ? 'User' : 'Users'),
                    'href' => '/admin/accounts',
                    'icon' => 'accounts',
                    'tone' => 'info',
                ],
                [
                    'title' => 'Matches',
                    'subtitle' => 'Watch Match Video',
                    'href' => '/admin/matches',
                    'icon' => 'matches',
                    'tone' => 'primary',
                ],
                [
                    'title' => 'Analytics',
                    'subtitle' => 'Match Report',
                    'href' => '/admin/analytics',
                    'icon' => 'analytics',
                    'tone' => 'secondary',
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildCoachDashboard(User $user): array
    {
        $clubId = $this->requireClubId($user);
        $club = $this->clubs->findById($clubId);
        $clubName = $club?->name ?? $user->clubName ?? 'Club';

        return [
            'hero' => [
                'badge' => 'COACH CONSOLE',
                'desktopTitle' => 'Welcome, ' . $user->fullName(),
                'mobileTitle' => $user->fullName(),
                'mobileSubtitle' => 'Coach · ' . $clubName,
                'metaTiles' => [
                    [
                        'label' => 'ROLE',
                        'value' => 'Coach',
                        'href' => null,
                        'accent' => false,
                        'muted' => false,
                    ],
                    [
                        'label' => 'CLUB',
                        'value' => $clubName,
                        'href' => null,
                        'accent' => false,
                        'muted' => false,
                    ],
                    $this->resolveNextMatchTile($clubId, '/coach'),
                ],
            ],
            'weeklySchedule' => $this->buildWeeklySchedule($clubId, $clubName),
            'desktopShortcuts' => $this->buildStandardDesktopShortcuts('/coach', 'Match Report'),
            'mobileShortcuts' => $this->buildStandardMobileShortcuts('/coach'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildAnalystDashboard(User $user): array
    {
        $clubId = $this->requireClubId($user);
        $club = $this->clubs->findById($clubId);
        $clubName = $club?->name ?? $user->clubName ?? 'Club';

        return [
            'hero' => [
                'badge' => 'ANALYST',
                'desktopTitle' => 'Welcome, ' . $user->fullName(),
                'mobileTitle' => $user->fullName(),
                'mobileSubtitle' => 'Analyst · ' . $clubName,
                'metaTiles' => [
                    [
                        'label' => 'ROLE',
                        'value' => 'Analyst',
                        'href' => null,
                        'accent' => false,
                        'muted' => false,
                    ],
                    [
                        'label' => 'CLUB',
                        'value' => $clubName,
                        'href' => null,
                        'accent' => false,
                        'muted' => false,
                    ],
                ],
            ],
            'weeklySchedule' => $this->buildWeeklySchedule($clubId, $clubName),
            'desktopShortcuts' => $this->buildStandardDesktopShortcuts('/analyst', 'Match Report'),
            'mobileShortcuts' => $this->buildStandardMobileShortcuts('/analyst'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildPlayerDashboard(User $user): array
    {
        $clubId = $this->requireClubId($user);
        $club = $this->clubs->findById($clubId);
        $clubName = $club?->name ?? $user->clubName ?? 'Club';

        $player = $this->matchAnalysis->findClubPlayerByUserId($clubId, $user->id);
        $jerseySuffix = ($player !== null && $player->jerseyNumber !== null)
            ? sprintf(' (#%d)', $player->jerseyNumber)
            : '';
        $positionLabel = $player?->positionLabel() ?? 'Player';

        return [
            'hero' => [
                'badge' => 'PLAYER PORTAL',
                'desktopTitle' => 'Welcome, ' . $user->fullName() . $jerseySuffix,
                'mobileTitle' => $user->fullName() . $jerseySuffix,
                'mobileSubtitle' => $positionLabel . ' · ' . $clubName,
                'metaTiles' => [
                    [
                        'label' => 'POSITION',
                        'value' => $positionLabel,
                        'href' => null,
                        'accent' => false,
                        'muted' => false,
                    ],
                    [
                        'label' => 'CLUB',
                        'value' => $clubName,
                        'href' => null,
                        'accent' => false,
                        'muted' => false,
                    ],
                ],
            ],
            'weeklySchedule' => $this->buildWeeklySchedule($clubId, $clubName),
            'desktopShortcuts' => $this->buildStandardDesktopShortcuts('/player', 'Personal Match Report'),
            'mobileShortcuts' => $this->buildStandardMobileShortcuts('/player'),
        ];
    }

    private function requireClubId(User $user): int
    {
        if ($user->clubId === null) {
            throw new ForbiddenException('Club context is required to access this workspace.');
        }

        return $user->clubId;
    }

    /**
     * @return array{label: string, value: string, href: ?string, accent: bool, muted: bool}
     */
    private function resolveNextMatchTile(int $clubId, string $routePrefix): array
    {
        $tz = new \DateTimeZone(ScheduleService::DISPLAY_TIMEZONE);
        $now = new \DateTimeImmutable('now', $tz);

        $upcomingMatch = $this->matches->findNextUpcomingForClub($clubId, $now);
        if ($upcomingMatch !== null) {
            return [
                'label' => 'NEXT MATCH',
                'value' => 'vs ' . $upcomingMatch->opponentName,
                'href' => sprintf('%s/matches/%d', $routePrefix, $upcomingMatch->id),
                'accent' => true,
                'muted' => false,
            ];
        }

        $nextMatchEvent = $this->scheduleEvents->findNextMatchEventForClub($clubId, $now);
        if ($nextMatchEvent !== null) {
            $eventDate = $nextMatchEvent->startsAt->setTimezone($tz)->format('Y-m-d');

            return [
                'label' => 'NEXT MATCH',
                'value' => $nextMatchEvent->title,
                'href' => sprintf('%s/schedule?view=week&date=%s', $routePrefix, $eventDate),
                'accent' => true,
                'muted' => false,
            ];
        }

        return [
            'label' => 'NEXT MATCH',
            'value' => 'No match scheduled',
            'href' => null,
            'accent' => false,
            'muted' => true,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildWeeklySchedule(int $clubId, string $clubName): array
    {
        $weekData = $this->scheduleService->getScheduleViewData($clubId, 'week');
        $tz = new \DateTimeZone(ScheduleService::DISPLAY_TIMEZONE);
        $today = new \DateTimeImmutable('today', $tz);
        $todayDate = $weekData['todayDate'];
        $days = $weekData['days'];

        $todayDay = $days[0] ?? null;
        foreach ($days as $day) {
            if (($day['date'] ?? '') === $todayDate) {
                $todayDay = $day;
                break;
            }
        }

        $nextUpcomingDay = null;
        if (is_array($todayDay) && empty($todayDay['items'])) {
            foreach ($days as $day) {
                if (($day['date'] ?? '') > $todayDate && !empty($day['items'])) {
                    $nextUpcomingDay = $day;
                    break;
                }
            }
        }

        return [
            'rangeLabel' => $weekData['rangeLabel'],
            'clubName' => $clubName,
            'todayDate' => $todayDate,
            'todayDisplayDate' => $today->format('M j, Y'),
            'days' => $days,
            'todayDay' => $todayDay,
            'nextUpcomingDay' => $nextUpcomingDay,
        ];
    }

    /**
     * @return list<array{category: string, title: string, href: string, icon: string, tone: string}>
     */
    private function buildStandardDesktopShortcuts(string $prefix, string $analyticsTitle): array
    {
        return [
            [
                'category' => 'SCHEDULE',
                'title' => 'Training & Match Plan',
                'href' => $prefix . '/schedule',
                'icon' => 'schedule',
                'tone' => 'primary',
            ],
            [
                'category' => 'MATCHES',
                'title' => 'Watch Match Video',
                'href' => $prefix . '/matches',
                'icon' => 'matches',
                'tone' => 'info',
            ],
            [
                'category' => 'ANALYTICS',
                'title' => $analyticsTitle,
                'href' => $prefix . '/analytics',
                'icon' => 'analytics',
                'tone' => 'secondary',
            ],
        ];
    }

    /**
     * @return list<array{title: string, subtitle: string, href: string, icon: string, tone: string}>
     */
    private function buildStandardMobileShortcuts(string $prefix): array
    {
        return [
            [
                'title' => 'Matches',
                'subtitle' => 'Watch Match Video',
                'href' => $prefix . '/matches',
                'icon' => 'matches',
                'tone' => 'primary',
            ],
            [
                'title' => 'Analytics',
                'subtitle' => 'Match Report',
                'href' => $prefix . '/analytics',
                'icon' => 'analytics',
                'tone' => 'secondary',
            ],
        ];
    }
}
