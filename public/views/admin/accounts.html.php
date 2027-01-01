<?php
/** @var \App\Model\Club $club */
/** @var list<\App\Model\User> $accounts */
/** @var array<int, \App\Model\PlayerProfile> $playerProfiles */
/** @var array{admin: int, coach: int, analyst: int, player: int} $roleCounts */
/** @var int $currentUserId */
/** @var array<string, string> $managedRoles */
/** @var array<string, string> $playerPositions */
/** @var array<string, string> $dominantHands */
/** @var array<string, string> $playerStatuses */
/** @var array<string, string> $supportedLocales */
/** @var array<string, mixed> $formValues */
/** @var array<string, string> $formErrors */

$createCsrf = (string) ($accountCreateCsrfToken ?? '');
$updateCsrf = (string) ($accountUpdateCsrfToken ?? '');
$toggleCsrf = (string) ($accountToggleCsrfToken ?? '');

$isModalOpen = !empty($openModal);
$activeModalMode = (string) ($modalMode ?? 'create');
$activeEditingId = isset($editingUserId) && is_int($editingUserId) ? $editingUserId : null;
$showRemoveAvatarInitial = $activeModalMode === 'edit' && !empty($editingHasAvatar);

$values = is_array($formValues ?? null) ? $formValues : [];
$errors = is_array($formErrors ?? null) ? $formErrors : [];

$successMessage = isset($flashSuccess) && is_string($flashSuccess) && $flashSuccess !== '' ? $flashSuccess : null;
$errorMessage = isset($flashError) && is_string($flashError) && $flashError !== '' ? $flashError : null;

$publicRoot = dirname(__DIR__, 2);

$resolveAvatarUrl = static function (?string $rawPath) use ($publicRoot): ?string {
    if (!is_string($rawPath)) {
        return null;
    }

    $trimmed = trim($rawPath);
    if (
        $trimmed === ''
        || (!str_starts_with($trimmed, '/uploads/') && !str_starts_with($trimmed, '/assets/'))
        || str_contains($trimmed, '..')
    ) {
        return null;
    }

    $fullPath = $publicRoot . $trimmed;
    if (!is_file($fullPath)) {
        return null;
    }

    $mtime = filemtime($fullPath);
    return $mtime !== false ? $trimmed . '?v=' . $mtime : $trimmed;
};

$computeInitials = static function (\App\Model\User $account): string {
    $first = mb_substr(trim($account->firstName), 0, 1);
    $last = mb_substr(trim($account->lastName), 0, 1);
    $combined = mb_strtoupper($first . $last);
    return $combined !== '' ? $combined : 'U';
};

$encodeAccountPayload = static function (\App\Model\User $account, ?\App\Model\PlayerProfile $profile, bool $hasAvatar): string {
    $payload = [
        'id' => $account->id,
        'firstName' => $account->firstName,
        'lastName' => $account->lastName,
        'email' => $account->email,
        'role' => $account->role->value,
        'preferredLocale' => $account->preferredLocale,
        'hasAvatar' => $hasAvatar,
        'profile' => $profile !== null ? [
            'jerseyNumber' => $profile->jerseyNumber !== null ? (string) $profile->jerseyNumber : '',
            'position' => $profile->position,
            'heightCm' => $profile->heightCm !== null ? (string) $profile->heightCm : '',
            'reachAttackCm' => $profile->reachAttackCm !== null ? (string) $profile->reachAttackCm : '',
            'reachBlockCm' => $profile->reachBlockCm !== null ? (string) $profile->reachBlockCm : '',
            'dominantHand' => $profile->dominantHand,
            'birthDate' => $profile->birthDate?->format('Y-m-d') ?? '',
            'status' => $profile->status,
        ] : null,
    ];

    return htmlspecialchars(
        json_encode(
            $payload,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
        ),
        ENT_QUOTES,
        'UTF-8'
    );
};

$tr = isset($t) && is_callable($t) ? $t : static fn (string $k, array $p = []): string => $k;
$modalTitleText = $activeModalMode === 'edit' ? $tr('accounts.edit_account') : $tr('accounts.add_account');
$modalSubmitText = $activeModalMode === 'edit' ? $tr('common.save_changes') : $tr('common.create');
$modalFormAction = ($activeModalMode === 'edit' && $activeEditingId !== null)
    ? sprintf('/admin/accounts/%d', $activeEditingId)
    : '/admin/accounts';
$modalActiveCsrf = $activeModalMode === 'edit' ? $updateCsrf : $createCsrf;

