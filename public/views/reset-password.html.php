<?php
$stylesheets = ['/css/login.css'];
$hideDefaultThemeToggle = true;
$bodyClass = 'is-auth-page';

$tr = isset($t) && is_callable($t) ? $t : static fn (string $k, array $p = []): string => $k;
$isValid = !empty($tokenValid);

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

<div class="auth-page">
    <header class="auth-header">
        <a class="auth-brand" href="/" aria-label="PanData Volley">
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

    <main class="auth-main" id="main-content">
        <section class="auth-hero" aria-labelledby="reset-hero-heading">
            <p class="auth-eyebrow"><?= htmlspecialchars($tr('auth.eyebrow'), ENT_QUOTES, 'UTF-8') ?></p>
            <h1 id="reset-hero-heading" class="auth-hero__title">
                <?= htmlspecialchars($tr('auth.reset_hero_title'), ENT_QUOTES, 'UTF-8') ?>
            </h1>
            <p class="auth-hero__subtitle">
                <?= htmlspecialchars($tr('auth.reset_hero_subtitle'), ENT_QUOTES, 'UTF-8') ?>
            </p>
        </section>

        <section class="auth-card-column" aria-labelledby="reset-heading">
            <div class="auth-card">
                <?php if (!$isValid): ?>
                    <header class="auth-card__header">
                        <span class="auth-badge"><?= htmlspecialchars($tr('auth.reset_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                        <h2 id="reset-heading" class="auth-card__title"><?= htmlspecialchars($tr('auth.reset_invalid_heading'), ENT_QUOTES, 'UTF-8') ?></h2>
                    </header>

                    <div class="login-alert" role="alert">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/>
                            <line x1="12" y1="8" x2="12" y2="12.5"/>
                            <circle cx="12" cy="16" r="0.6" fill="currentColor" stroke="none"/>
                        </svg>
                        <span><?= htmlspecialchars($tr('auth.reset_invalid_message'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>

                    <div class="auth-card__footer-links">
                        <a class="auth-submit" href="/forgot-password">
                            <?= htmlspecialchars($tr('auth.reset_request_new'), ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    </div>
                <?php else: ?>
                    <header class="auth-card__header">
                        <span class="auth-badge"><?= htmlspecialchars($tr('auth.reset_badge'), ENT_QUOTES, 'UTF-8') ?></span>
                        <h2 id="reset-heading" class="auth-card__title"><?= htmlspecialchars($tr('auth.reset_heading'), ENT_QUOTES, 'UTF-8') ?></h2>
                        <p class="auth-card__subtitle">
                            <?= htmlspecialchars($tr('auth.reset_subtitle', ['email' => (string) ($accountEmail ?? '')]), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    </header>

                    <?php if (!empty($errorMessage)): ?>
                        <div class="login-alert" role="alert" aria-live="polite">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="9"/>
                                <line x1="12" y1="8" x2="12" y2="12.5"/>
                                <circle cx="12" cy="16" r="0.6" fill="currentColor" stroke="none"/>
                            </svg>
                            <span><?= htmlspecialchars((string) $errorMessage, ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    <?php endif; ?>

                    <form class="auth-form" action="/reset-password" method="POST">
                        <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="selector" value="<?= htmlspecialchars((string) ($selector ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="token" value="<?= htmlspecialchars((string) ($token ?? ''), ENT_QUOTES, 'UTF-8') ?>">

                        <div class="auth-field">
                            <label class="auth-label" for="new-password"><?= htmlspecialchars($tr('auth.new_password'), ENT_QUOTES, 'UTF-8') ?></label>
                            <div class="auth-input-wrap">
                                <svg class="auth-input-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="5" y="11" width="14" height="10" rx="2"/>
                                    <path d="M8 11V7a4 4 0 0 1 8 0v4"/>
                                </svg>
                                <input
                                    class="auth-input"
                                    type="password"
                                    id="new-password"
                                    name="password"
                                    autocomplete="new-password"
                                    placeholder="••••••••••••"
                                    required
                                >
                            </div>
                            <p class="auth-helper-text"><?= htmlspecialchars($tr('auth.password_hint'), ENT_QUOTES, 'UTF-8') ?></p>
                            <?php if (!empty($formErrors['password'])): ?>
                                <p class="auth-field-error" role="alert"><?= htmlspecialchars((string) $formErrors['password'], ENT_QUOTES, 'UTF-8') ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="auth-field">
                            <label class="auth-label" for="confirm-password"><?= htmlspecialchars($tr('auth.confirm_password'), ENT_QUOTES, 'UTF-8') ?></label>
                            <div class="auth-input-wrap">
                                <svg class="auth-input-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="5" y="11" width="14" height="10" rx="2"/>
                                    <path d="M8 11V7a4 4 0 0 1 8 0v4"/>
                                </svg>
                                <input
                                    class="auth-input"
                                    type="password"
                                    id="confirm-password"
                                    name="password_confirmation"
                                    autocomplete="new-password"
                                    placeholder="••••••••••••"
                                    required
                                >
                            </div>
                            <?php if (!empty($formErrors['password_confirmation'])): ?>
                                <p class="auth-field-error" role="alert"><?= htmlspecialchars((string) $formErrors['password_confirmation'], ENT_QUOTES, 'UTF-8') ?></p>
                            <?php endif; ?>
                        </div>

                        <button class="auth-submit" type="submit">
                            <span><?= htmlspecialchars($tr('auth.reset_submit'), ENT_QUOTES, 'UTF-8') ?></span>
                        </button>
                    </form>
                <?php endif; ?>

                <div class="auth-card__footer-links">
                    <a class="auth-inline-link" href="/login">
                        &larr; <?= htmlspecialchars($tr('auth.back_to_sign_in'), ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </div>
            </div>

            <footer class="auth-footer">
                <small class="auth-footer__copy"><?= htmlspecialchars($tr('common.footer_copy'), ENT_QUOTES, 'UTF-8') ?></small>
                <nav class="auth-footer__nav" aria-label="<?= htmlspecialchars($tr('common.legal'), ENT_QUOTES, 'UTF-8') ?>">
                    <a class="auth-footer__link" href="/privacy">
                        <span class="auth-desktop-only"><?= htmlspecialchars($tr('common.privacy_policy'), ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="auth-mobile-only"><?= htmlspecialchars($tr('common.privacy'), ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                </nav>
            </footer>
        </section>
    </main>
</div>
