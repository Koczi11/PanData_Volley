<?php
$tr = isset($t) && is_callable($t) ? $t : static fn (string $k, array $p = []): string => $k;
$items = is_array($navItems ?? null) ? $navItems : [];
$currentNav = (string) ($activeNav ?? 'home');
$brandTarget = (string) ($brandHref ?? '/');
$profileUrl = (string) ($profileHref ?? ($brandTarget . '/profile'));
$consoleTag = (string) ($consoleLabel ?? 'CONSOLE');
$ariaLabel = (string) ($navAriaLabel ?? 'Primary navigation');
$signedInEmail = (string) ($userEmail ?? '');
$signedInName = (string) ($userFullName ?? '');
$roleBadge = (string) ($userRoleLabel ?? 'User');
$clubLabel = isset($clubName) && is_string($clubName) && $clubName !== '' ? $clubName : null;
$pillTitleParts = array_filter(
    [$signedInName, $signedInEmail, $clubLabel],
    static fn (?string $value): bool => $value !== null && $value !== ''
);
$pillTitle = implode(' · ', $pillTitleParts);
$initials = (string) ($userInitials ?? 'U');
$csrfValue = (string) ($logoutCsrfToken ?? '');

$publicRoot = dirname(__DIR__, 2);
$avatarPath = isset($userAvatarPath) && is_string($userAvatarPath) ? trim($userAvatarPath) : '';
$hasAvatarImage = $avatarPath !== ''
    && (str_starts_with($avatarPath, '/uploads/') || str_starts_with($avatarPath, '/assets/'))
    && !str_contains($avatarPath, '..')
    && is_file($publicRoot . $avatarPath);

$backHref = isset($headerBackHref) && is_string($headerBackHref) && $headerBackHref !== ''
    ? $headerBackHref
    : null;
$backLabel = (string) ($headerBackLabel ?? 'Back');
$backTitle = isset($headerBackTitle) && is_string($headerBackTitle) ? trim($headerBackTitle) : '';

$mobileBackUrl = isset($mobileBackHref) && is_string($mobileBackHref) && $mobileBackHref !== ''
    ? $mobileBackHref
    : null;
$mobileBackText = (string) ($mobileBackLabel ?? 'Back');
$mobileTitleText = isset($mobileHeaderTitle) && is_string($mobileHeaderTitle) ? $mobileHeaderTitle : '';
$mobileMetaText = isset($mobileHeaderMeta) && is_string($mobileHeaderMeta) ? $mobileHeaderMeta : '';

$lightLogoFile = $publicRoot . '/assets/brand/pandata-logo-light.png';
$darkLogoFile = $publicRoot . '/assets/brand/pandata-logo-dark.png';
$hasBrandPngs = is_file($lightLogoFile) && is_file($darkLogoFile);
$lightLogoUrl = '/assets/brand/pandata-logo-light.png';
$darkLogoUrl = '/assets/brand/pandata-logo-dark.png';
if ($hasBrandPngs) {
    $lightMtime = filemtime($lightLogoFile);
    $darkMtime = filemtime($darkLogoFile);
    if ($lightMtime !== false) {
        $lightLogoUrl .= '?v=' . $lightMtime;
    }
    if ($darkMtime !== false) {
        $darkLogoUrl .= '?v=' . $darkMtime;
    }
}
?>