$defaultFirstName = (string) ($values['first_name'] ?? '');
$defaultLastName = (string) ($values['last_name'] ?? '');
$defaultEmail = (string) ($values['email'] ?? '');
$defaultRole = (string) ($values['role'] ?? 'player');
if (!array_key_exists($defaultRole, $managedRoles)) {
    $defaultRole = 'player';
}
$defaultLocale = (string) ($values['preferred_locale'] ?? 'en');
if (!array_key_exists($defaultLocale, $supportedLocales)) {
    $defaultLocale = 'en';
}
$defaultRemoveAvatar = !empty($values['remove_avatar']);
$defaultPosition = (string) ($values['position'] ?? 'outside_hitter');
$defaultJersey = (string) ($values['jersey_number'] ?? '');
$defaultHeight = (string) ($values['height_cm'] ?? '');
$defaultReachAttack = (string) ($values['reach_attack_cm'] ?? '');
$defaultReachBlock = (string) ($values['reach_block_cm'] ?? '');
$defaultDominantHand = (string) ($values['dominant_hand'] ?? 'right');
$defaultBirthDate = (string) ($values['birth_date'] ?? '');
$defaultPlayerStatus = (string) ($values['player_status'] ?? 'active');
$showPlayerFields = $defaultRole === 'player';

$roleBadgeClass = static function (string $roleCode): string {
    return match ($roleCode) {
        'coach' => 'accounts-role-pill--coach',
        'analyst' => 'accounts-role-pill--analyst',
        'player' => 'accounts-role-pill--player',
        default => 'accounts-role-pill--admin',
    };
};

$roleMetaClass = static function (string $roleCode): string {
    return match ($roleCode) {
        'coach' => 'is-coach',
        'analyst' => 'is-analyst',
        default => '',
    };
};
?>

