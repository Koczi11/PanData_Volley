<?php

declare(strict_types=1);

namespace App\Service;

use App\Http\ForbiddenException;
use App\I18n\Translator;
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
        private readonly ?Translator $translator = null,
    ) {
    }

    private function t(string $key, array $params = [], string $fallback = ''): string
    {
        if ($this->translator !== null) {
            return $this->translator->trans($key, $params);
        }

        return $fallback !== '' ? $fallback : $key;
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

        $roleLabel = $this->t('role.admin', [], 'Club Admin');
        $activeUsersSubtitle = $this->t(
            $activeUsersCount === 1 ? 'home.shortcut.active_user_one' : 'home.shortcut.active_user_other',
            ['count' => $activeUsersCount],
            sprintf('%d Active %s', $activeUsersCount, $activeUsersCount === 1 ? 'User' : 'Users'),
        );

        return [
            'hero' => [
                'badge' => mb_strtoupper($this->t('home.role_badge.admin', [], 'CLUB ADMINISTRATION')),
                'desktopTitle' => 'Welcome, ' . $user->fullName(),
                'mobileTitle' => $user->fullName(),
                'mobileSubtitle' => $roleLabel . ' · ' . $clubName,
                'metaTiles' => [
                    [
                        'label' => $this->t('home.meta.role', [], 'ROLE'),
                        'value' => $roleLabel,
                        'href' => null,
                        'accent' => false,
                        'muted' => false,
                    ],
                    [
                        'label' => $this->t('home.meta.club', [], 'CLUB'),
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
                    'category' => $this->t('home.shortcut.cat.matches', [], 'MATCHES'),
                    'title' => $this->t('home.shortcut.title.matches', [], 'Watch Match Video'),
                    'href' => '/admin/matches',
                    'icon' => 'matches',
                    'tone' => 'info',
                ],
                [
                    'category' => $this->t('home.shortcut.cat.analytics', [], 'ANALYTICS'),
                    'title' => $this->t('home.shortcut.title.analytics', [], 'Match Report'),
                    'href' => '/admin/analytics',
                    'icon' => 'analytics',
                    'tone' => 'secondary',
                ],
                [
                    'category' => $this->t('home.shortcut.cat.accounts', [], 'ACCOUNTS'),
                    'title' => $this->t('home.shortcut.title.accounts', [], 'Manage Club Accounts'),
                    'href' => '/admin/accounts',
                    'icon' => 'accounts',
                    'tone' => 'primary',
                ],
            ],
            'mobileShortcuts' => [
                [
                    'title' => $this->t('home.shortcut.club_info', [], 'Club Info'),
                    'subtitle' => $clubName,
                    'href' => '/admin/club',
                    'icon' => 'club',
                    'tone' => 'primary',
                ],
                [
                    'title' => $this->t('home.shortcut.accounts', [], 'Accounts'),
                    'subtitle' => $activeUsersSubtitle,
                    'href' => '/admin/accounts',
                    'icon' => 'accounts',
                    'tone' => 'info',
                ],
                [
                    'title' => $this->t('home.shortcut.matches', [], 'Matches'),
                    'subtitle' => $this->t('home.shortcut.title.matches', [], 'Watch Match Video'),
                    'href' => '/admin/matches',
                    'icon' => 'matches',
                    'tone' => 'primary',
                ],
                [
                    'title' => $this->t('home.shortcut.analytics', [], 'Analytics'),
                    'subtitle' => $this->t('home.shortcut.title.analytics', [], 'Match Report'),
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

        $roleLabel = $this->t('role.coach', [], 'Coach');

        return [
            'hero' => [
                'badge' => mb_strtoupper($this->t('home.role_badge.coach', [], 'COACH CONSOLE')),
                'desktopTitle' => 'Welcome, ' . $user->fullName(),
                'mobileTitle' => $user->fullName(),
                'mobileSubtitle' => $roleLabel . ' · ' . $clubName,
                'metaTiles' => [
                    [
                        'label' => $this->t('home.meta.role', [], 'ROLE'),
                        'value' => $roleLabel,
                        'href' => null,
                        'accent' => false,
                        'muted' => false,
                    ],
                    [
                        'label' => $this->t('home.meta.club', [], 'CLUB'),
                        'value' => $clubName,
                        'href' => null,
                        'accent' => false,
                        'muted' => false,
                    ],
                    $this->resolveNextMatchTile($clubId, '/coach'),
                ],
            ],
            'weeklySchedule' => $this->buildWeeklySchedule($clubId, $clubName),
            'desktopShortcuts' => $this->buildStandardDesktopShortcuts('/coach', $this->t('home.shortcut.title.analytics', [], 'Match Report')),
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

        $roleLabel = $this->t('role.analyst', [], 'Analyst');

        return [
            'hero' => [
                'badge' => mb_strtoupper($this->t('home.role_badge.analyst', [], 'ANALYST')),
                'desktopTitle' => 'Welcome, ' . $user->fullName(),
                'mobileTitle' => $user->fullName(),
                'mobileSubtitle' => $roleLabel . ' · ' . $clubName,
                'metaTiles' => [
                    [
                        'label' => $this->t('home.meta.role', [], 'ROLE'),
                        'value' => $roleLabel,
                        'href' => null,
                        'accent' => false,
                        'muted' => false,
                    ],
                    [
                        'label' => $this->t('home.meta.club', [], 'CLUB'),
                        'value' => $clubName,
                        'href' => null,
                        'accent' => false,
                        'muted' => false,
                    ],
                ],
            ],
            'weeklySchedule' => $this->buildWeeklySchedule($clubId, $clubName),
            'desktopShortcuts' => $this->buildStandardDesktopShortcuts('/analyst', $this->t('home.shortcut.title.analytics', [], 'Match Report')),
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
        $positionLabel = $player !== null
            ? $this->t('players.position.' . $player->position, [], $player->positionLabel())
            : $this->t('role.player', [], 'Player');

        return [
            'hero' => [
                'badge' => mb_strtoupper($this->t('home.role_badge.player', [], 'PLAYER PORTAL')),
                'desktopTitle' => 'Welcome, ' . $user->fullName() . $jerseySuffix,
                'mobileTitle' => $user->fullName() . $jerseySuffix,
                'mobileSubtitle' => $positionLabel . ' · ' . $clubName,
                'metaTiles' => [
                    [
                        'label' => $this->t('home.meta.position', [], 'POSITION'),
                        'value' => $positionLabel,
                        'href' => null,
                        'accent' => false,
                        'muted' => false,
                    ],
                    [
                        'label' => $this->t('home.meta.club', [], 'CLUB'),
                        'value' => $clubName,
                        'href' => null,
                        'accent' => false,
                        'muted' => false,
                    ],
                ],
            ],
            'weeklySchedule' => $this->buildWeeklySchedule($clubId, $clubName),
            'desktopShortcuts' => $this->buildStandardDesktopShortcuts('/player', $this->t('home.shortcut.title.player_analytics', [], 'Personal Match Report')),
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

        $nextLabel = $this->t('home.meta.next_match', [], 'NEXT MATCH');

        $upcomingMatch = $this->matches->findNextUpcomingForClub($clubId, $now);
        if ($upcomingMatch !== null) {
            return [
                'label' => $nextLabel,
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
                'label' => $nextLabel,
                'value' => $nextMatchEvent->title,
                'href' => sprintf('%s/schedule?view=week&date=%s', $routePrefix, $eventDate),
                'accent' => true,
                'muted' => false,
            ];
        }

        return [
            'label' => $nextLabel,
            'value' => $this->t('home.meta.no_match', [], 'No match scheduled'),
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
            'todayDisplayDate' => $this->translator !== null
                ? $this->translator->formatDisplayDate($today)
                : $today->format('M j, Y'),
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
                'category' => $this->t('home.shortcut.cat.schedule', [], 'SCHEDULE'),
                'title' => $this->t('home.shortcut.title.schedule', [], 'Training & Match Plan'),
                'href' => $prefix . '/schedule',
                'icon' => 'schedule',
                'tone' => 'primary',
            ],
            [
                'category' => $this->t('home.shortcut.cat.matches', [], 'MATCHES'),
                'title' => $this->t('home.shortcut.title.matches', [], 'Watch Match Video'),
                'href' => $prefix . '/matches',
                'icon' => 'matches',
                'tone' => 'info',
            ],
            [
                'category' => $this->t('home.shortcut.cat.analytics', [], 'ANALYTICS'),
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
                'title' => $this->t('home.shortcut.matches', [], 'Matches'),
                'subtitle' => $this->t('home.shortcut.title.matches', [], 'Watch Match Video'),
                'href' => $prefix . '/matches',
                'icon' => 'matches',
                'tone' => 'primary',
            ],
            [
                'title' => $this->t('home.shortcut.analytics', [], 'Analytics'),
                'subtitle' => $this->t('home.shortcut.title.analytics', [], 'Match Report'),
                'href' => $prefix . '/analytics',
                'icon' => 'analytics',
                'tone' => 'secondary',
            ],
        ];
    }
}
