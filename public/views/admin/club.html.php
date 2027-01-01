<?php
/** @var \App\Model\Club $club */
/** @var \App\Model\ClubOverview|null $overview */
$tr = isset($t) && is_callable($t) ? $t : static fn (string $k, array $p = []): string => $k;
$values = is_array($formValues ?? null) ? $formValues : [];
$errors = is_array($formErrors ?? null) ? $formErrors : [];
$isEditOpen = !empty($openEditForm);
$csrfToken = (string) ($clubUpdateCsrfToken ?? '');
$successMessage = isset($flashSuccess) && is_string($flashSuccess) && $flashSuccess !== '' ? $flashSuccess : null;
$errorMessage = isset($flashError) && is_string($flashError) && $flashError !== '' ? $flashError : null;

$coachesCount = $overview?->coachesCount ?? 0;
$analystsCount = $overview?->analystsCount ?? 0;
$playersCount = $overview?->playersCount ?? 0;

$coachesLabel = $coachesCount === 1 ? $tr('club.member_one') : $tr('club.member_other', ['count' => $coachesCount]);
$analystsLabel = $analystsCount === 1 ? $tr('club.member_one') : $tr('club.member_other', ['count' => $analystsCount]);
$playersLabel = $tr('club.registered_count', ['count' => $playersCount]);

$publicRoot = dirname(__DIR__, 2);
$rawLogoPath = is_string($club->logoPath) ? trim($club->logoPath) : '';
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

$desktopSubtitleParts = array_values(array_filter(
    [$club->league, $club->homeVenue ?? $club->city],
    static fn (?string $part): bool => $part !== null && trim($part) !== ''
));
$desktopSubtitle = $desktopSubtitleParts !== [] ? implode(' · ', $desktopSubtitleParts) : $tr('club.workspace_fallback');
$mobileSubtitle = ($club->league !== null && trim($club->league) !== '')
    ? $club->league
    : ($club->city !== '' ? $club->city : $tr('club.workspace_fallback'));

$venueValue = $club->homeVenue ?? ($club->city !== '' ? $club->city : null);
$contactEmailValue = $club->contactEmail;
?>

