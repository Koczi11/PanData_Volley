<?php
/** @var array<string, mixed> $dashboard */
$tr = isset($t) && is_callable($t) ? $t : static fn (string $k, array $p = []): string => $k;
$overview = is_array($dashboard['clubOverview'] ?? null) ? $dashboard['clubOverview'] : [];
$overviewClubName = (string) ($overview['clubName'] ?? 'Club');
$clubShortName = (string) ($overview['clubShortName'] ?? 'CLB');
$coachesCount = (int) ($overview['coachesCount'] ?? 0);
$analystsCount = (int) ($overview['analystsCount'] ?? 0);
$playersCount = (int) ($overview['playersCount'] ?? 0);

$publicRoot = dirname(__DIR__, 2);
$rawLogoPath = isset($overview['clubLogoPath']) && is_string($overview['clubLogoPath'])
    ? trim($overview['clubLogoPath'])
    : '';
$hasClubLogo = $rawLogoPath !== ''
    && (str_starts_with($rawLogoPath, '/uploads/') || str_starts_with($rawLogoPath, '/assets/'))
    && !str_contains($rawLogoPath, '..')
    && is_file($publicRoot . $rawLogoPath);

$logoUrl = $rawLogoPath;
if ($hasClubLogo) {
    $logoMtime = filemtime($publicRoot . $rawLogoPath);
    if ($logoMtime !== false) {
        $logoUrl .= '?v=' . $logoMtime;
    }
}
?>

<section class="home-club-card" aria-label="<?= htmlspecialchars($tr('home.aria.club_overview'), ENT_QUOTES, 'UTF-8') ?>">
    <div class="home-club-card__crest">
        <?php if ($hasClubLogo): ?>
            <img
                class="home-club-card__crest-img"
                src="<?= htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8') ?>"
                alt="<?= htmlspecialchars($tr('home.crest_alt', ['name' => $overviewClubName]), ENT_QUOTES, 'UTF-8') ?>"
                width="196"
                height="196"
                decoding="async"
            >
        <?php else: ?>
            <div class="home-club-card__emblem" aria-hidden="true">
                <svg class="home-club-card__shield" viewBox="0 0 84 84" width="84" height="84" fill="none">
                    <path
                        d="M42 6 12 18v21c0 18.6 12.6 32.8 30 39 17.4-6.2 30-20.4 30-39V18L42 6Z"
                        fill="currentColor"
                        fill-opacity="0.12"
                        stroke="currentColor"
                        stroke-width="2.5"
                        stroke-linejoin="round"
                    />
                    <circle cx="42" cy="40" r="14" stroke="currentColor" stroke-width="2.2"/>
                    <path d="M29.5 34.5c7.5 2.5 14.5 2.5 25-2" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    <path d="M33.5 51c5-6 7.5-13 8-24.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    <path d="M51 50.5c-4-4.5-7-9.5-9-16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
                <span class="home-club-card__short"><?= htmlspecialchars($clubShortName, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php endif; ?>
    </div>

    <div class="home-club-card__body">
        <h2 class="home-club-card__name"><?= htmlspecialchars($overviewClubName, ENT_QUOTES, 'UTF-8') ?></h2>

        <dl class="home-club-card__stats">
            <div class="home-club-card__stat">
                <dt class="home-club-card__stat-label"><?= htmlspecialchars($tr('home.coaches'), ENT_QUOTES, 'UTF-8') ?></dt>
                <dd class="home-club-card__stat-value"><?= $coachesCount ?></dd>
            </div>
            <div class="home-club-card__stat">
                <dt class="home-club-card__stat-label"><?= htmlspecialchars($tr('home.analysts'), ENT_QUOTES, 'UTF-8') ?></dt>
                <dd class="home-club-card__stat-value"><?= $analystsCount ?></dd>
            </div>
            <div class="home-club-card__stat">
                <dt class="home-club-card__stat-label"><?= htmlspecialchars($tr('home.players'), ENT_QUOTES, 'UTF-8') ?></dt>
                <dd class="home-club-card__stat-value"><?= $playersCount ?></dd>
            </div>
        </dl>
    </div>
</section>
