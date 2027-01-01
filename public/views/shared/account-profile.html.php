<?php
/** @var \App\Model\User $user */
$tr = isset($t) && is_callable($t) ? $t : static fn (string $k, array $p = []): string => $k;
$profileAction = (string) ($profileActionUrl ?? '/profile');
$passwordAction = (string) ($passwordActionUrl ?? '/profile/password');
$profileCsrf = (string) ($profileCsrfToken ?? '');
$passwordCsrf = (string) ($passwordCsrfToken ?? '');
$values = is_array($profileValues ?? null) ? $profileValues : [];
$errors = is_array($profileErrors ?? null) ? $profileErrors : [];
$pwErrors = is_array($passwordErrors ?? null) ? $passwordErrors : [];
$isPasswordOpen = !empty($openPasswordForm);
$successMessage = isset($flashSuccess) && is_string($flashSuccess) && $flashSuccess !== '' ? $flashSuccess : null;
$errorMessage = isset($flashError) && is_string($flashError) && $flashError !== '' ? $flashError : null;
$initials = (string) ($userInitials ?? 'U');

$firstNameValue = (string) ($values['first_name'] ?? $user->firstName);
$lastNameValue = (string) ($values['last_name'] ?? $user->lastName);
$roleLabel = $tr('role.' . $user->role->value);
$clubScopeLabel = $user->clubName !== null && $user->clubName !== '' ? $user->clubName : $tr('profile.global_scope');
$subtitle = $roleLabel . ' · ' . $clubScopeLabel;

$publicRoot = dirname(__DIR__, 2);
$rawAvatarPath = is_string($user->avatarPath) ? trim($user->avatarPath) : '';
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