<main class="app-shell club-page" id="main-content" aria-label="<?= htmlspecialchars($tr('club.aria.profile'), ENT_QUOTES, 'UTF-8') ?>">
    <?php if ($successMessage !== null): ?>
        <div class="club-alert club-alert--success" role="status">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"/>
                <path d="m9 12 2 2 4-4"/>
            </svg>
            <span><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    <?php endif; ?>

    <?php if ($errorMessage !== null): ?>
        <div class="club-alert club-alert--error" role="alert">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"/>
                <line x1="12" y1="8" x2="12" y2="12"/>
                <line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            <span><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    <?php endif; ?>

    <!-- Card 1: Club Hero Card -->
    <section class="club-hero" aria-label="<?= htmlspecialchars($tr('club.aria.identity'), ENT_QUOTES, 'UTF-8') ?>">
        <div class="club-hero__crest">
            <?php if ($hasClubLogo): ?>
                <img
                    class="club-hero__crest-img"
                    src="<?= htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8') ?>"
                    alt="<?= htmlspecialchars($club->name . ' crest', ENT_QUOTES, 'UTF-8') ?>"
                    width="150"
                    height="150"
                    decoding="async"
                >
            <?php else: ?>
                <div class="club-hero__emblem" aria-hidden="true">
                    <svg class="club-hero__shield" viewBox="0 0 84 84" width="68" height="68" fill="none">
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
                    <span class="club-hero__short"><?= htmlspecialchars($club->shortName, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            <?php endif; ?>
        </div>

        <div class="club-hero__body">
            <p class="club-hero__eyebrow"><?= htmlspecialchars($tr('club.badge'), ENT_QUOTES, 'UTF-8') ?></p>
            <h1 class="club-hero__name"><?= htmlspecialchars($club->name, ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="club-hero__subtitle club-hero__subtitle--desktop"><?= htmlspecialchars($desktopSubtitle, ENT_QUOTES, 'UTF-8') ?></p>
            <p class="club-hero__subtitle club-hero__subtitle--mobile"><?= htmlspecialchars($mobileSubtitle, ENT_QUOTES, 'UTF-8') ?></p>
        </div>

        <div class="club-hero__actions">
            <button
                type="button"
                class="club-btn club-btn--primary"
                data-club-edit-toggle
                aria-expanded="<?= $isEditOpen ? 'true' : 'false' ?>"
                aria-controls="club-edit-panel"
            >
                <span class="club-btn__label-desktop"><?= htmlspecialchars($tr('club.edit_button_desktop'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="club-btn__label-mobile"><?= htmlspecialchars($tr('common.edit'), ENT_QUOTES, 'UTF-8') ?></span>
            </button>
        </div>
    </section>

    <!-- Collapsible Edit Club Info & Logo Upload Panel -->
    <section
        id="club-edit-panel"
        class="club-edit-card"
        aria-labelledby="club-edit-heading"
        <?= $isEditOpen ? '' : 'hidden' ?>
    >
        <div class="club-edit-card__header">
            <h2 class="club-edit-card__title" id="club-edit-heading"><?= htmlspecialchars($tr('club.edit_heading'), ENT_QUOTES, 'UTF-8') ?></h2>
            <button
                type="button"
                class="club-icon-btn"
                data-club-edit-cancel
                aria-label="<?= htmlspecialchars($tr('club.close_edit_aria'), ENT_QUOTES, 'UTF-8') ?>"
            >
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>

        <form
            class="club-form"
            action="/admin/club"
            method="POST"
            enctype="multipart/form-data"
            novalidate
        >
            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="club_action" value="update">

            <div class="club-logo-upload">
                <div class="club-logo-upload__controls">
                    <input
                        id="club-logo-input"
                        class="sr-only"
                        type="file"
                        name="logo"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        data-club-logo-input
                        <?= isset($errors['logo']) ? 'aria-invalid="true" aria-describedby="club-logo-error"' : '' ?>
                    >
                    <label for="club-logo-input" class="club-btn club-btn--secondary"><?= htmlspecialchars($tr('club.choose_crest'), ENT_QUOTES, 'UTF-8') ?></label>
                    <span class="club-logo-filename" data-club-logo-filename><?= htmlspecialchars($tr('club.upload_hint'), ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <?php if (isset($errors['logo'])): ?>
                    <p class="club-field__error" id="club-logo-error" role="alert">
                        <?= htmlspecialchars((string) $errors['logo'], ENT_QUOTES, 'UTF-8') ?>
                    </p>
                <?php endif; ?>
            </div>

            <div class="club-form__grid">
                <div class="club-field">
                    <label class="club-label" for="club-name"><?= htmlspecialchars($tr('club.name'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        id="club-name"
                        class="club-input<?= isset($errors['name']) ? ' is-invalid' : '' ?>"
                        type="text"
                        name="name"
                        value="<?= htmlspecialchars((string) ($values['name'] ?? $club->name), ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="150"
                        required
                        <?= isset($errors['name']) ? 'aria-invalid="true" aria-describedby="club-name-error"' : '' ?>
                    >
                    <?php if (isset($errors['name'])): ?>
                        <p class="club-field__error" id="club-name-error" role="alert">
                            <?= htmlspecialchars((string) $errors['name'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    <?php endif; ?>
                </div>

                <div class="club-field">
                    <label class="club-label" for="club-short-name"><?= htmlspecialchars($tr('club.short_name'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        id="club-short-name"
                        class="club-input<?= isset($errors['short_name']) ? ' is-invalid' : '' ?>"
                        type="text"
                        name="short_name"
                        value="<?= htmlspecialchars((string) ($values['short_name'] ?? $club->shortName), ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="32"
                        required
                        <?= isset($errors['short_name']) ? 'aria-invalid="true" aria-describedby="club-short-name-error"' : '' ?>
                    >
                    <?php if (isset($errors['short_name'])): ?>
                        <p class="club-field__error" id="club-short-name-error" role="alert">
                            <?= htmlspecialchars((string) $errors['short_name'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    <?php endif; ?>
                </div>

                <div class="club-field">
                    <label class="club-label" for="club-city"><?= htmlspecialchars($tr('club.city'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        id="club-city"
                        class="club-input<?= isset($errors['city']) ? ' is-invalid' : '' ?>"
                        type="text"
                        name="city"
                        value="<?= htmlspecialchars((string) ($values['city'] ?? $club->city), ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="100"
                        required
                        <?= isset($errors['city']) ? 'aria-invalid="true" aria-describedby="club-city-error"' : '' ?>
                    >
                    <?php if (isset($errors['city'])): ?>
                        <p class="club-field__error" id="club-city-error" role="alert">
                            <?= htmlspecialchars((string) $errors['city'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    <?php endif; ?>
                </div>

                <div class="club-field">
                    <label class="club-label" for="club-league"><?= htmlspecialchars($tr('club.league'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        id="club-league"
                        class="club-input<?= isset($errors['league']) ? ' is-invalid' : '' ?>"
                        type="text"
                        name="league"
                        value="<?= htmlspecialchars((string) ($values['league'] ?? ($club->league ?? '')), ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="100"
                        placeholder="<?= htmlspecialchars($tr('club.placeholder.league'), ENT_QUOTES, 'UTF-8') ?>"
                        <?= isset($errors['league']) ? 'aria-invalid="true" aria-describedby="club-league-error"' : '' ?>
                    >
                    <?php if (isset($errors['league'])): ?>
                        <p class="club-field__error" id="club-league-error" role="alert">
                            <?= htmlspecialchars((string) $errors['league'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    <?php endif; ?>
                </div>

                <div class="club-field">
                    <label class="club-label" for="club-season"><?= htmlspecialchars($tr('club.season'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        id="club-season"
                        class="club-input<?= isset($errors['current_season']) ? ' is-invalid' : '' ?>"
                        type="text"
                        name="current_season"
                        value="<?= htmlspecialchars((string) ($values['current_season'] ?? ($club->currentSeason ?? '')), ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="32"
                        placeholder="<?= htmlspecialchars($tr('club.placeholder.season'), ENT_QUOTES, 'UTF-8') ?>"
                        <?= isset($errors['current_season']) ? 'aria-invalid="true" aria-describedby="club-season-error"' : '' ?>
                    >
                    <?php if (isset($errors['current_season'])): ?>
                        <p class="club-field__error" id="club-season-error" role="alert">
                            <?= htmlspecialchars((string) $errors['current_season'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    <?php endif; ?>
                </div>

                <div class="club-field">
                    <label class="club-label" for="club-contact-email"><?= htmlspecialchars($tr('club.contact_email'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        id="club-contact-email"
                        class="club-input<?= isset($errors['contact_email']) ? ' is-invalid' : '' ?>"
                        type="email"
                        name="contact_email"
                        value="<?= htmlspecialchars((string) ($values['contact_email'] ?? ($club->contactEmail ?? '')), ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="255"
                        placeholder="<?= htmlspecialchars($tr('club.placeholder.email'), ENT_QUOTES, 'UTF-8') ?>"
                        <?= isset($errors['contact_email']) ? 'aria-invalid="true" aria-describedby="club-contact-email-error"' : '' ?>
                    >
                    <?php if (isset($errors['contact_email'])): ?>
                        <p class="club-field__error" id="club-contact-email-error" role="alert">
                            <?= htmlspecialchars((string) $errors['contact_email'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    <?php endif; ?>
                </div>

                <div class="club-field club-field--full">
                    <label class="club-label" for="club-home-venue"><?= htmlspecialchars($tr('club.home_venue'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        id="club-home-venue"
                        class="club-input<?= isset($errors['home_venue']) ? ' is-invalid' : '' ?>"
                        type="text"
                        name="home_venue"
                        value="<?= htmlspecialchars((string) ($values['home_venue'] ?? ($club->homeVenue ?? '')), ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="200"
                        placeholder="<?= htmlspecialchars($tr('club.placeholder.venue'), ENT_QUOTES, 'UTF-8') ?>"
                        <?= isset($errors['home_venue']) ? 'aria-invalid="true" aria-describedby="club-home-venue-error"' : '' ?>
                    >
                    <?php if (isset($errors['home_venue'])): ?>
                        <p class="club-field__error" id="club-home-venue-error" role="alert">
                            <?= htmlspecialchars((string) $errors['home_venue'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="club-form__actions">
                <button type="button" class="club-btn club-btn--secondary" data-club-edit-cancel><?= htmlspecialchars($tr('common.cancel'), ENT_QUOTES, 'UTF-8') ?></button>
                <button type="submit" class="club-btn club-btn--primary"><?= htmlspecialchars($tr('common.save_changes'), ENT_QUOTES, 'UTF-8') ?></button>
            </div>
        </form>

        <?php if ($hasClubLogo): ?>
            <form class="club-logo-remove-form" action="/admin/club" method="POST">
                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="club_action" value="remove_logo">
                <button type="submit" class="club-btn club-btn--ghost"><?= htmlspecialchars($tr('club.remove_current_crest'), ENT_QUOTES, 'UTF-8') ?></button>
            </form>
        <?php endif; ?>
    </section>

    <!-- Section 2: 5-Metric KPI Strip -->
    <section aria-label="<?= htmlspecialchars($tr('club.aria.metrics'), ENT_QUOTES, 'UTF-8') ?>">
        <dl class="club-kpi-grid">
            <div class="club-kpi-card">
                <dt class="club-kpi-card__label"><?= htmlspecialchars($tr('club.kpi.league'), ENT_QUOTES, 'UTF-8') ?></dt>
                <dd class="club-kpi-card__value<?= $club->league === null ? ' is-muted' : '' ?>">
                    <?= htmlspecialchars($club->league ?? $tr('club.not_set'), ENT_QUOTES, 'UTF-8') ?>
                </dd>
            </div>

            <div class="club-kpi-card">
                <dt class="club-kpi-card__label"><?= htmlspecialchars($tr('club.kpi.season'), ENT_QUOTES, 'UTF-8') ?></dt>
                <dd class="club-kpi-card__value<?= $club->currentSeason === null ? ' is-muted' : '' ?>">
                    <?= htmlspecialchars($club->currentSeason ?? $tr('club.not_set'), ENT_QUOTES, 'UTF-8') ?>
                </dd>
            </div>

            <div class="club-kpi-card club-kpi-card--wide-mobile">
                <dt class="club-kpi-card__label"><?= htmlspecialchars($tr('club.kpi.coaches'), ENT_QUOTES, 'UTF-8') ?></dt>
                <dd class="club-kpi-card__value"><?= htmlspecialchars($coachesLabel, ENT_QUOTES, 'UTF-8') ?></dd>
            </div>

            <div class="club-kpi-card club-kpi-card--wide-mobile">
                <dt class="club-kpi-card__label"><?= htmlspecialchars($tr('club.kpi.analysts'), ENT_QUOTES, 'UTF-8') ?></dt>
                <dd class="club-kpi-card__value"><?= htmlspecialchars($analystsLabel, ENT_QUOTES, 'UTF-8') ?></dd>
            </div>

            <div class="club-kpi-card club-kpi-card--wide-mobile">
                <dt class="club-kpi-card__label"><?= htmlspecialchars($tr('club.kpi.players'), ENT_QUOTES, 'UTF-8') ?></dt>
                <dd class="club-kpi-card__value club-kpi-card__value--accent">
                    <?= htmlspecialchars($playersLabel, ENT_QUOTES, 'UTF-8') ?>
                </dd>
            </div>
        </dl>
    </section>

    <!-- Section 3: Venue & Contact Card -->
    <section class="club-details-card" aria-label="<?= htmlspecialchars($tr('club.aria.venue_contact'), ENT_QUOTES, 'UTF-8') ?>">
        <dl class="club-details-grid">
            <div class="club-details__item">
                <dt class="club-details__label"><?= htmlspecialchars(mb_strtoupper($tr('club.home_venue')), ENT_QUOTES, 'UTF-8') ?></dt>
                <dd class="club-details__value<?= $venueValue === null ? ' is-muted' : '' ?>">
                    <?= htmlspecialchars($venueValue ?? $tr('club.not_configured'), ENT_QUOTES, 'UTF-8') ?>
                </dd>
            </div>

            <div class="club-details__item">
                <dt class="club-details__label"><?= htmlspecialchars(mb_strtoupper($tr('club.contact_email')), ENT_QUOTES, 'UTF-8') ?></dt>
                <dd class="club-details__value<?= $contactEmailValue === null ? ' is-muted' : '' ?>">
                    <?php if ($contactEmailValue !== null): ?>
                        <a
                            class="club-details__link"
                            href="mailto:<?= htmlspecialchars($contactEmailValue, ENT_QUOTES, 'UTF-8') ?>"
                        ><?= htmlspecialchars($contactEmailValue, ENT_QUOTES, 'UTF-8') ?></a>
                    <?php else: ?>
                        <?= htmlspecialchars($tr('club.not_configured'), ENT_QUOTES, 'UTF-8') ?>
                    <?php endif; ?>
                </dd>
            </div>
        </dl>
    </section>
</main>
