<?php
use App\Model\AuditLogEntry;
use App\Model\Club;
use App\Model\ClubOverview;
use App\Model\User;

/** @var Club $club */
/** @var ClubOverview $clubOverview */
/** @var list<User> $clubUsers */
/** @var list<AuditLogEntry> $clubAuditLogs */
/** @var int $currentUserId */
/** @var array<string, string> $clubFormErrors */
/** @var array<string, string> $clubFormValues */
/** @var array<string, string> $adminFormErrors */
/** @var array<string, string> $adminFormValues */
/** @var ?string $flashSuccess */
/** @var ?string $flashError */
/** @var string $updateClubCsrfToken */
/** @var string $createAdminCsrfToken */
/** @var string $toggleCsrfToken */
$tr = isset($t) && is_callable($t) ? $t : static fn (string $k, array $p = []): string => $k;
?>

<main class="app-shell platform-page" id="main-content" aria-label="<?= htmlspecialchars($tr('platform.club_details_title'), ENT_QUOTES, 'UTF-8') ?>">
    <nav class="platform-breadcrumb" aria-label="Breadcrumb">
        <a href="/platform"><?= htmlspecialchars($tr('platform.breadcrumb_platform'), ENT_QUOTES, 'UTF-8') ?></a>
        <span aria-hidden="true">/</span>
        <a href="/platform/clubs"><?= htmlspecialchars($tr('platform.breadcrumb_clubs'), ENT_QUOTES, 'UTF-8') ?></a>
        <span aria-hidden="true">/</span>
        <span><?= htmlspecialchars($club->name, ENT_QUOTES, 'UTF-8') ?></span>
    </nav>

    <section class="platform-page-header">
        <div>
            <div class="platform-page-header__badges">
                <span class="platform-pill"><?= htmlspecialchars($club->shortName, ENT_QUOTES, 'UTF-8') ?></span>
                <span
                    class="platform-badge <?= $club->isActive ? 'platform-badge--success' : 'platform-badge--muted' ?>"
                    data-club-status-badge="<?= htmlspecialchars((string) $club->id, ENT_QUOTES, 'UTF-8') ?>"
                >
                    <?= htmlspecialchars($tr($club->isActive ? 'common.active' : 'common.inactive'), ENT_QUOTES, 'UTF-8') ?>
                </span>
            </div>
            <h1 class="platform-page-header__title"><?= htmlspecialchars($club->name, ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="platform-page-header__desc">
                <?= htmlspecialchars($club->city, ENT_QUOTES, 'UTF-8') ?>
                <?php if ($club->league !== null): ?>
                    &middot; <?= htmlspecialchars($club->league, ENT_QUOTES, 'UTF-8') ?>
                <?php endif; ?>
                &middot; <code class="platform-mono"><?= htmlspecialchars($club->slug, ENT_QUOTES, 'UTF-8') ?></code>
            </p>
        </div>

        <div class="platform-page-header__actions">
            <button
                type="button"
                class="platform-btn <?= $club->isActive ? 'platform-btn--danger-outline' : 'platform-btn--success-outline' ?>"
                data-toggle-club
                data-club-id="<?= htmlspecialchars((string) $club->id, ENT_QUOTES, 'UTF-8') ?>"
                data-active="<?= $club->isActive ? '1' : '0' ?>"
                data-csrf-token="<?= htmlspecialchars($toggleCsrfToken, ENT_QUOTES, 'UTF-8') ?>"
            >
                <?= htmlspecialchars($tr($club->isActive ? 'platform.deactivate_club' : 'platform.activate_club'), ENT_QUOTES, 'UTF-8') ?>
            </button>
            <a class="platform-btn platform-btn--ghost" href="/platform/clubs">&larr; <?= htmlspecialchars($tr('platform.back_to_clubs'), ENT_QUOTES, 'UTF-8') ?></a>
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

    <section class="platform-kpi-grid platform-kpi-grid--compact" aria-label="<?= htmlspecialchars($tr('platform.club_details_title'), ENT_QUOTES, 'UTF-8') ?>">
        <article class="platform-kpi-card">
            <span class="platform-kpi-card__label"><?= htmlspecialchars($tr('platform.kpi.platform_users'), ENT_QUOTES, 'UTF-8') ?></span>
            <strong class="platform-kpi-card__value"><?= htmlspecialchars((string) $clubOverview->usersTotal, ENT_QUOTES, 'UTF-8') ?></strong>
            <div class="platform-role-pills">
                <span class="platform-pill">ADM <?= htmlspecialchars((string) $clubOverview->adminsCount, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="platform-pill">COA <?= htmlspecialchars((string) $clubOverview->coachesCount, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="platform-pill">ANA <?= htmlspecialchars((string) $clubOverview->analystsCount, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="platform-pill">PLA <?= htmlspecialchars((string) $clubOverview->playersCount, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </article>
        <article class="platform-kpi-card">
            <span class="platform-kpi-card__label"><?= htmlspecialchars($tr('platform.col.matches'), ENT_QUOTES, 'UTF-8') ?></span>
            <strong class="platform-kpi-card__value"><?= htmlspecialchars((string) $clubOverview->matchesCount, ENT_QUOTES, 'UTF-8') ?></strong>
        </article>
        <article class="platform-kpi-card">
            <span class="platform-kpi-card__label"><?= htmlspecialchars($tr('platform.col.videos'), ENT_QUOTES, 'UTF-8') ?></span>
            <strong class="platform-kpi-card__value"><?= htmlspecialchars((string) $clubOverview->videosCount, ENT_QUOTES, 'UTF-8') ?></strong>
        </article>
        <article class="platform-kpi-card">
            <span class="platform-kpi-card__label"><?= htmlspecialchars($tr('platform.col.last_activity'), ENT_QUOTES, 'UTF-8') ?></span>
            <strong class="platform-kpi-card__value platform-kpi-card__value--sm platform-mono">
                <?= $clubOverview->lastActivityAt !== null ? htmlspecialchars($clubOverview->lastActivityAt->format('Y-m-d H:i'), ENT_QUOTES, 'UTF-8') : '—' ?>
            </strong>
        </article>
    </section>

    <div class="platform-grid-2">
        <section class="platform-card" aria-labelledby="edit-club-heading">
            <header class="platform-card__header">
                <div>
                    <h2 id="edit-club-heading" class="platform-card__title"><?= htmlspecialchars($tr('platform.club_metadata_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <p class="platform-card__subtitle"><?= htmlspecialchars($tr('club.section_desc'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </header>

            <form class="platform-form" method="POST" action="/platform/clubs/<?= htmlspecialchars((string) $club->id, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($updateClubCsrfToken, ENT_QUOTES, 'UTF-8') ?>">

                <div class="platform-form__grid">
                    <div class="platform-field">
                        <label for="edit-club-name"><?= htmlspecialchars($tr('club.name'), ENT_QUOTES, 'UTF-8') ?> *</label>
                        <input
                            id="edit-club-name"
                            type="text"
                            name="name"
                            required
                            maxlength="150"
                            value="<?= htmlspecialchars((string) ($clubFormValues['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <?php if (!empty($clubFormErrors['name'])): ?>
                            <span class="platform-field__error"><?= htmlspecialchars($clubFormErrors['name'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="platform-field">
                        <label for="edit-club-short"><?= htmlspecialchars($tr('club.short_name'), ENT_QUOTES, 'UTF-8') ?> *</label>
                        <input
                            id="edit-club-short"
                            type="text"
                            name="short_name"
                            required
                            maxlength="32"
                            value="<?= htmlspecialchars((string) ($clubFormValues['short_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <?php if (!empty($clubFormErrors['short_name'])): ?>
                            <span class="platform-field__error"><?= htmlspecialchars($clubFormErrors['short_name'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="platform-field">
                        <label for="edit-club-slug"><?= htmlspecialchars($tr('platform.slug'), ENT_QUOTES, 'UTF-8') ?> *</label>
                        <input
                            id="edit-club-slug"
                            type="text"
                            name="slug"
                            required
                            maxlength="100"
                            value="<?= htmlspecialchars((string) ($clubFormValues['slug'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <?php if (!empty($clubFormErrors['slug'])): ?>
                            <span class="platform-field__error"><?= htmlspecialchars($clubFormErrors['slug'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="platform-field">
                        <label for="edit-club-city"><?= htmlspecialchars($tr('club.city'), ENT_QUOTES, 'UTF-8') ?> *</label>
                        <input
                            id="edit-club-city"
                            type="text"
                            name="city"
                            required
                            maxlength="100"
                            value="<?= htmlspecialchars((string) ($clubFormValues['city'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <?php if (!empty($clubFormErrors['city'])): ?>
                            <span class="platform-field__error"><?= htmlspecialchars($clubFormErrors['city'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="platform-field">
                        <label for="edit-club-league"><?= htmlspecialchars($tr('club.league'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input
                            id="edit-club-league"
                            type="text"
                            name="league"
                            maxlength="100"
                            value="<?= htmlspecialchars((string) ($clubFormValues['league'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <?php if (!empty($clubFormErrors['league'])): ?>
                            <span class="platform-field__error"><?= htmlspecialchars($clubFormErrors['league'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="platform-form__footer">
                    <button type="submit" class="platform-btn platform-btn--primary"><?= htmlspecialchars($tr('common.save_changes'), ENT_QUOTES, 'UTF-8') ?></button>
                </div>
            </form>
        </section>

        <section class="platform-card" aria-labelledby="add-club-admin-heading">
            <header class="platform-card__header">
                <div>
                    <h2 id="add-club-admin-heading" class="platform-card__title"><?= htmlspecialchars($tr('platform.add_club_admin'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <p class="platform-card__subtitle"><?= htmlspecialchars($tr('platform.provision_admin_sub'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </header>

            <form class="platform-form" method="POST" action="/platform/admins">
                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($createAdminCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="club_id" value="<?= htmlspecialchars((string) $club->id, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="redirect_to" value="/platform/clubs/<?= htmlspecialchars((string) $club->id, ENT_QUOTES, 'UTF-8') ?>">

                <div class="platform-form__grid">
                    <div class="platform-field">
                        <label for="detail-admin-first"><?= htmlspecialchars($tr('profile.first_name'), ENT_QUOTES, 'UTF-8') ?> *</label>
                        <input
                            id="detail-admin-first"
                            type="text"
                            name="first_name"
                            required
                            maxlength="80"
                            value="<?= htmlspecialchars((string) ($adminFormValues['first_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <?php if (!empty($adminFormErrors['first_name'])): ?>
                            <span class="platform-field__error"><?= htmlspecialchars($adminFormErrors['first_name'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="platform-field">
                        <label for="detail-admin-last"><?= htmlspecialchars($tr('profile.last_name'), ENT_QUOTES, 'UTF-8') ?> *</label>
                        <input
                            id="detail-admin-last"
                            type="text"
                            name="last_name"
                            required
                            maxlength="80"
                            value="<?= htmlspecialchars((string) ($adminFormValues['last_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <?php if (!empty($adminFormErrors['last_name'])): ?>
                            <span class="platform-field__error"><?= htmlspecialchars($adminFormErrors['last_name'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="platform-field">
                        <label for="detail-admin-email"><?= htmlspecialchars($tr('profile.work_email'), ENT_QUOTES, 'UTF-8') ?> *</label>
                        <input
                            id="detail-admin-email"
                            type="email"
                            name="email"
                            required
                            maxlength="255"
                            value="<?= htmlspecialchars((string) ($adminFormValues['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <?php if (!empty($adminFormErrors['email'])): ?>
                            <span class="platform-field__error"><?= htmlspecialchars($adminFormErrors['email'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="platform-field">
                        <label for="detail-admin-locale"><?= htmlspecialchars($tr('accounts.preferred_locale'), ENT_QUOTES, 'UTF-8') ?></label>
                        <?php $selectedAdminLocale = (string) ($adminFormValues['preferred_locale'] ?? 'pl'); ?>
                        <select id="detail-admin-locale" name="preferred_locale">
                            <option value="pl" <?= $selectedAdminLocale === 'pl' ? 'selected' : '' ?>><?= htmlspecialchars($tr('common.locale_pl'), ENT_QUOTES, 'UTF-8') ?></option>
                            <option value="en" <?= $selectedAdminLocale === 'en' ? 'selected' : '' ?>><?= htmlspecialchars($tr('common.locale_en'), ENT_QUOTES, 'UTF-8') ?></option>
                        </select>
                        <?php if (!empty($adminFormErrors['preferred_locale'])): ?>
                            <span class="platform-field__error"><?= htmlspecialchars($adminFormErrors['preferred_locale'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="platform-form__footer">
                    <button type="submit" class="platform-btn platform-btn--secondary"><?= htmlspecialchars($tr('platform.provision_admin_title'), ENT_QUOTES, 'UTF-8') ?></button>
                </div>
            </form>
        </section>
    </div>

    <section class="platform-card" aria-labelledby="club-users-heading">
        <header class="platform-card__header">
            <div>
                <h2 id="club-users-heading" class="platform-card__title"><?= htmlspecialchars($tr('platform.club_users_title'), ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars((string) count($clubUsers), ENT_QUOTES, 'UTF-8') ?>)</h2>
                <p class="platform-card__subtitle"><?= htmlspecialchars($tr('platform.club_users_sub'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </header>

        <?php if ($clubUsers === []): ?>
            <p class="platform-empty"><?= htmlspecialchars($tr('platform.no_users'), ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
            <div class="platform-table-wrap">
                <table class="platform-table">
                    <thead>
                        <tr>
                            <th><?= htmlspecialchars($tr('platform.col.user'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('platform.col.role'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('platform.col.last_login'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('common.status'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('common.actions'), ENT_QUOTES, 'UTF-8') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($clubUsers as $account): ?>
                            <tr data-user-row="<?= htmlspecialchars((string) $account->id, ENT_QUOTES, 'UTF-8') ?>">
                                <td>
                                    <strong><?= htmlspecialchars($account->fullName(), ENT_QUOTES, 'UTF-8') ?></strong>
                                    <div class="platform-table__sub platform-mono"><?= htmlspecialchars($account->email, ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td>
                                    <span class="platform-pill"><?= htmlspecialchars($tr('role.' . $account->role->value), ENT_QUOTES, 'UTF-8') ?></span>
                                </td>
                                <td class="platform-mono">
                                    <?= $account->lastLoginAt !== null ? htmlspecialchars($account->lastLoginAt->format('Y-m-d H:i'), ENT_QUOTES, 'UTF-8') : htmlspecialchars($tr('platform.never'), ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td>
                                    <span
                                        class="platform-badge <?= $account->isActive ? 'platform-badge--success' : 'platform-badge--muted' ?>"
                                        data-user-status-badge="<?= htmlspecialchars((string) $account->id, ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                        <?= htmlspecialchars($tr($account->isActive ? 'common.active' : 'common.inactive'), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($account->id === $currentUserId): ?>
                                        <span class="platform-pill"><?= htmlspecialchars($tr('platform.self_label'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php else: ?>
                                        <button
                                            type="button"
                                            class="platform-btn platform-btn--sm <?= $account->isActive ? 'platform-btn--danger-outline' : 'platform-btn--success-outline' ?>"
                                            data-toggle-user
                                            data-user-id="<?= htmlspecialchars((string) $account->id, ENT_QUOTES, 'UTF-8') ?>"
                                            data-active="<?= $account->isActive ? '1' : '0' ?>"
                                            data-csrf-token="<?= htmlspecialchars($toggleCsrfToken, ENT_QUOTES, 'UTF-8') ?>"
                                        >
                                            <?= htmlspecialchars($tr($account->isActive ? 'common.deactivate' : 'common.activate'), ENT_QUOTES, 'UTF-8') ?>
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

    <section class="platform-card" aria-labelledby="club-audit-heading">
        <header class="platform-card__header">
            <div>
                <h2 id="club-audit-heading" class="platform-card__title"><?= htmlspecialchars($tr('platform.club_audit_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="platform-card__subtitle"><?= htmlspecialchars($tr('platform.club_audit_sub'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <a class="platform-link" href="/platform/audit?club_id=<?= htmlspecialchars((string) $club->id, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($tr('platform.view_all_events'), ENT_QUOTES, 'UTF-8') ?> &rarr;</a>
        </header>

        <?php if ($clubAuditLogs === []): ?>
            <p class="platform-empty"><?= htmlspecialchars($tr('platform.no_audit'), ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
            <div class="platform-table-wrap">
                <table class="platform-table">
                    <thead>
                        <tr>
                            <th><?= htmlspecialchars($tr('platform.col.time'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('platform.col.action'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('platform.col.actor'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('platform.col.entity'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('platform.col.ip'), ENT_QUOTES, 'UTF-8') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($clubAuditLogs as $entry): ?>
                            <tr>
                                <td class="platform-mono"><?= htmlspecialchars($entry->createdAt->format('Y-m-d H:i:s'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><span class="platform-badge platform-badge--action"><?= htmlspecialchars($entry->action, ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td><?= htmlspecialchars($entry->actorEmail ?? $tr('platform.system'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="platform-mono">
                                    <?= htmlspecialchars($entry->entityType, ENT_QUOTES, 'UTF-8') ?><?= $entry->entityId !== null ? '#' . htmlspecialchars((string) $entry->entityId, ENT_QUOTES, 'UTF-8') : '' ?>
                                </td>
                                <td class="platform-mono"><?= htmlspecialchars($entry->ipAddress ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>
