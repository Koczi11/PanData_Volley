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
?>

<main class="app-shell platform-page" id="main-content" aria-label="Global users directory">
    <section class="platform-page-header">
        <div>
            <span class="workspace-banner__badge">GLOBAL DIRECTORY</span>
            <h1 class="platform-page-header__title">Platform Users</h1>
            <p class="platform-page-header__desc">
                Cross-tenant directory of all accounts across the platform with role filtering and instant status management.
            </p>
            <div class="platform-role-pills platform-role-pills--spaced">
                <?php foreach (UserRole::cases() as $roleCase): ?>
                    <span class="platform-pill">
                        <?= htmlspecialchars($roleCase->label(), ENT_QUOTES, 'UTF-8') ?>:
                        <?= htmlspecialchars((string) ($roleCounts[$roleCase->value] ?? 0), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="platform-page-header__actions">
            <a class="platform-btn platform-btn--primary" href="/platform/admins">
                <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                <span>Add Club Admin</span>
            </a>
        </div>
    </section>

    <section class="platform-card" aria-labelledby="users-directory-heading">
        <header class="platform-card__header">
            <div>
                <h2 id="users-directory-heading" class="platform-card__title">All Accounts</h2>
                <p class="platform-card__subtitle">Showing <?= htmlspecialchars((string) count($usersList), ENT_QUOTES, 'UTF-8') ?> user(s)</p>
            </div>
        </header>

        <form class="platform-filter-bar" method="GET" action="/platform/users">
            <div class="platform-field platform-field--grow">
                <label for="users-filter-q">Search</label>
                <input
                    id="users-filter-q"
                    type="search"
                    name="q"
                    placeholder="Name, email, or club..."
                    value="<?= htmlspecialchars($filterQuery, ENT_QUOTES, 'UTF-8') ?>"
                >
            </div>

            <div class="platform-field">
                <label for="users-filter-role">Role</label>
                <select id="users-filter-role" name="role">
                    <option value="all" <?= $filterRole === 'all' ? 'selected' : '' ?>>All roles</option>
                    <?php foreach (UserRole::cases() as $roleCase): ?>
                        <option value="<?= htmlspecialchars($roleCase->value, ENT_QUOTES, 'UTF-8') ?>" <?= $filterRole === $roleCase->value ? 'selected' : '' ?>>
                            <?= htmlspecialchars($roleCase->label(), ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="platform-field">
                <label for="users-filter-club">Club Scope</label>
                <select id="users-filter-club" name="club_id">
                    <option value="all" <?= $filterClubId === 'all' ? 'selected' : '' ?>>All scopes</option>
                    <option value="global" <?= $filterClubId === 'global' ? 'selected' : '' ?>>Global (Super Admins)</option>
                    <?php foreach ($allClubs as $clubOption): ?>
                        <option value="<?= htmlspecialchars((string) $clubOption->id, ENT_QUOTES, 'UTF-8') ?>" <?= $filterClubId === (string) $clubOption->id ? 'selected' : '' ?>>
                            <?= htmlspecialchars($clubOption->name, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="platform-field">
                <label for="users-filter-status">Status</label>
                <select id="users-filter-status" name="status">
                    <option value="all" <?= $filterStatus === 'all' ? 'selected' : '' ?>>All statuses</option>
                    <option value="active" <?= $filterStatus === 'active' ? 'selected' : '' ?>>Active only</option>
                    <option value="inactive" <?= $filterStatus === 'inactive' ? 'selected' : '' ?>>Inactive only</option>
                </select>
            </div>

            <div class="platform-filter-bar__actions">
                <button type="submit" class="platform-btn platform-btn--secondary">Filter</button>
                <?php if ($filterQuery !== '' || $filterRole !== 'all' || $filterClubId !== 'all' || $filterStatus !== 'all'): ?>
                    <a href="/platform/users" class="platform-btn platform-btn--ghost">Reset</a>
                <?php endif; ?>
            </div>
        </form>

        <?php if ($usersList === []): ?>
            <p class="platform-empty">No user accounts matched the selected filters.</p>
        <?php else: ?>
            <div class="platform-table-wrap">
                <table class="platform-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Role</th>
                            <th>Club Scope</th>
                            <th>Locale</th>
                            <th>Last Login</th>
                            <th>Status</th>
                            <th>Action</th>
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
                                    <span class="platform-pill"><?= htmlspecialchars($account->role->label(), ENT_QUOTES, 'UTF-8') ?></span>
                                </td>
                                <td>
                                    <?php if ($account->clubId !== null): ?>
                                        <a class="platform-table__primary-link" href="/platform/clubs/<?= htmlspecialchars((string) $account->clubId, ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($account->clubName ?? ('Club #' . $account->clubId), ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="platform-mono">Global Platform</span>
                                    <?php endif; ?>
                                </td>
                                <td class="platform-mono"><?= htmlspecialchars($account->preferredLocale, ENT_QUOTES, 'UTF-8') ?></td>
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
</main>
