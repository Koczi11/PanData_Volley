<?php
use App\Model\Club;
use App\Model\User;

/** @var list<User> $clubAdmins */
/** @var list<Club> $allClubs */
/** @var int $currentUserId */
/** @var string $filterQuery */
/** @var string $filterClubId */
/** @var string $filterStatus */
/** @var array<string, string> $formErrors */
/** @var array<string, string> $formValues */
/** @var ?string $flashSuccess */
/** @var ?string $flashError */
/** @var string $createAdminCsrfToken */
/** @var string $toggleCsrfToken */
$tr = isset($t) && is_callable($t) ? $t : static fn (string $k, array $p = []): string => $k;
?>

<main class="app-shell platform-page" id="main-content" aria-label="<?= htmlspecialchars($tr('platform.admins_title'), ENT_QUOTES, 'UTF-8') ?>">
    <section class="platform-page-header">
        <div>
            <span class="workspace-banner__badge"><?= htmlspecialchars($tr('platform.badge.club_admins'), ENT_QUOTES, 'UTF-8') ?></span>
            <h1 class="platform-page-header__title"><?= htmlspecialchars($tr('platform.admins_title'), ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="platform-page-header__desc">
                <?= htmlspecialchars($tr('platform.section_desc.admins'), ENT_QUOTES, 'UTF-8') ?>
            </p>
        </div>
        <div class="platform-page-header__actions">
            <a class="platform-btn platform-btn--ghost" href="/platform/users"><?= htmlspecialchars($tr('platform.view_all_users'), ENT_QUOTES, 'UTF-8') ?> &rarr;</a>
        </div>
    </section>

    <?php if (!empty($flashSuccess)): ?>
        <div class="platform-alert platform-alert--success" role="status">
            <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
            <span><?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="platform-alert platform-alert--error" role="alert">
            <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
            <span><?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    <?php endif; ?>

    <?php require __DIR__ . '/_credentials-banner.html.php'; ?>

    <section class="platform-card" aria-labelledby="create-admin-heading">
        <header class="platform-card__header">
            <div>
                <h2 id="create-admin-heading" class="platform-card__title"><?= htmlspecialchars($tr('platform.add_club_admin'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="platform-card__subtitle"><?= htmlspecialchars($tr('platform.provision_admin_sub'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </header>

        <form class="platform-form" method="POST" action="/platform/admins">
            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($createAdminCsrfToken, ENT_QUOTES, 'UTF-8') ?>">

            <div class="platform-form__grid">
                <div class="platform-field">
                    <label for="new-admin-club"><?= htmlspecialchars($tr('platform.col.club'), ENT_QUOTES, 'UTF-8') ?> *</label>
                    <?php $selectedClubId = (string) ($formValues['club_id'] ?? ''); ?>
                    <select id="new-admin-club" name="club_id" required>
                        <option value=""><?= htmlspecialchars($tr('common.select'), ENT_QUOTES, 'UTF-8') ?></option>
                        <?php foreach ($allClubs as $clubOption): ?>
                            <option value="<?= htmlspecialchars((string) $clubOption->id, ENT_QUOTES, 'UTF-8') ?>" <?= $selectedClubId === (string) $clubOption->id ? 'selected' : '' ?>>
                                <?= htmlspecialchars($clubOption->name, ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($clubOption->city, ENT_QUOTES, 'UTF-8') ?><?= $clubOption->isActive ? '' : ' — ' . htmlspecialchars($tr('common.inactive'), ENT_QUOTES, 'UTF-8') ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!empty($formErrors['club_id'])): ?>
                        <span class="platform-field__error"><?= htmlspecialchars($formErrors['club_id'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="platform-field">
                    <label for="new-admin-first"><?= htmlspecialchars($tr('profile.first_name'), ENT_QUOTES, 'UTF-8') ?> *</label>
                    <input
                        id="new-admin-first"
                        type="text"
                        name="first_name"
                        required
                        maxlength="80"
                        value="<?= htmlspecialchars((string) ($formValues['first_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <?php if (!empty($formErrors['first_name'])): ?>
                        <span class="platform-field__error"><?= htmlspecialchars($formErrors['first_name'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="platform-field">
                    <label for="new-admin-last"><?= htmlspecialchars($tr('profile.last_name'), ENT_QUOTES, 'UTF-8') ?> *</label>
                    <input
                        id="new-admin-last"
                        type="text"
                        name="last_name"
                        required
                        maxlength="80"
                        value="<?= htmlspecialchars((string) ($formValues['last_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <?php if (!empty($formErrors['last_name'])): ?>
                        <span class="platform-field__error"><?= htmlspecialchars($formErrors['last_name'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="platform-field">
                    <label for="new-admin-email"><?= htmlspecialchars($tr('profile.work_email'), ENT_QUOTES, 'UTF-8') ?> *</label>
                    <input
                        id="new-admin-email"
                        type="email"
                        name="email"
                        required
                        maxlength="255"
                        placeholder="co-admin@club.com"
                        value="<?= htmlspecialchars((string) ($formValues['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <?php if (!empty($formErrors['email'])): ?>
                        <span class="platform-field__error"><?= htmlspecialchars($formErrors['email'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="platform-field">
                    <label for="new-admin-locale"><?= htmlspecialchars($tr('accounts.preferred_locale'), ENT_QUOTES, 'UTF-8') ?></label>
                    <?php $selectedLocale = (string) ($formValues['preferred_locale'] ?? 'pl'); ?>
                    <select id="new-admin-locale" name="preferred_locale">
                        <option value="pl" <?= $selectedLocale === 'pl' ? 'selected' : '' ?>><?= htmlspecialchars($tr('common.locale_pl'), ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="en" <?= $selectedLocale === 'en' ? 'selected' : '' ?>><?= htmlspecialchars($tr('common.locale_en'), ENT_QUOTES, 'UTF-8') ?></option>
                    </select>
                    <?php if (!empty($formErrors['preferred_locale'])): ?>
                        <span class="platform-field__error"><?= htmlspecialchars($formErrors['preferred_locale'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="platform-form__footer">
                <button type="submit" class="platform-btn platform-btn--primary">
                    <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                    <span><?= htmlspecialchars($tr('platform.provision_admin_title'), ENT_QUOTES, 'UTF-8') ?></span>
                </button>
            </div>
        </form>
    </section>

    <section class="platform-card" aria-labelledby="admins-directory-heading">
        <header class="platform-card__header">
            <div>
                <h2 id="admins-directory-heading" class="platform-card__title"><?= htmlspecialchars($tr('platform.club_admin_list'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="platform-card__subtitle"><?= htmlspecialchars($tr('platform.showing_admins', ['count' => (string) count($clubAdmins)]), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </header>

        <form class="platform-filter-bar" method="GET" action="/platform/admins">
            <div class="platform-field platform-field--grow">
                <label for="admins-filter-q"><?= htmlspecialchars($tr('platform.filter.search'), ENT_QUOTES, 'UTF-8') ?></label>
                <input
                    id="admins-filter-q"
                    type="search"
                    name="q"
                    placeholder="<?= htmlspecialchars($tr('platform.filter.search_users_ph'), ENT_QUOTES, 'UTF-8') ?>"
                    value="<?= htmlspecialchars($filterQuery, ENT_QUOTES, 'UTF-8') ?>"
                >
            </div>

            <div class="platform-field">
                <label for="admins-filter-club"><?= htmlspecialchars($tr('platform.filter.club'), ENT_QUOTES, 'UTF-8') ?></label>
                <select id="admins-filter-club" name="club_id">
                    <option value="all" <?= $filterClubId === 'all' ? 'selected' : '' ?>><?= htmlspecialchars($tr('platform.filter.all_clubs'), ENT_QUOTES, 'UTF-8') ?></option>
                    <?php foreach ($allClubs as $clubOption): ?>
                        <option value="<?= htmlspecialchars((string) $clubOption->id, ENT_QUOTES, 'UTF-8') ?>" <?= $filterClubId === (string) $clubOption->id ? 'selected' : '' ?>>
                            <?= htmlspecialchars($clubOption->name, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="platform-field">
                <label for="admins-filter-status"><?= htmlspecialchars($tr('platform.filter.status'), ENT_QUOTES, 'UTF-8') ?></label>
                <select id="admins-filter-status" name="status">
                    <option value="all" <?= $filterStatus === 'all' ? 'selected' : '' ?>><?= htmlspecialchars($tr('matches.all_statuses'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="active" <?= $filterStatus === 'active' ? 'selected' : '' ?>><?= htmlspecialchars($tr('platform.filter.active_only'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="inactive" <?= $filterStatus === 'inactive' ? 'selected' : '' ?>><?= htmlspecialchars($tr('platform.filter.inactive_only'), ENT_QUOTES, 'UTF-8') ?></option>
                </select>
            </div>

            <div class="platform-filter-bar__actions">
                <button type="submit" class="platform-btn platform-btn--secondary"><?= htmlspecialchars($tr('common.filter'), ENT_QUOTES, 'UTF-8') ?></button>
                <?php if ($filterQuery !== '' || $filterClubId !== 'all' || $filterStatus !== 'all'): ?>
                    <a href="/platform/admins" class="platform-btn platform-btn--ghost"><?= htmlspecialchars($tr('common.reset'), ENT_QUOTES, 'UTF-8') ?></a>
                <?php endif; ?>
            </div>
        </form>

        <?php if ($clubAdmins === []): ?>
            <p class="platform-empty"><?= htmlspecialchars($tr('platform.no_admins'), ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
            <div class="platform-table-wrap">
                <table class="platform-table">
                    <thead>
                        <tr>
                            <th><?= htmlspecialchars($tr('platform.credentials_admin'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('platform.col.club'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('platform.col.club_status'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('platform.col.last_login'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('common.status'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('common.actions'), ENT_QUOTES, 'UTF-8') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($clubAdmins as $admin): ?>
                            <tr data-user-row="<?= htmlspecialchars((string) $admin->id, ENT_QUOTES, 'UTF-8') ?>">
                                <td>
                                    <strong><?= htmlspecialchars($admin->fullName(), ENT_QUOTES, 'UTF-8') ?></strong>
                                    <div class="platform-table__sub platform-mono"><?= htmlspecialchars($admin->email, ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td>
                                    <?php if ($admin->clubId !== null): ?>
                                        <a class="platform-table__primary-link" href="/platform/clubs/<?= htmlspecialchars((string) $admin->clubId, ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($admin->clubName ?? ($tr('platform.col.club') . ' #' . $admin->clubId), ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="platform-badge <?= $admin->clubIsActive === true ? 'platform-badge--success' : 'platform-badge--muted' ?>">
                                        <?= htmlspecialchars($tr($admin->clubIsActive === true ? 'common.active' : 'common.inactive'), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td class="platform-mono">
                                    <?= $admin->lastLoginAt !== null ? htmlspecialchars($admin->lastLoginAt->format('Y-m-d H:i'), ENT_QUOTES, 'UTF-8') : htmlspecialchars($tr('platform.never'), ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td>
                                    <span
                                        class="platform-badge <?= $admin->isActive ? 'platform-badge--success' : 'platform-badge--muted' ?>"
                                        data-user-status-badge="<?= htmlspecialchars((string) $admin->id, ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                        <?= htmlspecialchars($tr($admin->isActive ? 'common.active' : 'common.inactive'), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($admin->id === $currentUserId): ?>
                                        <span class="platform-pill"><?= htmlspecialchars($tr('platform.self_label'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php else: ?>
                                        <button
                                            type="button"
                                            class="platform-btn platform-btn--sm <?= $admin->isActive ? 'platform-btn--danger-outline' : 'platform-btn--success-outline' ?>"
                                            data-toggle-user
                                            data-user-id="<?= htmlspecialchars((string) $admin->id, ENT_QUOTES, 'UTF-8') ?>"
                                            data-active="<?= $admin->isActive ? '1' : '0' ?>"
                                            data-csrf-token="<?= htmlspecialchars($toggleCsrfToken, ENT_QUOTES, 'UTF-8') ?>"
                                        >
                                            <?= htmlspecialchars($tr($admin->isActive ? 'common.deactivate' : 'common.activate'), ENT_QUOTES, 'UTF-8') ?>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>
