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
?>

<main class="app-shell platform-page" id="main-content" aria-label="Club details">
    <nav class="platform-breadcrumb" aria-label="Breadcrumb">
        <a href="/platform">Platform</a>
        <span aria-hidden="true">/</span>
        <a href="/platform/clubs">Clubs</a>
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
                    <?= $club->isActive ? 'Active' : 'Inactive' ?>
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
                <?= $club->isActive ? 'Deactivate Club' : 'Activate Club' ?>
            </button>
            <a class="platform-btn platform-btn--ghost" href="/platform/clubs">&larr; Back to Clubs</a>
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

    <section class="platform-kpi-grid platform-kpi-grid--compact" aria-label="Club overview metrics">
        <article class="platform-kpi-card">
            <span class="platform-kpi-card__label">Total Users</span>
            <strong class="platform-kpi-card__value"><?= htmlspecialchars((string) $clubOverview->usersTotal, ENT_QUOTES, 'UTF-8') ?></strong>
            <div class="platform-role-pills">
                <span class="platform-pill">ADM <?= htmlspecialchars((string) $clubOverview->adminsCount, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="platform-pill">COA <?= htmlspecialchars((string) $clubOverview->coachesCount, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="platform-pill">ANA <?= htmlspecialchars((string) $clubOverview->analystsCount, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="platform-pill">PLA <?= htmlspecialchars((string) $clubOverview->playersCount, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </article>
        <article class="platform-kpi-card">
            <span class="platform-kpi-card__label">Matches</span>
            <strong class="platform-kpi-card__value"><?= htmlspecialchars((string) $clubOverview->matchesCount, ENT_QUOTES, 'UTF-8') ?></strong>
        </article>
        <article class="platform-kpi-card">
            <span class="platform-kpi-card__label">YouTube Videos</span>
            <strong class="platform-kpi-card__value"><?= htmlspecialchars((string) $clubOverview->videosCount, ENT_QUOTES, 'UTF-8') ?></strong>
        </article>
        <article class="platform-kpi-card">
            <span class="platform-kpi-card__label">Last Activity</span>
            <strong class="platform-kpi-card__value platform-kpi-card__value--sm platform-mono">
                <?= $clubOverview->lastActivityAt !== null ? htmlspecialchars($clubOverview->lastActivityAt->format('Y-m-d H:i'), ENT_QUOTES, 'UTF-8') : '—' ?>
            </strong>
        </article>
    </section>

    <div class="platform-grid-2">
        <section class="platform-card" aria-labelledby="edit-club-heading">
            <header class="platform-card__header">
                <div>
                    <h2 id="edit-club-heading" class="platform-card__title">Club Metadata</h2>
                    <p class="platform-card__subtitle">Update club identity, slug, and league details.</p>
                </div>
            </header>

            <form class="platform-form" method="POST" action="/platform/clubs/<?= htmlspecialchars((string) $club->id, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($updateClubCsrfToken, ENT_QUOTES, 'UTF-8') ?>">

                <div class="platform-form__grid">
                    <div class="platform-field">
                        <label for="edit-club-name">Club Name *</label>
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
                        <label for="edit-club-short">Short Code *</label>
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
                        <label for="edit-club-slug">Slug *</label>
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
                        <label for="edit-club-city">City *</label>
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
                        <label for="edit-club-league">League</label>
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
                    <button type="submit" class="platform-btn platform-btn--primary">Save Club Changes</button>
                </div>
            </form>
        </section>

        <section class="platform-card" aria-labelledby="add-club-admin-heading">
            <header class="platform-card__header">
                <div>
                    <h2 id="add-club-admin-heading" class="platform-card__title">Add Club Admin</h2>
                    <p class="platform-card__subtitle">Provision an additional <code>admin</code> account scoped to this club.</p>
                </div>
            </header>

            <form class="platform-form" method="POST" action="/platform/admins">
                <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($createAdminCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="club_id" value="<?= htmlspecialchars((string) $club->id, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="redirect_to" value="/platform/clubs/<?= htmlspecialchars((string) $club->id, ENT_QUOTES, 'UTF-8') ?>">

                <div class="platform-form__grid">
                    <div class="platform-field">
                        <label for="detail-admin-first">First Name *</label>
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
                        <label for="detail-admin-last">Last Name *</label>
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
                        <label for="detail-admin-email">Work Email *</label>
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
                        <label for="detail-admin-locale">Preferred Language</label>
                        <?php $selectedAdminLocale = (string) ($adminFormValues['preferred_locale'] ?? 'pl'); ?>
                        <select id="detail-admin-locale" name="preferred_locale">
                            <option value="pl" <?= $selectedAdminLocale === 'pl' ? 'selected' : '' ?>>Polish (pl)</option>
                            <option value="en" <?= $selectedAdminLocale === 'en' ? 'selected' : '' ?>>English (en)</option>
                        </select>
                        <?php if (!empty($adminFormErrors['preferred_locale'])): ?>
                            <span class="platform-field__error"><?= htmlspecialchars($adminFormErrors['preferred_locale'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="platform-form__footer">
                    <button type="submit" class="platform-btn platform-btn--secondary">Provision Club Admin</button>
                </div>
            </form>
        </section>
    </div>

    <section class="platform-card" aria-labelledby="club-users-heading">
        <header class="platform-card__header">
            <div>
                <h2 id="club-users-heading" class="platform-card__title">Club Accounts (<?= htmlspecialchars((string) count($clubUsers), ENT_QUOTES, 'UTF-8') ?>)</h2>
                <p class="platform-card__subtitle">All administrators, coaches, analysts, and players assigned to this club.</p>
            </div>
        </header>

        <?php if ($clubUsers === []): ?>
            <p class="platform-empty">No user accounts are assigned to this club.</p>
        <?php else: ?>
            <div class="platform-table-wrap">
                <table class="platform-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Role</th>
                            <th>Last Login</th>
                            <th>Status</th>
                            <th>Action</th>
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
                                    <span class="platform-pill"><?= htmlspecialchars($account->role->label(), ENT_QUOTES, 'UTF-8') ?></span>
                                </td>
                                <td class="platform-mono">
                                    <?= $account->lastLoginAt !== null ? htmlspecialchars($account->lastLoginAt->format('Y-m-d H:i'), ENT_QUOTES, 'UTF-8') : 'Never' ?>
                                </td>
                                <td>
                                    <span
                                        class="platform-badge <?= $account->isActive ? 'platform-badge--success' : 'platform-badge--muted' ?>"
                                        data-user-status-badge="<?= htmlspecialchars((string) $account->id, ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                        <?= $account->isActive ? 'Active' : 'Inactive' ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($account->id === $currentUserId): ?>
                                        <span class="platform-pill">Current session</span>
                                    <?php else: ?>
                                        <button
                                            type="button"
                                            class="platform-btn platform-btn--sm <?= $account->isActive ? 'platform-btn--danger-outline' : 'platform-btn--success-outline' ?>"
                                            data-toggle-user
                                            data-user-id="<?= htmlspecialchars((string) $account->id, ENT_QUOTES, 'UTF-8') ?>"
                                            data-active="<?= $account->isActive ? '1' : '0' ?>"
                                            data-csrf-token="<?= htmlspecialchars($toggleCsrfToken, ENT_QUOTES, 'UTF-8') ?>"
                                        >
                                            <?= $account->isActive ? 'Deactivate' : 'Activate' ?>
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
                <h2 id="club-audit-heading" class="platform-card__title">Club Audit Logs</h2>
                <p class="platform-card__subtitle">Recent security and administrative events for this club.</p>
            </div>
            <a class="platform-link" href="/platform/audit?club_id=<?= htmlspecialchars((string) $club->id, ENT_QUOTES, 'UTF-8') ?>">Filter in full audit log &rarr;</a>
        </header>

        <?php if ($clubAuditLogs === []): ?>
            <p class="platform-empty">No audit events recorded for this club.</p>
        <?php else: ?>
            <div class="platform-table-wrap">
                <table class="platform-table">
                    <thead>
                        <tr>
                            <th>Timestamp</th>
                            <th>Action</th>
                            <th>Actor</th>
                            <th>Entity</th>
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($clubAuditLogs as $entry): ?>
                            <tr>
                                <td class="platform-mono"><?= htmlspecialchars($entry->createdAt->format('Y-m-d H:i:s'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><span class="platform-badge platform-badge--action"><?= htmlspecialchars($entry->action, ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td><?= htmlspecialchars($entry->actorEmail ?? 'System', ENT_QUOTES, 'UTF-8') ?></td>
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
