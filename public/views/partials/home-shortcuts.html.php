<?php
/** @var array<string, mixed> $dashboard */
$desktopShortcuts = is_array($dashboard['desktopShortcuts'] ?? null) ? $dashboard['desktopShortcuts'] : [];
$mobileShortcuts = is_array($dashboard['mobileShortcuts'] ?? null) ? $dashboard['mobileShortcuts'] : [];

$renderShortcutIcon = static function (string $icon): string {
    return match ($icon) {
        'schedule' => '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'matches' => '<rect x="3" y="5" width="18" height="14" rx="2.5"/><polygon points="10 9 15 12 10 15"/>',
        'analytics' => '<rect x="3" y="3" width="18" height="18" rx="2.5"/><path d="M8 16v-4M12 16V8M16 16v-6"/>',
        'accounts' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="3.5"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a3.5 3.5 0 0 1 0 6.74"/>',
        'club' => '<path d="M12 3 5 6v6c0 4.5 3 7.8 7 9 4-1.2 7-4.5 7-9V6l-7-3z"/>',
        default => '<circle cx="12" cy="12" r="8"/>',
    };
};
?>

<section class="home-shortcuts" aria-label="Quick actions">
    <div class="home-shortcuts-desktop">
        <?php foreach ($desktopShortcuts as $card): ?>
            <?php
            $category = (string) ($card['category'] ?? '');
            $title = (string) ($card['title'] ?? '');
            $href = (string) ($card['href'] ?? '/');
            $icon = (string) ($card['icon'] ?? 'matches');
            $tone = (string) ($card['tone'] ?? 'primary');
            $shortcutKey = 'home.shortcut.' . ($icon === 'club' ? 'club_info' : $icon);
            if (isset($translator) && $translator !== null && $translator->has($shortcutKey)) {
                $category = $translator->trans($shortcutKey);
            }
            ?>
            <a class="home-shortcut-card" href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>">
                <div class="home-shortcut-card__top">
                    <div class="home-shortcut-card__lead">
                        <span class="home-shortcut-card__icon home-tone--<?= htmlspecialchars($tone, ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <?= $renderShortcutIcon($icon) ?>
                            </svg>
                        </span>
                        <span class="home-shortcut-card__category home-tone-text--<?= htmlspecialchars($tone, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>

                    <span class="home-shortcut-card__arrow" aria-hidden="true">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M5 12h14"/>
                            <path d="m12 5 7 7-7 7"/>
                        </svg>
                    </span>
                </div>

                <span class="home-shortcut-card__title"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="home-shortcuts-mobile">
        <?php foreach ($mobileShortcuts as $card): ?>
            <?php
            $title = (string) ($card['title'] ?? '');
            $subtitle = (string) ($card['subtitle'] ?? '');
            $href = (string) ($card['href'] ?? '/');
            $icon = (string) ($card['icon'] ?? 'matches');
            $tone = (string) ($card['tone'] ?? 'primary');
            $shortcutKey = 'home.shortcut.' . ($icon === 'club' ? 'club_info' : $icon);
            if (isset($translator) && $translator !== null && $translator->has($shortcutKey)) {
                $category = $translator->trans($shortcutKey);
            }
            ?>
            <a class="home-mobile-shortcut" href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>">
                <span class="home-mobile-shortcut__icon home-tone-text--<?= htmlspecialchars($tone, ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <?= $renderShortcutIcon($icon) ?>
                    </svg>
                </span>
                <span class="home-mobile-shortcut__title"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></span>
                <?php if ($subtitle !== ''): ?>
                    <span class="home-mobile-shortcut__subtitle"><?= htmlspecialchars($subtitle, ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>
</section>
