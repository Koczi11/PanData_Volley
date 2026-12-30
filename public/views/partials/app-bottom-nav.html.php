<?php
$items = is_array($navItems ?? null) ? $navItems : [];
$currentNav = (string) ($activeNav ?? 'home');
$ariaLabel = (string) ($navAriaLabel ?? 'Primary navigation');

$renderBottomNavIcon = static function (string $key): string {
    return match ($key) {
        'home' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5"/><path d="M9.5 21v-6h5v6"/>',
        'schedule' => '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'matches' => '<rect x="3" y="5" width="18" height="14" rx="2.5"/><polygon points="10 9 15 12 10 15"/>',
        'analytics' => '<rect x="3" y="3" width="18" height="18" rx="2.5"/><path d="M8 16v-4M12 16V8M16 16v-6"/>',
        'players', 'users', 'accounts' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="3.5"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a3.5 3.5 0 0 1 0 6.74"/>',
        'club', 'admins' => '<path d="M12 3 5 6v6c0 4.5 3 7.8 7 9 4-1.2 7-4.5 7-9V6l-7-3z"/>',
        'clubs' => '<rect x="4" y="3" width="16" height="18" rx="1.5"/><path d="M9 21v-4h6v4M8 7h2M14 7h2M8 11h2M14 11h2"/>',
        'audit' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V2.5h6V4M9 11h6M9 15h4"/>',
        default => '<circle cx="12" cy="12" r="8"/>',
    };
};
?>

<nav class="app-bottom-nav" aria-label="<?= htmlspecialchars($ariaLabel . ' (mobile)', ENT_QUOTES, 'UTF-8') ?>">
    <ul class="app-bottom-nav__list">
        <?php foreach ($items as $item): ?>
            <?php
            $itemKey = (string) ($item['key'] ?? '');
            $isActive = $currentNav === $itemKey;
            $mobileKey = 'nav.mobile.' . $itemKey;
            $desktopKey = 'nav.' . $itemKey;
            if (isset($translator) && $translator !== null && $translator->has($mobileKey)) {
                $mobileLabel = $translator->trans($mobileKey);
            } elseif (isset($translator) && $translator !== null && $translator->has($desktopKey)) {
                $mobileLabel = $translator->trans($desktopKey);
            } else {
                $mobileLabel = (string) ($item['mobileLabel'] ?? $item['label'] ?? '');
            }
            ?>
            <li class="app-bottom-nav__item">
                <a
                    class="app-bottom-nav__link<?= $isActive ? ' is-active' : '' ?>"
                    href="<?= htmlspecialchars((string) ($item['href'] ?? '/'), ENT_QUOTES, 'UTF-8') ?>"
                    <?= $isActive ? 'aria-current="page"' : '' ?>
                >
                    <svg
                        class="app-bottom-nav__icon"
                        width="18"
                        height="18"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.75"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    ><?= $renderBottomNavIcon($itemKey) ?></svg>
                    <span class="app-bottom-nav__label"><?= htmlspecialchars($mobileLabel, ENT_QUOTES, 'UTF-8') ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>