<main class="app-shell accounts-page" id="main-content" aria-label="<?= htmlspecialchars($tr('accounts.aria.management'), ENT_QUOTES, 'UTF-8') ?>">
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

    <!-- Header Card -->
    <section class="accounts-header" aria-label="<?= htmlspecialchars($tr('accounts.aria.header'), ENT_QUOTES, 'UTF-8') ?>">
        <div class="accounts-header__body">
            <h1 class="accounts-header__title"><?= htmlspecialchars($tr('accounts.title'), ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="accounts-header__subtitle">
                <?= htmlspecialchars($tr('accounts.subtitle', ['club' => $club->name]), ENT_QUOTES, 'UTF-8') ?>
            </p>
        </div>

        <button type="button" class="club-btn club-btn--primary accounts-add-btn" data-account-open-create>
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                <circle cx="9" cy="7" r="4"/>
                <line x1="19" y1="8" x2="19" y2="14"/>
                <line x1="22" y1="11" x2="16" y2="11"/>
            </svg>
            <span class="club-btn__label-desktop"><?= htmlspecialchars($tr('accounts.add_account'), ENT_QUOTES, 'UTF-8') ?></span>
            <span class="club-btn__label-mobile"><?= htmlspecialchars($tr('common.add'), ENT_QUOTES, 'UTF-8') ?></span>
        </button>
    </section>

    <!-- 4-Card Role Breakdown Strip -->
    <section aria-label="<?= htmlspecialchars($tr('accounts.aria.role_counts'), ENT_QUOTES, 'UTF-8') ?>">
        <dl class="accounts-kpi-grid">
            <div class="accounts-kpi-card">
                <dt class="accounts-kpi-card__label"><?= htmlspecialchars($tr('accounts.admins'), ENT_QUOTES, 'UTF-8') ?></dt>
                <dd class="accounts-kpi-card__value"><?= (int) ($roleCounts['admin'] ?? 0) ?></dd>
            </div>

            <div class="accounts-kpi-card">
                <dt class="accounts-kpi-card__label"><?= htmlspecialchars($tr('accounts.coaches'), ENT_QUOTES, 'UTF-8') ?></dt>
                <dd class="accounts-kpi-card__value"><?= (int) ($roleCounts['coach'] ?? 0) ?></dd>
            </div>

            <div class="accounts-kpi-card">
                <dt class="accounts-kpi-card__label"><?= htmlspecialchars($tr('accounts.analysts'), ENT_QUOTES, 'UTF-8') ?></dt>
                <dd class="accounts-kpi-card__value accounts-kpi-card__value--analyst">
                    <?= (int) ($roleCounts['analyst'] ?? 0) ?>
                </dd>
            </div>

            <div class="accounts-kpi-card">
                <dt class="accounts-kpi-card__label"><?= htmlspecialchars($tr('accounts.players'), ENT_QUOTES, 'UTF-8') ?></dt>
                <dd class="accounts-kpi-card__value accounts-kpi-card__value--players">
                    <?= (int) ($roleCounts['player'] ?? 0) ?>
                </dd>
            </div>
        </dl>
    </section>

    <?php if ($accounts === []): ?>
        <section class="accounts-empty-card">
            <p class="accounts-empty-card__text"><?= htmlspecialchars($tr('accounts.empty'), ENT_QUOTES, 'UTF-8') ?></p>
        </section>
    <?php else: ?>
        <!-- Desktop 4-Column Table -->
        <section class="accounts-table-card" aria-label="<?= htmlspecialchars($tr('accounts.aria.table'), ENT_QUOTES, 'UTF-8') ?>">
            <div class="accounts-table-scroll">
                <table class="accounts-table">
                    <thead>
                        <tr>
                            <th scope="col"><?= htmlspecialchars($tr('accounts.col.name'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars($tr('accounts.col.email'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars($tr('accounts.col.role'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col" class="accounts-col-action"><?= htmlspecialchars($tr('accounts.col.action'), ENT_QUOTES, 'UTF-8') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($accounts as $account): ?>
                            <?php
                            $roleCode = $account->role->value;
                            $roleLabel = match ($roleCode) {
                                'admin' => $tr('accounts.role_short.admin'),
                                'coach' => $tr('accounts.role_short.coach'),
                                'analyst' => $tr('accounts.role_short.analyst'),
                                'player' => $tr('accounts.role_short.player'),
                                default => $account->role->label(),
                            };
                            $profile = $playerProfiles[$account->id] ?? null;
                            $avatarUrl = $resolveAvatarUrl($account->avatarPath);
                            $isManaged = array_key_exists($roleCode, $managedRoles);
                            $isSelf = $account->id === $currentUserId;

                            $playerMetaParts = [];
                            if ($roleCode === 'player' && $profile !== null) {
                                if ($profile->jerseyNumber !== null) {
                                    $playerMetaParts[] = '#' . $profile->jerseyNumber;
                                }
                                $posLabel = $playerPositions[$profile->position] ?? ucfirst(str_replace('_', ' ', $profile->position));
                                $playerMetaParts[] = $posLabel;
                            }
                            $playerMeta = implode(' · ', $playerMetaParts);
                            ?>
                            <tr class="<?= $account->isActive ? '' : 'is-inactive' ?>">
                                <td>
                                    <div class="accounts-user">
                                        <span class="accounts-avatar" aria-hidden="true">
                                            <?php if ($avatarUrl !== null): ?>
                                                <img
                                                    src="<?= htmlspecialchars($avatarUrl, ENT_QUOTES, 'UTF-8') ?>"
                                                    alt=""
                                                    width="32"
                                                    height="32"
                                                    loading="lazy"
                                                    decoding="async"
                                                >
                                            <?php else: ?>
                                                <span class="accounts-avatar__initials"><?= htmlspecialchars($computeInitials($account), ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php endif; ?>
                                        </span>
                                        <div class="accounts-user__text">
                                            <span class="accounts-user__name"><?= htmlspecialchars($account->fullName(), ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php if ($playerMeta !== ''): ?>
                                                <span class="accounts-user__meta"><?= htmlspecialchars($playerMeta, ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>

                                <td class="accounts-cell-email"><?= htmlspecialchars($account->email, ENT_QUOTES, 'UTF-8') ?></td>

                                <td>
                                    <div class="accounts-role-group">
                                        <span class="accounts-role-pill <?= htmlspecialchars($roleBadgeClass($roleCode), ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                        <?php if (!$account->isActive): ?>
                                            <span class="accounts-status-pill accounts-status-pill--inactive"><?= htmlspecialchars($tr('common.inactive'), ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <td class="accounts-col-action">
                                    <div class="accounts-actions">
                                        <?php if ($isManaged): ?>
                                            <button
                                                type="button"
                                                class="accounts-action-btn accounts-action-btn--edit"
                                                data-account-edit
                                                data-account-json="<?= $encodeAccountPayload($account, $profile, $avatarUrl !== null) ?>"
                                                aria-label="<?= htmlspecialchars($tr('accounts.edit_aria', ['name' => $account->fullName()]), ENT_QUOTES, 'UTF-8') ?>"
                                            ><?= htmlspecialchars($tr('common.edit'), ENT_QUOTES, 'UTF-8') ?></button>

                                            <form
                                                class="accounts-toggle-form"
                                                action="<?= htmlspecialchars(sprintf('/admin/accounts/%d/toggle', $account->id), ENT_QUOTES, 'UTF-8') ?>"
                                                method="POST"
                                            >
                                                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($toggleCsrf, ENT_QUOTES, 'UTF-8') ?>">
                                                <button
                                                    type="submit"
                                                    class="accounts-action-btn <?= $account->isActive ? 'accounts-action-btn--danger' : 'accounts-action-btn--activate' ?>"
                                                    aria-label="<?= htmlspecialchars($tr($account->isActive ? 'accounts.deactivate_aria' : 'accounts.activate_aria', ['name' => $account->fullName()]), ENT_QUOTES, 'UTF-8') ?>"
                                                ><?= htmlspecialchars($tr($account->isActive ? 'common.deactivate' : 'common.activate'), ENT_QUOTES, 'UTF-8') ?></button>
                                            </form>
                                        <?php elseif ($isSelf): ?>
                                            <a class="accounts-action-btn accounts-action-btn--edit" href="/admin/profile"><?= htmlspecialchars($tr('accounts.profile_link'), ENT_QUOTES, 'UTF-8') ?></a>
                                        <?php else: ?>
                                            <span class="accounts-protected-label"><?= htmlspecialchars($tr('accounts.protected'), ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Mobile Stacked Account Cards -->
        <section class="accounts-mobile-list" aria-label="<?= htmlspecialchars($tr('accounts.aria.mobile_list'), ENT_QUOTES, 'UTF-8') ?>">
            <?php foreach ($accounts as $account): ?>
                <?php
                $roleCode = $account->role->value;
                $roleLabel = match ($roleCode) {
                    'admin' => $tr('accounts.role_short.admin'),
                    'coach' => $tr('accounts.role_short.coach'),
                    'analyst' => $tr('accounts.role_short.analyst'),
                    'player' => $tr('accounts.role_short.player'),
                    default => $account->role->label(),
                };
                $profile = $playerProfiles[$account->id] ?? null;
                $avatarUrl = $resolveAvatarUrl($account->avatarPath);
                $isManaged = array_key_exists($roleCode, $managedRoles);
                $isSelf = $account->id === $currentUserId;
                $metaLine = $roleLabel . ' · ' . $account->email;
                if (!$account->isActive) {
                    $metaLine .= ' · ' . $tr('common.inactive');
                }
                ?>
                <article class="accounts-mobile-card<?= $account->isActive ? '' : ' is-inactive' ?>">
                    <div class="accounts-mobile-card__info">
                        <h2 class="accounts-mobile-card__name"><?= htmlspecialchars($account->fullName(), ENT_QUOTES, 'UTF-8') ?></h2>
                        <p class="accounts-mobile-card__meta <?= htmlspecialchars($roleMetaClass($roleCode), ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($metaLine, ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    </div>

                    <div class="accounts-mobile-card__actions">
                        <?php if ($isManaged): ?>
                            <button
                                type="button"
                                class="accounts-mobile-icon-btn"
                                data-account-edit
                                data-account-json="<?= $encodeAccountPayload($account, $profile, $avatarUrl !== null) ?>"
                                aria-label="<?= htmlspecialchars($tr('accounts.edit_aria', ['name' => $account->fullName()]), ENT_QUOTES, 'UTF-8') ?>"
                                title="<?= htmlspecialchars($tr('accounts.edit_account'), ENT_QUOTES, 'UTF-8') ?>"
                            >
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 20h9"/>
                                    <path d="M16.5 3.5a2.12 2.12 0 1 1 3 3L7 19l-4 1 1-4Z"/>
                                </svg>
                            </button>

                            <form
                                class="accounts-toggle-form"
                                action="<?= htmlspecialchars(sprintf('/admin/accounts/%d/toggle', $account->id), ENT_QUOTES, 'UTF-8') ?>"
                                method="POST"
                            >
                                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($toggleCsrf, ENT_QUOTES, 'UTF-8') ?>">
                                <button
                                    type="submit"
                                    class="accounts-mobile-icon-btn <?= $account->isActive ? 'accounts-mobile-icon-btn--danger' : 'accounts-mobile-icon-btn--activate' ?>"
                                    aria-label="<?= htmlspecialchars($tr($account->isActive ? 'accounts.deactivate_aria' : 'accounts.activate_aria', ['name' => $account->fullName()]), ENT_QUOTES, 'UTF-8') ?>"
                                    title="<?= htmlspecialchars($tr($account->isActive ? 'common.deactivate' : 'common.activate'), ENT_QUOTES, 'UTF-8') ?>"
                                >
                                    <?php if ($account->isActive): ?>
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M3 6h18"/>
                                            <path d="M8 6V4h8v2"/>
                                            <path d="M19 6l-1 14H6L5 6"/>
                                            <line x1="10" y1="11" x2="10" y2="17"/>
                                            <line x1="14" y1="11" x2="14" y2="17"/>
                                        </svg>
                                    <?php else: ?>
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <circle cx="12" cy="12" r="10"/>
                                            <path d="m9 12 2 2 4-4"/>
                                        </svg>
                                    <?php endif; ?>
                                </button>
                            </form>
                        <?php elseif ($isSelf): ?>
                            <a
                                class="accounts-mobile-icon-btn"
                                href="/admin/profile"
                                aria-label="<?= htmlspecialchars($tr('accounts.open_profile_aria'), ENT_QUOTES, 'UTF-8') ?>"
                                title="<?= htmlspecialchars($tr('accounts.profile_link'), ENT_QUOTES, 'UTF-8') ?>"
                            >
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="8" r="4"/>
                                    <path d="M4 20a8 8 0 0 1 16 0"/>
                                </svg>
                            </a>
                        <?php else: ?>
                            <span class="accounts-protected-label"><?= htmlspecialchars($tr('accounts.role_short.admin'), ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</main>

<!-- Create / Edit Account Modal -->
<div
    class="accounts-modal"
    id="account-modal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="account-modal-title"
    data-create-action="/admin/accounts"
    data-update-action-template="/admin/accounts/__ID__"
    data-create-csrf="<?= htmlspecialchars($createCsrf, ENT_QUOTES, 'UTF-8') ?>"
    data-update-csrf="<?= htmlspecialchars($updateCsrf, ENT_QUOTES, 'UTF-8') ?>"
    data-initial-mode="<?= htmlspecialchars($activeModalMode, ENT_QUOTES, 'UTF-8') ?>"
    data-open-on-load="<?= $isModalOpen ? 'true' : 'false' ?>"
    <?= $isModalOpen ? '' : 'hidden' ?>
>
    <div class="accounts-modal__backdrop" data-account-modal-close></div>
    <div class="accounts-modal__dialog">
        <header class="accounts-modal__header">
            <h2 class="accounts-modal__title" id="account-modal-title" data-modal-title>
                <?= htmlspecialchars($modalTitleText, ENT_QUOTES, 'UTF-8') ?>
            </h2>
            <button type="button" class="club-icon-btn" data-account-modal-close aria-label="<?= htmlspecialchars($tr('common.close'), ENT_QUOTES, 'UTF-8') ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 6 6 18"/>
                    <path d="m6 6 12 12"/>
                </svg>
            </button>
        </header>

        <form
            id="account-form"
            class="accounts-modal__form"
            method="POST"
            action="<?= htmlspecialchars($modalFormAction, ENT_QUOTES, 'UTF-8') ?>"
            enctype="multipart/form-data"
            novalidate
        >
            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($modalActiveCsrf, ENT_QUOTES, 'UTF-8') ?>" data-field-csrf>

            <!-- Avatar Picker -->
            <div class="accounts-avatar-field">
                <div class="accounts-avatar-field__row">
                    <input
                        id="account-avatar-input"
                        class="sr-only"
                        type="file"
                        name="avatar"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        data-account-avatar-input
                        <?= isset($errors['avatar']) ? 'aria-invalid="true" aria-describedby="account-avatar-error"' : '' ?>
                    >
                    <label for="account-avatar-input" class="club-btn club-btn--secondary"><?= htmlspecialchars($tr('accounts.choose_avatar'), ENT_QUOTES, 'UTF-8') ?></label>
                    <span class="club-logo-filename" data-account-avatar-filename><?= htmlspecialchars($tr('club.upload_hint'), ENT_QUOTES, 'UTF-8') ?></span>
                </div>

                <label
                    class="accounts-checkbox-row"
                    data-remove-avatar-wrap
                    <?= $showRemoveAvatarInitial ? '' : 'hidden' ?>
                >
                    <input
                        type="checkbox"
                        name="remove_avatar"
                        value="1"
                        data-field-remove-avatar
                        <?= $defaultRemoveAvatar ? 'checked' : '' ?>
                    >
                    <span><?= htmlspecialchars($tr('accounts.remove_avatar'), ENT_QUOTES, 'UTF-8') ?></span>
                </label>

                <?php if (isset($errors['avatar'])): ?>
                    <p class="club-field__error" id="account-avatar-error" role="alert">
                        <?= htmlspecialchars($errors['avatar'], ENT_QUOTES, 'UTF-8') ?>
                    </p>
                <?php endif; ?>
            </div>

            <div class="accounts-form-grid">
                <div class="club-field">
                    <label class="club-label" for="account-first-name"><?= htmlspecialchars($tr('profile.first_name'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        id="account-first-name"
                        class="club-input<?= isset($errors['first_name']) ? ' is-invalid' : '' ?>"
                        type="text"
                        name="first_name"
                        maxlength="80"
                        value="<?= htmlspecialchars($defaultFirstName, ENT_QUOTES, 'UTF-8') ?>"
                        required
                        data-field-first-name
                        <?= isset($errors['first_name']) ? 'aria-invalid="true" aria-describedby="account-first-name-error"' : '' ?>
                    >
                    <?php if (isset($errors['first_name'])): ?>
                        <p class="club-field__error" id="account-first-name-error" role="alert">
                            <?= htmlspecialchars($errors['first_name'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    <?php endif; ?>
                </div>

                <div class="club-field">
                    <label class="club-label" for="account-last-name"><?= htmlspecialchars($tr('profile.last_name'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        id="account-last-name"
                        class="club-input<?= isset($errors['last_name']) ? ' is-invalid' : '' ?>"
                        type="text"
                        name="last_name"
                        maxlength="80"
                        value="<?= htmlspecialchars($defaultLastName, ENT_QUOTES, 'UTF-8') ?>"
                        required
                        data-field-last-name
                        <?= isset($errors['last_name']) ? 'aria-invalid="true" aria-describedby="account-last-name-error"' : '' ?>
                    >
                    <?php if (isset($errors['last_name'])): ?>
                        <p class="club-field__error" id="account-last-name-error" role="alert">
                            <?= htmlspecialchars($errors['last_name'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    <?php endif; ?>
                </div>

                <div class="club-field club-field--full">
                    <label class="club-label" for="account-email"><?= htmlspecialchars($tr('profile.work_email'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        id="account-email"
                        class="club-input<?= isset($errors['email']) ? ' is-invalid' : '' ?>"
                        type="email"
                        name="email"
                        maxlength="255"
                        placeholder="<?= htmlspecialchars($tr('accounts.email_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                        value="<?= htmlspecialchars($defaultEmail, ENT_QUOTES, 'UTF-8') ?>"
                        required
                        data-field-email
                        <?= isset($errors['email']) ? 'aria-invalid="true" aria-describedby="account-email-error"' : '' ?>
                    >
                    <?php if (isset($errors['email'])): ?>
                        <p class="club-field__error" id="account-email-error" role="alert">
                            <?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    <?php endif; ?>
                </div>

                <div class="club-field">
                    <label class="club-label" for="account-role"><?= htmlspecialchars($tr('profile.club_role'), ENT_QUOTES, 'UTF-8') ?></label>
                    <select
                        id="account-role"
                        class="club-input<?= isset($errors['role']) ? ' is-invalid' : '' ?>"
                        name="role"
                        required
                        data-field-role
                        <?= isset($errors['role']) ? 'aria-invalid="true" aria-describedby="account-role-error"' : '' ?>
                    >
                        <?php foreach ($managedRoles as $roleKey => $roleOptionLabel): ?>
                            <option value="<?= htmlspecialchars($roleKey, ENT_QUOTES, 'UTF-8') ?>"<?= $defaultRole === $roleKey ? ' selected' : '' ?>>
                                <?= htmlspecialchars($roleOptionLabel, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['role'])): ?>
                        <p class="club-field__error" id="account-role-error" role="alert">
                            <?= htmlspecialchars($errors['role'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    <?php endif; ?>
                </div>

                <div class="club-field">
                    <label class="club-label" for="account-locale"><?= htmlspecialchars($tr('accounts.language'), ENT_QUOTES, 'UTF-8') ?></label>
                    <select
                        id="account-locale"
                        class="club-input<?= isset($errors['preferred_locale']) ? ' is-invalid' : '' ?>"
                        name="preferred_locale"
                        data-field-locale
                        <?= isset($errors['preferred_locale']) ? 'aria-invalid="true" aria-describedby="account-locale-error"' : '' ?>
                    >
                        <?php foreach ($supportedLocales as $localeKey => $localeLabel): ?>
                            <option value="<?= htmlspecialchars($localeKey, ENT_QUOTES, 'UTF-8') ?>"<?= $defaultLocale === $localeKey ? ' selected' : '' ?>>
                                <?= htmlspecialchars($localeLabel, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['preferred_locale'])): ?>
                        <p class="club-field__error" id="account-locale-error" role="alert">
                            <?= htmlspecialchars($errors['preferred_locale'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    <?php endif; ?>
                </div>

                <div class="club-field club-field--full">
                    <label class="club-label" for="account-password" data-password-label>
                        <?= htmlspecialchars($activeModalMode === 'edit' ? $tr('accounts.password_new_optional') : $tr('accounts.password_temp'), ENT_QUOTES, 'UTF-8') ?>
                    </label>
                    <input
                        id="account-password"
                        class="club-input<?= isset($errors['password']) ? ' is-invalid' : '' ?>"
                        type="password"
                        name="password"
                        autocomplete="new-password"
                        minlength="8"
                        maxlength="128"
                        placeholder="<?= htmlspecialchars($activeModalMode === 'edit' ? $tr('accounts.password_placeholder_edit') : $tr('accounts.password_placeholder_create'), ENT_QUOTES, 'UTF-8') ?>"
                        data-field-password
                        <?= $activeModalMode === 'create' ? 'required' : '' ?>
                        <?= isset($errors['password']) ? 'aria-invalid="true" aria-describedby="account-password-error"' : '' ?>
                    >
                    <p class="accounts-field-hint" data-password-hint>
                        <?= htmlspecialchars($activeModalMode === 'edit' ? $tr('accounts.password_hint_edit') : $tr('accounts.password_hint_create'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <?php if (isset($errors['password'])): ?>
                        <p class="club-field__error" id="account-password-error" role="alert">
                            <?= htmlspecialchars($errors['password'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Dynamic Athletic Profile Fields (visible when role = player) -->
            <fieldset class="accounts-player-section" data-player-fields <?= $showPlayerFields ? '' : 'hidden' ?>>
                <legend class="accounts-player-section__legend"><?= htmlspecialchars($tr('accounts.player_section_legend'), ENT_QUOTES, 'UTF-8') ?></legend>

                <div class="accounts-form-grid">
                    <div class="club-field">
                        <label class="club-label" for="account-position"><?= htmlspecialchars($tr('players.position'), ENT_QUOTES, 'UTF-8') ?></label>
                        <select
                            id="account-position"
                            class="club-input<?= isset($errors['position']) ? ' is-invalid' : '' ?>"
                            name="position"
                            data-field-position
                            <?= $showPlayerFields ? 'required' : '' ?>
                            <?= isset($errors['position']) ? 'aria-invalid="true" aria-describedby="account-position-error"' : '' ?>
                        >
                            <?php foreach ($playerPositions as $posKey => $posLabel): ?>
                                <option value="<?= htmlspecialchars($posKey, ENT_QUOTES, 'UTF-8') ?>"<?= $defaultPosition === $posKey ? ' selected' : '' ?>>
                                    <?= htmlspecialchars($posLabel, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['position'])): ?>
                            <p class="club-field__error" id="account-position-error" role="alert">
                                <?= htmlspecialchars($errors['position'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="club-field">
                        <label class="club-label" for="account-jersey"><?= htmlspecialchars($tr('accounts.jersey_number'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input
                            id="account-jersey"
                            class="club-input<?= isset($errors['jersey_number']) ? ' is-invalid' : '' ?>"
                            type="number"
                            name="jersey_number"
                            min="1"
                            max="99"
                            placeholder="1–99"
                            value="<?= htmlspecialchars($defaultJersey, ENT_QUOTES, 'UTF-8') ?>"
                            data-field-jersey
                            <?= isset($errors['jersey_number']) ? 'aria-invalid="true" aria-describedby="account-jersey-error"' : '' ?>
                        >
                        <?php if (isset($errors['jersey_number'])): ?>
                            <p class="club-field__error" id="account-jersey-error" role="alert">
                                <?= htmlspecialchars($errors['jersey_number'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="club-field">
                        <label class="club-label" for="account-height"><?= htmlspecialchars($tr('accounts.height_cm'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input
                            id="account-height"
                            class="club-input<?= isset($errors['height_cm']) ? ' is-invalid' : '' ?>"
                            type="number"
                            name="height_cm"
                            min="140"
                            max="235"
                            placeholder="140–235"
                            value="<?= htmlspecialchars($defaultHeight, ENT_QUOTES, 'UTF-8') ?>"
                            data-field-height
                            <?= isset($errors['height_cm']) ? 'aria-invalid="true" aria-describedby="account-height-error"' : '' ?>
                        >
                        <?php if (isset($errors['height_cm'])): ?>
                            <p class="club-field__error" id="account-height-error" role="alert">
                                <?= htmlspecialchars($errors['height_cm'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="club-field">
                        <label class="club-label" for="account-dominant-hand"><?= htmlspecialchars($tr('accounts.dominant_hand'), ENT_QUOTES, 'UTF-8') ?></label>
                        <select
                            id="account-dominant-hand"
                            class="club-input<?= isset($errors['dominant_hand']) ? ' is-invalid' : '' ?>"
                            name="dominant_hand"
                            data-field-dominant-hand
                            <?= isset($errors['dominant_hand']) ? 'aria-invalid="true" aria-describedby="account-hand-error"' : '' ?>
                        >
                            <?php foreach ($dominantHands as $handKey => $handLabel): ?>
                                <option value="<?= htmlspecialchars($handKey, ENT_QUOTES, 'UTF-8') ?>"<?= $defaultDominantHand === $handKey ? ' selected' : '' ?>>
                                    <?= htmlspecialchars($handLabel, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['dominant_hand'])): ?>
                            <p class="club-field__error" id="account-hand-error" role="alert">
                                <?= htmlspecialchars($errors['dominant_hand'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="club-field">
                        <label class="club-label" for="account-reach-attack"><?= htmlspecialchars($tr('accounts.reach_attack_cm'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input
                            id="account-reach-attack"
                            class="club-input<?= isset($errors['reach_attack_cm']) ? ' is-invalid' : '' ?>"
                            type="number"
                            name="reach_attack_cm"
                            min="200"
                            max="400"
                            placeholder="200–400"
                            value="<?= htmlspecialchars($defaultReachAttack, ENT_QUOTES, 'UTF-8') ?>"
                            data-field-reach-attack
                            <?= isset($errors['reach_attack_cm']) ? 'aria-invalid="true" aria-describedby="account-reach-attack-error"' : '' ?>
                        >
                        <?php if (isset($errors['reach_attack_cm'])): ?>
                            <p class="club-field__error" id="account-reach-attack-error" role="alert">
                                <?= htmlspecialchars($errors['reach_attack_cm'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="club-field">
                        <label class="club-label" for="account-reach-block"><?= htmlspecialchars($tr('accounts.reach_block_cm'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input
                            id="account-reach-block"
                            class="club-input<?= isset($errors['reach_block_cm']) ? ' is-invalid' : '' ?>"
                            type="number"
                            name="reach_block_cm"
                            min="190"
                            max="380"
                            placeholder="190–380"
                            value="<?= htmlspecialchars($defaultReachBlock, ENT_QUOTES, 'UTF-8') ?>"
                            data-field-reach-block
                            <?= isset($errors['reach_block_cm']) ? 'aria-invalid="true" aria-describedby="account-reach-block-error"' : '' ?>
                        >
                        <?php if (isset($errors['reach_block_cm'])): ?>
                            <p class="club-field__error" id="account-reach-block-error" role="alert">
                                <?= htmlspecialchars($errors['reach_block_cm'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="club-field">
                        <label class="club-label" for="account-birth-date"><?= htmlspecialchars($tr('accounts.birth_date'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input
                            id="account-birth-date"
                            class="club-input<?= isset($errors['birth_date']) ? ' is-invalid' : '' ?>"
                            type="date"
                            name="birth_date"
                            value="<?= htmlspecialchars($defaultBirthDate, ENT_QUOTES, 'UTF-8') ?>"
                            data-field-birth-date
                            <?= isset($errors['birth_date']) ? 'aria-invalid="true" aria-describedby="account-birth-date-error"' : '' ?>
                        >
                        <?php if (isset($errors['birth_date'])): ?>
                            <p class="club-field__error" id="account-birth-date-error" role="alert">
                                <?= htmlspecialchars($errors['birth_date'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="club-field">
                        <label class="club-label" for="account-player-status"><?= htmlspecialchars($tr('accounts.roster_status'), ENT_QUOTES, 'UTF-8') ?></label>
                        <select
                            id="account-player-status"
                            class="club-input<?= isset($errors['player_status']) ? ' is-invalid' : '' ?>"
                            name="player_status"
                            data-field-player-status
                            <?= isset($errors['player_status']) ? 'aria-invalid="true" aria-describedby="account-player-status-error"' : '' ?>
                        >
                            <?php foreach ($playerStatuses as $statusKey => $statusLabel): ?>
                                <option value="<?= htmlspecialchars($statusKey, ENT_QUOTES, 'UTF-8') ?>"<?= $defaultPlayerStatus === $statusKey ? ' selected' : '' ?>>
                                    <?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['player_status'])): ?>
                            <p class="club-field__error" id="account-player-status-error" role="alert">
                                <?= htmlspecialchars($errors['player_status'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </fieldset>

            <div class="accounts-modal__footer">
                <button type="button" class="club-btn club-btn--secondary" data-account-modal-close><?= htmlspecialchars($tr('common.cancel'), ENT_QUOTES, 'UTF-8') ?></button>
                <button type="submit" class="club-btn club-btn--primary" data-modal-submit>
                    <?= htmlspecialchars($modalSubmitText, ENT_QUOTES, 'UTF-8') ?>
                </button>
            </div>
        </form>
    </div>
</div>
