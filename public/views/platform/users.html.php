<?php
use App\Enum\UserRole;
use App\Model\Club;
use App\Model\User;

/** @var list<User> $usersList */
/** @var list<Club> $allClubs */
/** @var array<string, int> $roleCounts */
/** @var int $currentUserId */
/** @var string $filterQuery */
/** @var string $filterRole */
/** @var string $filterClubId */
/** @var string $filterStatus */
/** @var string $toggleCsrfToken */
$tr = isset($t) && is_callable($t) ? $t : static fn (string $k, array $p = []): string => $k;
?>

<main class="app-shell platform-page" id="main-content" aria-label="<?= htmlspecialchars($tr('platform.users_title'), ENT_QUOTES, 'UTF-8') ?>">
    <section class="platform-page-header">
        <div>
            <span class="workspace-banner__badge"><?= htmlspecialchars($tr('platform.badge.global_dir'), ENT_QUOTES, 'UTF-8') ?></span>
            <h1 class="platform-page-header__title"><?= htmlspecialchars($tr('platform.users_title'), ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="platform-page-header__desc">
                <?= htmlspecialchars($tr('platform.section_desc.users'), ENT_QUOTES, 'UTF-8') ?>
            </p>
            <div class="platform-role-pills platform-role-pills--spaced">
                <?php foreach (UserRole::cases() as $roleCase): ?>
                    <span class="platform-pill">
                        <?= htmlspecialchars($tr('role.' . $roleCase->value), ENT_QUOTES, 'UTF-8') ?>:
                        <?= htmlspecialchars((string) ($roleCounts[$roleCase->value] ?? 0), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="platform-page-header__actions">
            <a class="platform-btn platform-btn--primary" href="/platform/admins">
                <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                <span><?= htmlspecialchars($tr('platform.add_club_admin'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </div>
    </section>

    <section class="platform-card" aria-labelledby="users-directory-heading">
        <header class="platform-card__header">
            <div>
                <h2 id="users-directory-heading" class="platform-card__title"><?= htmlspecialchars($tr('platform.users_list'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="platform-card__subtitle"><?= htmlspecialchars($tr('platform.showing_users', ['count' => (string) count($usersList)]), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </header>

        <form class="platform-filter-bar" method="GET" action="/platform/users">
            <div class="platform-field platform-field--grow">
                <label for="users-filter-q"><?= htmlspecialchars($tr('platform.filter.search'), ENT_QUOTES, 'UTF-8') ?></label>
                <input
                    id="users-filter-q"
                    type="search"
                    name="q"
                    placeholder="<?= htmlspecialchars($tr('platform.filter.search_users_ph'), ENT_QUOTES, 'UTF-8') ?>"
                    value="<?= htmlspecialchars($filterQuery, ENT_QUOTES, 'UTF-8') ?>"
                >
            </div>

            <div class="platform-field">
                <label for="users-filter-role"><?= htmlspecialchars($tr('platform.filter.role'), ENT_QUOTES, 'UTF-8') ?></label>
                <select id="users-filter-role" name="role">
                    <option value="all" <?= $filterRole === 'all' ? 'selected' : '' ?>><?= htmlspecialchars($tr('platform.filter.all_roles'), ENT_QUOTES, 'UTF-8') ?></option>
                    <?php foreach (UserRole::cases() as $roleCase): ?>
                        <option value="<?= htmlspecialchars($roleCase->value, ENT_QUOTES, 'UTF-8') ?>" <?= $filterRole === $roleCase->value ? 'selected' : '' ?>>
                            <?= htmlspecialchars($tr('role.' . $roleCase->value), ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="platform-field">
                <label for="users-filter-club"><?= htmlspecialchars($tr('platform.col.scope'), ENT_QUOTES, 'UTF-8') ?></label>
                <select id="users-filter-club" name="club_id">
                    <option value="all" <?= $filterClubId === 'all' ? 'selected' : '' ?>><?= htmlspecialchars($tr('platform.filter.all_scopes'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="global" <?= $filterClubId === 'global' ? 'selected' : '' ?>><?= htmlspecialchars($tr('platform.global'), ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($tr('role.super_admin'), ENT_QUOTES, 'UTF-8') ?>)</option>
                    <?php foreach ($allClubs as $clubOption): ?>
                        <option value="<?= htmlspecialchars((string) $clubOption->id, ENT_QUOTES, 'UTF-8') ?>" <?= $filterClubId === (string) $clubOption->id ? 'selected' : '' ?>>
                            <?= htmlspecialchars($clubOption->name, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="platform-field">
                <label for="users-filter-status"><?= htmlspecialchars($tr('platform.filter.status'), ENT_QUOTES, 'UTF-8') ?></label>
                <select id="users-filter-status" name="status">
                    <option value="all" <?= $filterStatus === 'all' ? 'selected' : '' ?>><?= htmlspecialchars($tr('matches.all_statuses'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="active" <?= $filterStatus === 'active' ? 'selected' : '' ?>><?= htmlspecialchars($tr('platform.filter.active_only'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="inactive" <?= $filterStatus === 'inactive' ? 'selected' : '' ?>><?= htmlspecialchars($tr('platform.filter.inactive_only'), ENT_QUOTES, 'UTF-8') ?></option>
                </select>
            </div>

            <div class="platform-filter-bar__actions">
                <button type="submit" class="platform-btn platform-btn--secondary"><?= htmlspecialchars($tr('common.filter'), ENT_QUOTES, 'UTF-8') ?></button>
                <?php if ($filterQuery !== '' || $filterRole !== 'all' || $filterClubId !== 'all' || $filterStatus !== 'all'): ?>
                    <a href="/platform/users" class="platform-btn platform-btn--ghost"><?= htmlspecialchars($tr('common.reset'), ENT_QUOTES, 'UTF-8') ?></a>
                <?php endif; ?>
            </div>
        </form>

        <?php if ($usersList === []): ?>
            <p class="platform-empty"><?= htmlspecialchars($tr('platform.no_users'), ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
            <div class="platform-table-wrap">
                <table class="platform-table">
                    <thead>
                        <tr>
                            <th><?= htmlspecialchars($tr('platform.col.user'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('platform.col.role'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('platform.col.scope'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('accounts.language'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('platform.col.last_login'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('common.status'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('common.actions'), ENT_QUOTES, 'UTF-8') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usersList as $account): ?>
                            <tr data-user-row="<?= htmlspecialchars((string) $account->id, ENT_QUOTES, 'UTF-8') ?>">
                                <td>
                                    <strong><?= htmlspecialchars($account->fullName(), ENT_QUOTES, 'UTF-8') ?></strong>
                                    <div class="platform-table__sub platform-mono"><?= htmlspecialchars($account->email, ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td>
                                    <span class="platform-pill"><?= htmlspecialchars($tr('role.' . $account->role->value), ENT_QUOTES, 'UTF-8') ?></span>
                                </td>
                                <td>
                                    <?php if ($account->clubId !== null): ?>
                                        <a class="platform-table__primary-link" href="/platform/clubs/<?= htmlspecialchars((string) $account->clubId, ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($account->clubName ?? ($tr('platform.col.club') . ' #' . $account->clubId), ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="platform-mono"><?= htmlspecialchars($tr('profile.global_scope'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="platform-mono"><?= htmlspecialchars($account->preferredLocale, ENT_QUOTES, 'UTF-8') ?></td>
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
</main>
