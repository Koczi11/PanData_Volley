<?php
/** @var array<string, mixed> $dashboard */
$tr = isset($t) && is_callable($t) ? $t : static fn (string $k, array $p = []): string => $k;
$hero = is_array($dashboard['hero'] ?? null) ? $dashboard['hero'] : [];
$badge = (string) ($hero['badge'] ?? 'WORKSPACE');
$rawDesktopTitle = (string) ($hero['desktopTitle'] ?? ('Welcome, ' . (string) ($userFullName ?? 'User')));
$desktopTitle = str_starts_with($rawDesktopTitle, 'Welcome, ')
    ? $tr('home.welcome', ['name' => substr($rawDesktopTitle, 9)])
    : $rawDesktopTitle;
$mobileTitle = (string) ($hero['mobileTitle'] ?? (string) ($userFullName ?? 'User'));
$mobileSubtitle = (string) ($hero['mobileSubtitle'] ?? '');
$metaTiles = is_array($hero['metaTiles'] ?? null) ? $hero['metaTiles'] : [];
$initials = (string) ($userInitials ?? 'U');
$fullName = (string) ($userFullName ?? 'User');

$publicRoot = dirname(__DIR__, 2);
$rawAvatarPath = isset($userAvatarPath) && is_string($userAvatarPath) ? trim($userAvatarPath) : '';
$hasAvatarImage = $rawAvatarPath !== ''
    && (str_starts_with($rawAvatarPath, '/uploads/') || str_starts_with($rawAvatarPath, '/assets/'))
    && !str_contains($rawAvatarPath, '..')
    && is_file($publicRoot . $rawAvatarPath);

$avatarUrl = $rawAvatarPath;
if ($hasAvatarImage) {
    $avatarMtime = filemtime($publicRoot . $rawAvatarPath);
    if ($avatarMtime !== false) {
        $avatarUrl .= '?v=' . $avatarMtime;
    }
}
?>

<section class="home-hero" aria-label="<?= htmlspecialchars($tr('home.aria.welcome'), ENT_QUOTES, 'UTF-8') ?>">
    <div class="home-hero__portrait">
        <?php if ($hasAvatarImage): ?>
            <img
                class="home-hero__portrait-img"
                src="<?= htmlspecialchars($avatarUrl, ENT_QUOTES, 'UTF-8') ?>"
                alt="<?= htmlspecialchars($tr('home.portrait_alt', ['name' => $fullName]), ENT_QUOTES, 'UTF-8') ?>"
                width="196"
                height="196"
                decoding="async"
            >
        <?php else: ?>
            <span class="home-hero__initials" aria-hidden="true">
                <?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?>
            </span>
        <?php endif; ?>
    </div>

    <div class="home-hero__body">
        <span class="home-hero__badge"><?= htmlspecialchars($badge, ENT_QUOTES, 'UTF-8') ?></span>

        <h1 class="home-hero__title">
            <span class="home-hero__title--desktop"><?= htmlspecialchars($desktopTitle, ENT_QUOTES, 'UTF-8') ?></span>
            <span class="home-hero__title--mobile"><?= htmlspecialchars($mobileTitle, ENT_QUOTES, 'UTF-8') ?></span>
        </h1>

        <?php if ($mobileSubtitle !== ''): ?>
            <p class="home-hero__mobile-subtitle"><?= htmlspecialchars($mobileSubtitle, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <?php if ($metaTiles !== []): ?>
            <dl class="home-hero__meta">
                <?php foreach ($metaTiles as $tile): ?>
                    <?php
                    $tileLabel = (string) ($tile['label'] ?? '');
                    $tileValue = (string) ($tile['value'] ?? '');
                    $tileHref = isset($tile['href']) && is_string($tile['href']) && $tile['href'] !== '' ? $tile['href'] : null;
                    $isAccent = !empty($tile['accent']);
                    $isMuted = !empty($tile['muted']);
                    $valueClasses = 'home-hero__meta-value';
                    if ($isAccent) {
                        $valueClasses .= ' is-accent';
                    } elseif ($isMuted) {
                        $valueClasses .= ' is-muted';
                    }
                    ?>
                    <div class="home-hero__meta-tile">
                        <dt class="home-hero__meta-label"><?= htmlspecialchars($tileLabel, ENT_QUOTES, 'UTF-8') ?></dt>
                        <dd class="<?= $valueClasses ?>">
                            <?php if ($tileHref !== null): ?>
                                <a class="home-hero__meta-link" href="<?= htmlspecialchars($tileHref, ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($tileValue, ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            <?php else: ?>
                                <?= htmlspecialchars($tileValue, ENT_QUOTES, 'UTF-8') ?>
                            <?php endif; ?>
                        </dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        <?php endif; ?>
    </div>
</section>