<main class="profile-page" id="main-content">
    <?php if ($successMessage !== null): ?>
        <div class="profile-alert profile-alert--success" role="status">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"/>
                <path d="m9 12 2 2 4-4"/>
            </svg>
            <span><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    <?php endif; ?>

    <?php if ($errorMessage !== null): ?>
        <div class="profile-alert profile-alert--error" role="alert">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"/>
                <line x1="12" y1="8" x2="12" y2="12"/>
                <line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            <span><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    <?php endif; ?>

    <!-- Card 1: Identity Header & Avatar Upload -->
    <section class="profile-card profile-identity" aria-label="<?= htmlspecialchars($tr('profile.aria_identity'), ENT_QUOTES, 'UTF-8') ?>">
        <div class="profile-identity__main">
            <div class="profile-avatar">
                <?php if ($hasAvatarImage): ?>
                    <img
                        class="profile-avatar__img"
                        src="<?= htmlspecialchars($avatarUrl, ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars($tr('home.portrait_alt', ['name' => $user->fullName()]), ENT_QUOTES, 'UTF-8') ?>"
                        width="64"
                        height="64"
                        data-avatar-img
                    >
                    <span class="profile-avatar__initials is-hidden" aria-hidden="true" data-avatar-fallback>
                        <?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                <?php else: ?>
                    <span class="profile-avatar__initials" aria-hidden="true">
                        <?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                <?php endif; ?>
            </div>

            <div class="profile-identity__text">
                <h1 class="profile-identity__name"><?= htmlspecialchars($user->fullName(), ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="profile-identity__meta"><?= htmlspecialchars($subtitle, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </div>

        <div class="profile-identity__actions">
            <form
                class="profile-avatar-form"
                action="<?= htmlspecialchars($profileAction, ENT_QUOTES, 'UTF-8') ?>"
                method="POST"
                enctype="multipart/form-data"
                novalidate
            >
                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($profileCsrf, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="profile_action" value="avatar">

                <input
                    id="profile-avatar-input"
                    class="sr-only"
                    type="file"
                    name="avatar"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    data-avatar-input
                    <?= isset($errors['avatar']) ? 'aria-invalid="true" aria-describedby="profile-avatar-error"' : '' ?>
                >
                <label for="profile-avatar-input" class="profile-btn profile-btn--secondary"><?= htmlspecialchars($tr('profile.upload_photo'), ENT_QUOTES, 'UTF-8') ?></label>
                <button type="submit" class="profile-btn profile-btn--primary profile-avatar-submit" data-avatar-submit>
                    <?= htmlspecialchars($tr('common.save'), ENT_QUOTES, 'UTF-8') ?>
                </button>
                <span class="profile-avatar-filename" data-avatar-filename><?= htmlspecialchars($tr('profile.photo_hint'), ENT_QUOTES, 'UTF-8') ?></span>
            </form>

            <?php if ($hasAvatarImage): ?>
                <form
                    class="profile-avatar-remove-form"
                    action="<?= htmlspecialchars($profileAction, ENT_QUOTES, 'UTF-8') ?>"
                    method="POST"
                >
                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($profileCsrf, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="profile_action" value="remove_avatar">
                    <button type="submit" class="profile-btn profile-btn--ghost"><?= htmlspecialchars($tr('profile.remove_photo'), ENT_QUOTES, 'UTF-8') ?></button>
                </form>
            <?php endif; ?>

            <?php if (isset($errors['avatar'])): ?>
                <p class="profile-field__error profile-identity__error" id="profile-avatar-error" role="alert">
                    <?= htmlspecialchars((string) $errors['avatar'], ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>
        </div>
    </section>

    <!-- Card 2: Profile Details -->
    <section class="profile-card" aria-labelledby="profile-details-heading">
        <h2 class="profile-card__title" id="profile-details-heading"><?= htmlspecialchars($tr('profile.details_heading'), ENT_QUOTES, 'UTF-8') ?></h2>

        <form
            class="profile-form"
            action="<?= htmlspecialchars($profileAction, ENT_QUOTES, 'UTF-8') ?>"
            method="POST"
            enctype="multipart/form-data"
            novalidate
        >
            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($profileCsrf, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="profile_action" value="details">

            <div class="profile-form__grid">
                <div class="profile-field">
                    <label class="profile-label" for="profile-first-name"><?= htmlspecialchars($tr('profile.first_name'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        id="profile-first-name"
                        class="profile-input<?= isset($errors['first_name']) ? ' is-invalid' : '' ?>"
                        type="text"
                        name="first_name"
                        value="<?= htmlspecialchars($firstNameValue, ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="80"
                        autocomplete="given-name"
                        required
                        <?= isset($errors['first_name']) ? 'aria-invalid="true" aria-describedby="profile-first-name-error"' : '' ?>
                    >
                    <?php if (isset($errors['first_name'])): ?>
                        <p class="profile-field__error" id="profile-first-name-error" role="alert">
                            <?= htmlspecialchars((string) $errors['first_name'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    <?php endif; ?>
                </div>

                <div class="profile-field">
                    <label class="profile-label" for="profile-last-name"><?= htmlspecialchars($tr('profile.last_name'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        id="profile-last-name"
                        class="profile-input<?= isset($errors['last_name']) ? ' is-invalid' : '' ?>"
                        type="text"
                        name="last_name"
                        value="<?= htmlspecialchars($lastNameValue, ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="80"
                        autocomplete="family-name"
                        required
                        <?= isset($errors['last_name']) ? 'aria-invalid="true" aria-describedby="profile-last-name-error"' : '' ?>
                    >
                    <?php if (isset($errors['last_name'])): ?>
                        <p class="profile-field__error" id="profile-last-name-error" role="alert">
                            <?= htmlspecialchars((string) $errors['last_name'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    <?php endif; ?>
                </div>

                <div class="profile-field">
                    <label class="profile-label" for="profile-email"><?= htmlspecialchars($tr('profile.work_email'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        id="profile-email"
                        class="profile-input profile-input--readonly"
                        type="email"
                        value="<?= htmlspecialchars($user->email, ENT_QUOTES, 'UTF-8') ?>"
                        readonly
                        aria-readonly="true"
                    >
                </div>

                <div class="profile-field">
                    <label class="profile-label" for="profile-role"><?= htmlspecialchars($tr('profile.club_role'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        id="profile-role"
                        class="profile-input profile-input--readonly"
                        type="text"
                        value="<?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?>"
                        readonly
                        aria-readonly="true"
                    >
                </div>

                <div class="profile-field profile-field--full">
                    <label class="profile-label" for="profile-club-scope"><?= htmlspecialchars($tr('profile.club_scope'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        id="profile-club-scope"
                        class="profile-input profile-input--readonly"
                        type="text"
                        value="<?= htmlspecialchars($clubScopeLabel, ENT_QUOTES, 'UTF-8') ?>"
                        readonly
                        aria-readonly="true"
                    >
                </div>
            </div>

            <div class="profile-form__actions">
                <button type="submit" class="profile-btn profile-btn--primary"><?= htmlspecialchars($tr('common.save_changes'), ENT_QUOTES, 'UTF-8') ?></button>
            </div>
        </form>
    </section>

    <!-- Card 3: Security & Preferences -->
    <section class="profile-card" aria-labelledby="profile-security-heading">
        <h2 class="profile-card__title" id="profile-security-heading"><?= htmlspecialchars($tr('profile.security_heading'), ENT_QUOTES, 'UTF-8') ?></h2>

        <div class="profile-setting-row">
            <div class="profile-setting-row__info">
                <h3 class="profile-setting-row__title"><?= htmlspecialchars($tr('auth.password'), ENT_QUOTES, 'UTF-8') ?></h3>
                <p class="profile-setting-row__desc">
                    <?= htmlspecialchars($user->updatedAt->format('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>
                </p>
            </div>

            <button
                type="button"
                class="profile-btn profile-btn--secondary"
                data-password-toggle
                aria-expanded="<?= $isPasswordOpen ? 'true' : 'false' ?>"
                aria-controls="profile-password-panel"
            >
                <?= htmlspecialchars($tr('profile.change_password'), ENT_QUOTES, 'UTF-8') ?>
            </button>
        </div>

        <div
            id="profile-password-panel"
            class="profile-password-panel"
            <?= $isPasswordOpen ? '' : 'hidden' ?>
        >
            <form
                class="profile-form"
                action="<?= htmlspecialchars($passwordAction, ENT_QUOTES, 'UTF-8') ?>"
                method="POST"
                novalidate
            >
                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($passwordCsrf, ENT_QUOTES, 'UTF-8') ?>">

                <div class="profile-field">
                    <label class="profile-label" for="current-password"><?= htmlspecialchars($tr('profile.current_password'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        id="current-password"
                        class="profile-input<?= isset($pwErrors['current_password']) ? ' is-invalid' : '' ?>"
                        type="password"
                        name="current_password"
                        autocomplete="current-password"
                        required
                        <?= isset($pwErrors['current_password']) ? 'aria-invalid="true" aria-describedby="current-password-error"' : '' ?>
                    >
                    <?php if (isset($pwErrors['current_password'])): ?>
                        <p class="profile-field__error" id="current-password-error" role="alert">
                            <?= htmlspecialchars((string) $pwErrors['current_password'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    <?php endif; ?>
                </div>

                <div class="profile-form__grid">
                    <div class="profile-field">
                        <label class="profile-label" for="new-password"><?= htmlspecialchars($tr('profile.new_password'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input
                            id="new-password"
                            class="profile-input<?= isset($pwErrors['new_password']) ? ' is-invalid' : '' ?>"
                            type="password"
                            name="new_password"
                            autocomplete="new-password"
                            minlength="8"
                            required
                            <?= isset($pwErrors['new_password']) ? 'aria-invalid="true" aria-describedby="new-password-error"' : '' ?>
                        >
                        <?php if (isset($pwErrors['new_password'])): ?>
                            <p class="profile-field__error" id="new-password-error" role="alert">
                                <?= htmlspecialchars((string) $pwErrors['new_password'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="profile-field">
                        <label class="profile-label" for="confirm-password"><?= htmlspecialchars($tr('profile.confirm_password'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input
                            id="confirm-password"
                            class="profile-input<?= isset($pwErrors['confirm_password']) ? ' is-invalid' : '' ?>"
                            type="password"
                            name="confirm_password"
                            autocomplete="new-password"
                            minlength="8"
                            required
                            <?= isset($pwErrors['confirm_password']) ? 'aria-invalid="true" aria-describedby="confirm-password-error"' : '' ?>
                        >
                        <?php if (isset($pwErrors['confirm_password'])): ?>
                            <p class="profile-field__error" id="confirm-password-error" role="alert">
                                <?= htmlspecialchars((string) $pwErrors['confirm_password'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="profile-form__actions">
                    <button type="button" class="profile-btn profile-btn--secondary" data-password-cancel><?= htmlspecialchars($tr('common.cancel'), ENT_QUOTES, 'UTF-8') ?></button>
                    <button type="submit" class="profile-btn profile-btn--primary"><?= htmlspecialchars($tr('profile.update_password'), ENT_QUOTES, 'UTF-8') ?></button>
                </div>
            </form>
        </div>

        <div class="profile-setting-row profile-setting-row--bordered">
            <div class="profile-setting-row__info">
                <h3 class="profile-setting-row__title"><?= htmlspecialchars($tr('profile.appearance'), ENT_QUOTES, 'UTF-8') ?></h3>
                <p class="profile-setting-row__desc"><?= htmlspecialchars($tr('profile.appearance_hint'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>

            <div class="profile-theme-switch" role="group" aria-label="<?= htmlspecialchars($tr('profile.appearance'), ENT_QUOTES, 'UTF-8') ?>">
                <button
                    type="button"
                    class="profile-theme-switch__btn"
                    data-theme-choice="light"
                    aria-pressed="false"
                >
                    <?= htmlspecialchars($tr('profile.theme_light'), ENT_QUOTES, 'UTF-8') ?>
                </button>
                <button
                    type="button"
                    class="profile-theme-switch__btn"
                    data-theme-choice="dark"
                    aria-pressed="false"
                >
                    <?= htmlspecialchars($tr('profile.theme_dark'), ENT_QUOTES, 'UTF-8') ?>
                </button>
            </div>
        </div>
    </section>
</main>