<header class="app-navbar<?= $backHref !== null ? ' app-navbar--subview' : '' ?>" data-app-navbar>
    <div class="app-navbar__inner">
        <div class="app-navbar__start">
            <a
                class="app-navbar__brand<?= ($backHref !== null || $mobileBackUrl !== null) ? ' app-navbar__brand--hide-mobile' : '' ?>"
                href="<?= htmlspecialchars($brandTarget, ENT_QUOTES, 'UTF-8') ?>"
                aria-label="<?= htmlspecialchars('PanData Volley — ' . $consoleTag, ENT_QUOTES, 'UTF-8') ?>"
            >
                <?php if ($hasBrandPngs): ?>
                    <img
                        src="<?= htmlspecialchars($lightLogoUrl, ENT_QUOTES, 'UTF-8') ?>"
                        alt=""
                        width="111"
                        height="45"
                        decoding="async"
                        class="app-navbar__logo-img app-navbar__logo-img--light"
                    >
                    <img
                        src="<?= htmlspecialchars($darkLogoUrl, ENT_QUOTES, 'UTF-8') ?>"
                        alt=""
                        width="111"
                        height="45"
                        decoding="async"
                        class="app-navbar__logo-img app-navbar__logo-img--dark"
                    >
                <?php else: ?>
                    <svg
                        class="app-navbar__logo-fallback"
                        viewBox="0 0 140 36"
                        width="111"
                        height="36"
                        aria-hidden="true"
                    >
                        <rect x="0" y="2" width="32" height="32" rx="8" fill="#DE5035"/>
                        <circle cx="16" cy="18" r="9" fill="none" stroke="#FFFFFF" stroke-width="2"/>
                        <path d="M9 14c5 2 9 2 14 0M11 24c4-3 6-7 7-13" fill="none" stroke="#FFFFFF" stroke-width="1.8" stroke-linecap="round"/>
                        <text x="40" y="18" fill="currentColor" font-family="Inter, sans-serif" font-size="13" font-weight="800">PanData</text>
                        <text x="40" y="30" fill="#DE5035" font-family="JetBrains Mono, monospace" font-size="9" font-weight="600" letter-spacing="1.5">VOLLEY</text>
                    </svg>
                <?php endif; ?>
            </a>
            <?php if ($backHref === null && $mobileBackUrl !== null): ?>
                <div class="app-navbar__mobile-context">
                    <a
                        class="app-navbar__back"
                        href="<?= htmlspecialchars($mobileBackUrl, ENT_QUOTES, 'UTF-8') ?>"
                        aria-label="<?= htmlspecialchars($mobileBackText, ENT_QUOTES, 'UTF-8') ?>"
                        title="<?= htmlspecialchars($mobileBackText, ENT_QUOTES, 'UTF-8') ?>"
                    >
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M19 12H5"/>
                            <path d="M12 19l-7-7 7-7"/>
                        </svg>
                    </a>
                    <?php if ($mobileTitleText !== '' || $mobileMetaText !== ''): ?>
                        <div class="app-navbar__mobile-meta">
                            <?php if ($mobileTitleText !== ''): ?>
                                <span class="app-navbar__mobile-title"><?= htmlspecialchars($mobileTitleText, ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                            <?php if ($mobileMetaText !== ''): ?>
                                <span class="app-navbar__mobile-sub" data-mobile-studio-meta><?= htmlspecialchars($mobileMetaText, ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($backHref !== null): ?>
            <div class="app-navbar__subview-back">
                <a
                    class="app-navbar__back"
                    href="<?= htmlspecialchars($backHref, ENT_QUOTES, 'UTF-8') ?>"
                    aria-label="<?= htmlspecialchars($backLabel, ENT_QUOTES, 'UTF-8') ?>"
                    title="<?= htmlspecialchars($backLabel, ENT_QUOTES, 'UTF-8') ?>"
                >
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M19 12H5"/>
                        <path d="M12 19l-7-7 7-7"/>
                    </svg>
                </a>
                <?php if ($backTitle !== ''): ?>
                    <span class="app-navbar__back-title"><?= htmlspecialchars($backTitle, ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <nav
                class="app-navbar__nav"
                aria-label="<?= htmlspecialchars($ariaLabel, ENT_QUOTES, 'UTF-8') ?>"
            >
                <ul class="app-navbar__list">
                    <?php foreach ($items as $item): ?>
                        <?php
                        $itemKey = (string) ($item['key'] ?? '');
                        $isActive = $currentNav === $itemKey;
                        $navLabelKey = 'nav.' . $itemKey;
                        $itemLabel = isset($translator) && $translator !== null && $translator->has($navLabelKey)
                            ? $translator->trans($navLabelKey)
                            : (string) ($item['label'] ?? '');
                        ?>
                        <li>
                            <a
                                class="app-navbar__link<?= $isActive ? ' is-active' : '' ?>"
                                href="<?= htmlspecialchars((string) ($item['href'] ?? '/'), ENT_QUOTES, 'UTF-8') ?>"
                                <?= $isActive ? 'aria-current="page"' : '' ?>
                            >
                                <?= htmlspecialchars($itemLabel, ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </nav>
        <?php endif; ?>

        <div class="app-navbar__actions">
            <a
                class="app-navbar__avatar<?= $currentNav === 'profile' ? ' is-active' : '' ?>"
                href="<?= htmlspecialchars($profileUrl, ENT_QUOTES, 'UTF-8') ?>"
                aria-label="<?= htmlspecialchars(($hasAvatarImage ? '' : ($initials . ' — ')) . $tr('nav.account_profile_aria', ['name' => $signedInName, 'role' => $roleBadge]), ENT_QUOTES, 'UTF-8') ?>"
                title="<?= htmlspecialchars($pillTitle !== '' ? $pillTitle : $roleBadge, ENT_QUOTES, 'UTF-8') ?>"
                <?= $currentNav === 'profile' ? 'aria-current="page"' : '' ?>
            >
                <?php if ($hasAvatarImage): ?>
                    <img
                        class="app-navbar__avatar-img"
                        src="<?= htmlspecialchars($avatarPath, ENT_QUOTES, 'UTF-8') ?>"
                        alt=""
                        width="36"
                        height="36"
                        data-avatar-img
                    >
                    <span class="app-navbar__avatar-initials is-hidden" aria-hidden="true" data-avatar-fallback>
                        <?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                <?php else: ?>
                    <span class="app-navbar__avatar-initials" aria-hidden="true">
                        <?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                <?php endif; ?>
            </a>

            <?php require __DIR__ . '/lang-switcher.html.php'; ?>

            <?php require __DIR__ . '/theme-toggle.html.php'; ?>

            <form class="app-navbar__logout-form" action="/logout" method="POST">
                <input
                    type="hidden"
                    name="_csrf_token"
                    value="<?= htmlspecialchars($csrfValue, ENT_QUOTES, 'UTF-8') ?>"
                >
                <button type="submit" class="app-navbar__logout" aria-label="<?= htmlspecialchars(isset($t) && is_callable($t) ? (string) $t('nav.sign_out') : 'Sign Out', ENT_QUOTES, 'UTF-8') ?>" title="<?= htmlspecialchars(isset($t) && is_callable($t) ? (string) $t('nav.sign_out') : 'Sign Out', ENT_QUOTES, 'UTF-8') ?>">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                        <polyline points="16 17 21 12 16 7"/>
                        <line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                    <span class="app-navbar__logout-label"><?= htmlspecialchars(isset($t) && is_callable($t) ? (string) $t('nav.sign_out') : 'Sign Out', ENT_QUOTES, 'UTF-8') ?></span>
                </button>
            </form>
        </div>
    </div>
</header>
