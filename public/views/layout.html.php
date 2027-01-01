<?php
$publicDir = dirname(__DIR__);
$assetUrl = static function (string $path) use ($publicDir): string {
    if (!str_starts_with($path, '/') || str_contains($path, '..')) {
        return $path;
    }

    $cleanPath = strtok($path, '?') ?: $path;
    $fullPath = $publicDir . $cleanPath;
    if (is_file($fullPath)) {
        $mtime = filemtime($fullPath);
        if ($mtime !== false) {
            return $cleanPath . '?v=' . $mtime;
        }
    }

    return $path;
};
?>
<!doctype html>
<html lang="<?= htmlspecialchars($pageLang ?? 'pl', ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?= htmlspecialchars($pageTitle ?? 'Aplikacja', ENT_QUOTES, 'UTF-8') ?>
    </title>
    <link rel="icon" type="image/svg+xml" href="<?= htmlspecialchars($assetUrl('/favicon.svg'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="alternate icon" href="<?= htmlspecialchars($assetUrl('/favicon.ico'), ENT_QUOTES, 'UTF-8') ?>">

    <script>
        (function () {
            const storageKey = 'theme';
            let savedTheme = null;

            try {
                savedTheme = localStorage.getItem(storageKey);
            } catch (error) {
                savedTheme = null;
            }

            const hasSavedTheme = savedTheme === 'light' || savedTheme === 'dark';
            const systemPrefersDark = window.matchMedia(
                '(prefers-color-scheme: dark)'
            ).matches;

            document.documentElement.dataset.theme = hasSavedTheme
                ? savedTheme
                : (systemPrefersDark ? 'dark' : 'light');
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= htmlspecialchars($assetUrl('/css/style.css'), ENT_QUOTES, 'UTF-8') ?>">
    <?php foreach ($stylesheets ?? [] as $stylesheet): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($assetUrl((string) $stylesheet), ENT_QUOTES, 'UTF-8') ?>">
    <?php endforeach; ?>
    <script src="https://kit.fontawesome.com/8fd9367667.js" crossorigin="anonymous"></script>
</head>
<?php
$bodyClasses = [];
if (!empty($useAppNavbar)) {
    $bodyClasses[] = 'has-app-navbar';
    if (empty($hideMobileBottomNav)) {
        $bodyClasses[] = 'has-mobile-bottom-nav';
    }
}
if (!empty($bodyClass) && is_string($bodyClass)) {
    $bodyClasses[] = trim($bodyClass);
}
$bodyClassAttr = $bodyClasses !== [] ? ' class="' . implode(' ', $bodyClasses) . '"' : '';
?>
<body<?= $bodyClassAttr ?>>
    <a class="skip-link" href="#main-content"><?= htmlspecialchars(isset($t) && is_callable($t) ? (string) $t('common.skip_to_content') : 'Skip to main content', ENT_QUOTES, 'UTF-8') ?></a>
    <?php if (!empty($useAppNavbar)): ?>
        <?php require __DIR__ . '/partials/app-navbar.html.php'; ?>
    <?php elseif (empty($hideDefaultThemeToggle)): ?>
        <?php require __DIR__ . '/partials/theme-toggle.html.php'; ?>
    <?php endif; ?>

    <?= $content ?>

    <?php if (!empty($useAppNavbar) && empty($hideMobileBottomNav)): ?>
        <?php require __DIR__ . '/partials/app-bottom-nav.html.php'; ?>
    <?php endif; ?>

    <script type="application/json" id="pandata-i18n"><?= json_encode($jsTranslations ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
    <script src="<?= htmlspecialchars($assetUrl('/js/i18n.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="<?= htmlspecialchars($assetUrl('/js/theme.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <?php foreach ($scripts ?? [] as $script): ?>
        <script src="<?= htmlspecialchars($assetUrl((string) $script), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <?php endforeach; ?>
</body>
</html>
