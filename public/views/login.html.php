<?php
$stylesheets = ['/css/login.css'];
$hideDefaultThemeToggle = true;
$bodyClass = 'is-auth-page';

$roles = [
    'admin' => 'Admin',
    'coach' => 'Coach',
    'analyst' => 'Analyst',
    'player' => 'Player',
];
$currentRole = $selectedRole ?? '';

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
                <svg
                    class="auth-brand__fallback"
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

        <?php require __DIR__ . '/partials/theme-toggle.html.php'; ?>
    </header>

    <main class="auth-main">
        <section class="auth-hero" aria-labelledby="branding-heading">
            <p class="auth-eyebrow">PRO VOLLEYBALL ANALYTICS</p>

            <h1 id="branding-heading" class="auth-hero__title">
                <span class="auth-desktop-only"><?= htmlspecialchars($heroTitle ?? 'Professional Analysis System', ENT_QUOTES, 'UTF-8') ?></span>
                <span class="auth-mobile-only">Sign In</span>
            </h1>

            <p class="auth-hero__subtitle">
                <span class="auth-desktop-only">Synchronized YouTube match scouting, court rotation tracking, and player telemetry built for clubs, coaches, and analysts.</span>
                <span class="auth-mobile-only">Access match videos, court rotations, and team telemetry.</span>
            </p>
        </section>

        <section class="auth-card-column" aria-label="Sign In form">
            <div class="auth-card">
                <header class="auth-card__header">
                    <span class="auth-badge">AUTHORIZED ACCESS</span>
                    <h2 id="form-heading" class="auth-card__title">Sign In</h2>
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

                <form class="auth-form" action="/login" method="POST">
                    <input
                        type="hidden"
                        name="_csrf_token"
                        value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    >

                    <fieldset class="auth-roles">
                        <legend class="auth-label">SELECT ROLE</legend>
                        <div class="auth-roles__grid">
                            <?php foreach ($roles as $value => $label): ?>
                                <label class="auth-role-option">
                                    <input
                                        class="auth-role-option__input"
                                        type="radio"
                                        name="role"
                                        value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>"
                                        <?= $currentRole === $value ? 'checked' : '' ?>
                                    >
                                    <span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>

                    <div class="auth-field">
                        <label class="auth-label" for="email">WORK EMAIL</label>
                        <div class="auth-input-wrap">
                            <svg class="auth-input-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="5" width="18" height="14" rx="2"/>
                                <path d="M3 7l9 6 9-6"/>
                            </svg>
                            <input
                                class="auth-input"
                                type="email"
                                id="email"
                                name="email"
                                autocomplete="email"
                                placeholder="name@club.com"
                                value="<?= htmlspecialchars((string) ($enteredEmail ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                required
                            >
                        </div>
                    </div>

                    <div class="auth-field">
                        <div class="auth-field__head">
                            <label class="auth-label" for="password">PASSWORD</label>
                            <a class="auth-forgot-link" href="#forgot-password">
                                <span class="auth-desktop-only">Forgot password?</span>
                                <span class="auth-mobile-only">Forgot?</span>
                            </a>
                        </div>
                        <div class="auth-input-wrap">
                            <svg class="auth-input-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="5" y="11" width="14" height="10" rx="2"/>
                                <path d="M8 11V7a4 4 0 0 1 8 0v4"/>
                            </svg>
                            <input
                                class="auth-input"
                                type="password"
                                id="password"
                                name="password"
                                autocomplete="current-password"
                                placeholder="••••••••••••"
                                required
                            >
                        </div>
                    </div>

                    <div class="auth-remember">
                        <label class="auth-checkbox">
                            <input
                                class="auth-checkbox__input"
                                type="checkbox"
                                name="remember_session"
                                value="1"
                                <?= !empty($rememberSession) ? 'checked' : '' ?>
                            >
                            <span class="auth-checkbox__box" aria-hidden="true">
                                <svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M3 8.5l3.2 3.2L13 5"/>
                                </svg>
                            </span>
                            <span class="auth-checkbox__text">Remember session</span>
                        </label>
                    </div>

                    <button class="auth-submit" type="submit">
                        <span>Sign In</span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14"/>
                            <path d="M13 6l6 6-6 6"/>
                        </svg>
                    </button>
                </form>
            </div>

            <footer class="auth-footer">
                <small class="auth-footer__copy">&copy; 2026 Pandata Volley</small>
                <nav class="auth-footer__nav" aria-label="Legal">
                    <a class="auth-footer__link" href="#privacy">
                        <span class="auth-desktop-only">Privacy Policy</span>
                        <span class="auth-mobile-only">Privacy</span>
                    </a>
                </nav>
            </footer>
        </section>
    </main>
</div>
