<?php
use App\Model\AuditLogEntry;
use App\Model\Club;

/** @var list<AuditLogEntry> $auditEntries */
/** @var list<string> $distinctActions */
/** @var list<Club> $allClubs */
/** @var string $filterAction */
/** @var string $filterClubId */
/** @var string $filterQuery */
/** @var int $filterLimit */
$tr = isset($t) && is_callable($t) ? $t : static fn (string $k, array $p = []): string => $k;
?>

<main class="app-shell platform-page" id="main-content" aria-label="<?= htmlspecialchars($tr('platform.audit_title'), ENT_QUOTES, 'UTF-8') ?>">
    <section class="platform-page-header">
        <div>
            <span class="workspace-banner__badge"><?= htmlspecialchars($tr('platform.badge.security_audit'), ENT_QUOTES, 'UTF-8') ?></span>
            <h1 class="platform-page-header__title"><?= htmlspecialchars($tr('platform.audit_title'), ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="platform-page-header__desc">
                <?= htmlspecialchars($tr('platform.section_desc.audit'), ENT_QUOTES, 'UTF-8') ?>
            </p>
        </div>
        <div class="platform-page-header__stats">
            <div class="platform-mini-stat">
                <span class="platform-mini-stat__label"><?= htmlspecialchars($tr('platform.displayed'), ENT_QUOTES, 'UTF-8') ?></span>
                <strong class="platform-mini-stat__value"><?= htmlspecialchars((string) count($auditEntries), ENT_QUOTES, 'UTF-8') ?></strong>
            </div>
        </div>
    </section>

    <section class="platform-card" aria-labelledby="audit-logs-heading">
        <header class="platform-card__header">
            <div>
                <h2 id="audit-logs-heading" class="platform-card__title"><?= htmlspecialchars($tr('platform.audit_trail'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="platform-card__subtitle"><?= htmlspecialchars($tr('platform.audit_trail_sub'), ENT_QUOTES, 'UTF-8') ?> <code>audit_logs</code></p>
            </div>
        </header>

        <form class="platform-filter-bar" method="GET" action="/platform/audit">
            <div class="platform-field">
                <label for="audit-filter-action"><?= htmlspecialchars($tr('platform.filter.action'), ENT_QUOTES, 'UTF-8') ?></label>
                <select id="audit-filter-action" name="action">
                    <option value=""><?= htmlspecialchars($tr('platform.filter.all_actions'), ENT_QUOTES, 'UTF-8') ?></option>
                    <?php foreach ($distinctActions as $actionOption): ?>
                        <option value="<?= htmlspecialchars($actionOption, ENT_QUOTES, 'UTF-8') ?>" <?= $filterAction === $actionOption ? 'selected' : '' ?>>
                            <?= htmlspecialchars($actionOption, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="platform-field">
                <label for="audit-filter-club"><?= htmlspecialchars($tr('platform.col.scope'), ENT_QUOTES, 'UTF-8') ?></label>
                <select id="audit-filter-club" name="club_id">
                    <option value="all" <?= $filterClubId === 'all' ? 'selected' : '' ?>><?= htmlspecialchars($tr('platform.filter.all_scopes'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="global" <?= $filterClubId === 'global' ? 'selected' : '' ?>><?= htmlspecialchars($tr('platform.global'), ENT_QUOTES, 'UTF-8') ?></option>
                    <?php foreach ($allClubs as $clubOption): ?>
                        <option value="<?= htmlspecialchars((string) $clubOption->id, ENT_QUOTES, 'UTF-8') ?>" <?= $filterClubId === (string) $clubOption->id ? 'selected' : '' ?>>
                            <?= htmlspecialchars($clubOption->name, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="platform-field platform-field--grow">
                <label for="audit-filter-q"><?= htmlspecialchars($tr('platform.filter.search'), ENT_QUOTES, 'UTF-8') ?></label>
                <input
                    id="audit-filter-q"
                    type="search"
                    name="q"
                    placeholder="<?= htmlspecialchars($tr('platform.filter.search_audit_ph'), ENT_QUOTES, 'UTF-8') ?>"
                    value="<?= htmlspecialchars($filterQuery, ENT_QUOTES, 'UTF-8') ?>"
                >
            </div>

            <div class="platform-field">
                <label for="audit-filter-limit"><?= htmlspecialchars($tr('platform.filter.limit'), ENT_QUOTES, 'UTF-8') ?></label>
                <select id="audit-filter-limit" name="limit">
                    <?php foreach ([25, 50, 100, 200] as $limitOption): ?>
                        <option value="<?= htmlspecialchars((string) $limitOption, ENT_QUOTES, 'UTF-8') ?>" <?= $filterLimit === $limitOption ? 'selected' : '' ?>>
                            <?= htmlspecialchars($tr('platform.filter.rows_count', ['count' => (string) $limitOption]), ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="platform-filter-bar__actions">
                <button type="submit" class="platform-btn platform-btn--secondary"><?= htmlspecialchars($tr('common.filter'), ENT_QUOTES, 'UTF-8') ?></button>
                <?php if ($filterAction !== '' || $filterClubId !== 'all' || $filterQuery !== '' || $filterLimit !== 50): ?>
                    <a href="/platform/audit" class="platform-btn platform-btn--ghost"><?= htmlspecialchars($tr('common.reset'), ENT_QUOTES, 'UTF-8') ?></a>
                <?php endif; ?>
            </div>
        </form>

        <?php if ($auditEntries === []): ?>
            <p class="platform-empty"><?= htmlspecialchars($tr('platform.no_audit'), ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
            <div class="platform-table-wrap">
                <table class="platform-table">
                    <thead>
                        <tr>
                            <th><?= htmlspecialchars($tr('platform.col.time'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('platform.col.action'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('platform.col.actor'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('platform.col.scope'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('platform.col.entity'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('platform.col.ip'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('platform.col.details'), ENT_QUOTES, 'UTF-8') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($auditEntries as $entry): ?>
                            <?php
                            $isDangerAction = str_contains($entry->action, 'failed')
                                || str_contains($entry->action, 'deactivated')
                                || str_contains($entry->action, 'mismatch')
                                || str_contains($entry->action, 'inactive');
                            $isSuccessAction = str_contains($entry->action, 'created')
                                || str_contains($entry->action, 'activated')
                                || str_contains($entry->action, 'success');
                            $badgeClass = $isDangerAction
                                ? 'platform-badge--danger'
                                : ($isSuccessAction ? 'platform-badge--success' : 'platform-badge--action');
                            ?>
                            <tr>
                                <td class="platform-mono">
                                    <?= htmlspecialchars($entry->createdAt->format('Y-m-d H:i:s'), ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td>
                                    <span class="platform-badge <?= $badgeClass ?>">
                                        <?= htmlspecialchars($entry->action, ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($entry->actorEmail !== null): ?>
                                        <div><?= htmlspecialchars($entry->actorName ?? $entry->actorEmail, ENT_QUOTES, 'UTF-8') ?></div>
                                        <div class="platform-table__sub platform-mono"><?= htmlspecialchars($entry->actorEmail, ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php else: ?>
                                        <span class="platform-mono"><?= htmlspecialchars($tr('platform.system'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($entry->clubId !== null): ?>
                                        <a class="platform-table__primary-link" href="/platform/clubs/<?= htmlspecialchars((string) $entry->clubId, ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($entry->clubName ?? ($tr('platform.col.club') . ' #' . $entry->clubId), ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="platform-mono"><?= htmlspecialchars($tr('platform.global'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="platform-mono">
                                    <?= htmlspecialchars($entry->entityType, ENT_QUOTES, 'UTF-8') ?><?= $entry->entityId !== null ? '#' . htmlspecialchars((string) $entry->entityId, ENT_QUOTES, 'UTF-8') : '' ?>
                                </td>
                                <td class="platform-mono"><?= htmlspecialchars($entry->ipAddress ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <?php if ($entry->metadata === []): ?>
                                        <span class="platform-table__sub">—</span>
                                    <?php else: ?>
                                        <div class="platform-metadata-list">
                                            <?php foreach ($entry->metadata as $metaKey => $metaVal): ?>
                                                <?php
                                                $formattedVal = is_bool($metaVal)
                                                    ? ($metaVal ? 'true' : 'false')
                                                    : (is_scalar($metaVal) ? (string) $metaVal : (json_encode($metaVal, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: ''));
                                                ?>
                                                <span class="platform-pill platform-mono">
                                                    <?= htmlspecialchars((string) $metaKey, ENT_QUOTES, 'UTF-8') ?>=<?= htmlspecialchars($formattedVal, ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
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
