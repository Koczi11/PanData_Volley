<?php
$stylesheets = ['/css/login.css'];
$hideDefaultThemeToggle = true;
$bodyClass = 'is-auth-page';

$tr = isset($t) && is_callable($t) ? $t : static fn (string $k, array $p = []): string => $k;
$resolvedBackHref = isset($backHref) && is_string($backHref) && $backHref !== '' ? $backHref : '/login';
$resolvedBackLabel = isset($backLabel) && is_string($backLabel) && $backLabel !== '' ? $backLabel : $tr('auth.back_to_sign_in');

$publicRoot = dirname(__DIR__);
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

<div class="auth-page privacy-page">
    <header class="auth-header">
        <a class="auth-brand" href="<?= htmlspecialchars($resolvedBackHref, ENT_QUOTES, 'UTF-8') ?>" aria-label="PanData Volley">
            <?php if ($hasBrandPngs): ?>
                <img
                    src="<?= htmlspecialchars($lightLogoUrl, ENT_QUOTES, 'UTF-8') ?>"
                    alt=""
                    width="111"
                    height="45"
                    decoding="async"
                    class="auth-brand__logo auth-brand__logo--light"
                >
                <img
                    src="<?= htmlspecialchars($darkLogoUrl, ENT_QUOTES, 'UTF-8') ?>"
                    alt=""
                    width="111"
                    height="45"
                    decoding="async"
                    class="auth-brand__logo auth-brand__logo--dark"
                >
            <?php else: ?>
                <svg class="auth-brand__fallback" viewBox="0 0 140 36" width="111" height="36" aria-hidden="true">
                    <rect x="0" y="2" width="32" height="32" rx="8" fill="#DE5035"/>
                    <circle cx="16" cy="18" r="9" fill="none" stroke="#FFFFFF" stroke-width="2"/>
                    <path d="M9 14c5 2 9 2 14 0M11 24c4-3 6-7 7-13" fill="none" stroke="#FFFFFF" stroke-width="1.8" stroke-linecap="round"/>
                    <text x="40" y="18" fill="currentColor" font-family="Inter, sans-serif" font-size="13" font-weight="800">PanData</text>
                    <text x="40" y="30" fill="#DE5035" font-family="JetBrains Mono, monospace" font-size="9" font-weight="600" letter-spacing="1.5">VOLLEY</text>
                </svg>
            <?php endif; ?>
        </a>

        <div class="auth-header__actions">
            <?php require __DIR__ . '/partials/lang-switcher.html.php'; ?>
            <?php require __DIR__ . '/partials/theme-toggle.html.php'; ?>
        </div>
    </header>

    <main class="privacy-main" id="main-content" aria-labelledby="privacy-heading">
        <section class="privacy-header-card">
            <a class="privacy-back-link" href="<?= htmlspecialchars($resolvedBackHref, ENT_QUOTES, 'UTF-8') ?>">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5"/>
                    <path d="M12 19l-7-7 7-7"/>
                </svg>
                <span><?= htmlspecialchars($resolvedBackLabel, ENT_QUOTES, 'UTF-8') ?></span>
            </a>

            <div class="privacy-header-card__meta">
                <span class="auth-badge"><?= htmlspecialchars($tr('privacy.badge'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="privacy-updated"><?= htmlspecialchars($tr('privacy.updated'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>

            <h1 id="privacy-heading" class="privacy-title">
                <?= htmlspecialchars($tr('privacy.heading'), ENT_QUOTES, 'UTF-8') ?>
            </h1>
            <p class="privacy-intro">
                <?= htmlspecialchars($tr('privacy.intro'), ENT_QUOTES, 'UTF-8') ?>
            </p>
        </section>

        <article class="privacy-card">
            <section class="privacy-section" aria-labelledby="privacy-s1">
                <h2 id="privacy-s1" class="privacy-section__title"><?= htmlspecialchars($tr('privacy.s1.title'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="privacy-section__text"><?= htmlspecialchars($tr('privacy.s1.body'), ENT_QUOTES, 'UTF-8') ?></p>
            </section>

            <section class="privacy-section" aria-labelledby="privacy-s2">
                <h2 id="privacy-s2" class="privacy-section__title"><?= htmlspecialchars($tr('privacy.s2.title'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="privacy-section__text"><?= htmlspecialchars($tr('privacy.s2.body'), ENT_QUOTES, 'UTF-8') ?></p>
                <ul class="privacy-list">
                    <li><?= htmlspecialchars($tr('privacy.s2.item1'), ENT_QUOTES, 'UTF-8') ?></li>
                    <li><?= htmlspecialchars($tr('privacy.s2.item2'), ENT_QUOTES, 'UTF-8') ?></li>
                    <li><?= htmlspecialchars($tr('privacy.s2.item3'), ENT_QUOTES, 'UTF-8') ?></li>
                    <li><?= htmlspecialchars($tr('privacy.s2.item4'), ENT_QUOTES, 'UTF-8') ?></li>
                </ul>
            </section>

            <section class="privacy-section" aria-labelledby="privacy-s3">
                <h2 id="privacy-s3" class="privacy-section__title"><?= htmlspecialchars($tr('privacy.s3.title'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="privacy-section__text"><?= htmlspecialchars($tr('privacy.s3.body'), ENT_QUOTES, 'UTF-8') ?></p>
                <ul class="privacy-list">
                    <li><?= htmlspecialchars($tr('privacy.s3.item1'), ENT_QUOTES, 'UTF-8') ?></li>
                    <li><?= htmlspecialchars($tr('privacy.s3.item2'), ENT_QUOTES, 'UTF-8') ?></li>
                    <li><?= htmlspecialchars($tr('privacy.s3.item3'), ENT_QUOTES, 'UTF-8') ?></li>
                    <li><?= htmlspecialchars($tr('privacy.s3.item4'), ENT_QUOTES, 'UTF-8') ?></li>
                </ul>
            </section>

            <section class="privacy-section" aria-labelledby="privacy-s4">
                <h2 id="privacy-s4" class="privacy-section__title"><?= htmlspecialchars($tr('privacy.s4.title'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="privacy-section__text"><?= htmlspecialchars($tr('privacy.s4.body'), ENT_QUOTES, 'UTF-8') ?></p>
                <ul class="privacy-list">
                    <li><?= htmlspecialchars($tr('privacy.s4.item1'), ENT_QUOTES, 'UTF-8') ?></li>
                    <li><?= htmlspecialchars($tr('privacy.s4.item2'), ENT_QUOTES, 'UTF-8') ?></li>
                    <li><?= htmlspecialchars($tr('privacy.s4.item3'), ENT_QUOTES, 'UTF-8') ?></li>
                    <li><?= htmlspecialchars($tr('privacy.s4.item4'), ENT_QUOTES, 'UTF-8') ?></li>
                </ul>
            </section>

            <section class="privacy-section" aria-labelledby="privacy-s5">
                <h2 id="privacy-s5" class="privacy-section__title"><?= htmlspecialchars($tr('privacy.s5.title'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="privacy-section__text"><?= htmlspecialchars($tr('privacy.s5.body'), ENT_QUOTES, 'UTF-8') ?></p>
                <ul class="privacy-list">
                    <li><?= htmlspecialchars($tr('privacy.s5.item1'), ENT_QUOTES, 'UTF-8') ?></li>
                    <li><?= htmlspecialchars($tr('privacy.s5.item2'), ENT_QUOTES, 'UTF-8') ?></li>
                    <li><?= htmlspecialchars($tr('privacy.s5.item3'), ENT_QUOTES, 'UTF-8') ?></li>
                    <li><?= htmlspecialchars($tr('privacy.s5.item4'), ENT_QUOTES, 'UTF-8') ?></li>
                </ul>
            </section>

            <section class="privacy-section" aria-labelledby="privacy-s6">
                <h2 id="privacy-s6" class="privacy-section__title"><?= htmlspecialchars($tr('privacy.s6.title'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="privacy-section__text"><?= htmlspecialchars($tr('privacy.s6.body'), ENT_QUOTES, 'UTF-8') ?></p>
            </section>

            <section class="privacy-section" aria-labelledby="privacy-s7">
                <h2 id="privacy-s7" class="privacy-section__title"><?= htmlspecialchars($tr('privacy.s7.title'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="privacy-section__text"><?= htmlspecialchars($tr('privacy.s7.body'), ENT_QUOTES, 'UTF-8') ?></p>
                <p class="privacy-section__text"><?= htmlspecialchars($tr('privacy.s7.contact'), ENT_QUOTES, 'UTF-8') ?></p>
            </section>
        </article>

        <footer class="privacy-footer">
            <small class="auth-footer__copy"><?= htmlspecialchars($tr('common.footer_copy'), ENT_QUOTES, 'UTF-8') ?></small>
            <a class="auth-footer__link" href="<?= htmlspecialchars($resolvedBackHref, ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($resolvedBackLabel, ENT_QUOTES, 'UTF-8') ?>
            </a>
        </footer>
    </main>
</div>
