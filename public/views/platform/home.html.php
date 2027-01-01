<?php
use App\Model\AuditLogEntry;
use App\Model\ClubOverview;
use App\Model\PlatformSummary;

/** @var PlatformSummary $summary */
/** @var list<ClubOverview> $clubOverviews */
/** @var list<AuditLogEntry> $recentAuditLogs */
$tr = isset($t) && is_callable($t) ? $t : static fn (string $k, array $p = []): string => $k;
?>

<main class="app-shell platform-page" id="main-content" aria-label="<?= htmlspecialchars($tr('platform.overview_title'), ENT_QUOTES, 'UTF-8') ?>">
    <?php require dirname(__DIR__) . '/partials/workspace-banner.html.php'; ?>

    <div class="platform-quick-bar">
        <div class="platform-quick-bar__meta">
            <span class="platform-mono-tag">SQL VIEW: v_club_overview</span>
            <span class="platform-mono-tag">AUDIT TRAIL: audit_logs</span>
        </div>
        <div class="platform-quick-bar__actions">
            <a class="platform-btn platform-btn--primary" href="/platform/clubs#create-club">
                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                <span>New Club + Admin</span>
            </a>
            <a class="platform-btn platform-btn--secondary" href="/platform/admins">
                <i class="fa-solid fa-user-shield" aria-hidden="true"></i>
                <span><?= htmlspecialchars($tr('nav.admins'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
            <a class="platform-btn platform-btn--ghost" href="/platform/audit">
                <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>
                <span><?= htmlspecialchars($tr('nav.audit'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </div>
    </div>

    <section class="platform-kpi-grid" aria-label="Platform statistics">
        <article class="platform-kpi-card">
            <span class="platform-kpi-card__label">Active Clubs</span>
            <strong class="platform-kpi-card__value"><?= htmlspecialchars((string) $summary->activeClubsCount, ENT_QUOTES, 'UTF-8') ?></strong>
            <span class="platform-kpi-card__sub">
                <?= htmlspecialchars((string) $summary->clubsTotal, ENT_QUOTES, 'UTF-8') ?> total &middot;
                <?= htmlspecialchars((string) $summary->inactiveClubsCount, ENT_QUOTES, 'UTF-8') ?> inactive
            </span>
        </article>

        <article class="platform-kpi-card">
            <span class="platform-kpi-card__label">Platform Users</span>
            <strong class="platform-kpi-card__value"><?= htmlspecialchars((string) $summary->usersTotal, ENT_QUOTES, 'UTF-8') ?></strong>
            <div class="platform-role-pills">
                <span class="platform-pill">SA <?= htmlspecialchars((string) $summary->superAdminsCount, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="platform-pill">ADM <?= htmlspecialchars((string) $summary->adminsCount, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="platform-pill">COA <?= htmlspecialchars((string) $summary->coachesCount, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="platform-pill">ANA <?= htmlspecialchars((string) $summary->analystsCount, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="platform-pill">PLA <?= htmlspecialchars((string) $summary->playersCount, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </article>

        <article class="platform-kpi-card">
            <span class="platform-kpi-card__label">Recorded Matches</span>
            <strong class="platform-kpi-card__value"><?= htmlspecialchars((string) $summary->matchesCount, ENT_QUOTES, 'UTF-8') ?></strong>
            <span class="platform-kpi-card__sub">Across all registered tenant clubs</span>
        </article>

        <article class="platform-kpi-card">
            <span class="platform-kpi-card__label">YouTube Recordings</span>
            <strong class="platform-kpi-card__value"><?= htmlspecialchars((string) $summary->videosCount, ENT_QUOTES, 'UTF-8') ?></strong>
            <span class="platform-kpi-card__sub">Linked match camera feeds</span>
        </article>
    </section>

    <div class="platform-grid-2">
        <section class="platform-card" aria-labelledby="overview-clubs-heading">
            <header class="platform-card__header">
                <div>
                    <h2 id="overview-clubs-heading" class="platform-card__title">Clubs Overview</h2>
                    <p class="platform-card__subtitle">Tenant breakdown from <code>v_club_overview</code></p>
                </div>
                <a class="platform-link" href="/platform/clubs">Manage all clubs &rarr;</a>
            </header>

            <?php if ($clubOverviews === []): ?>
                <p class="platform-empty">No clubs registered yet.</p>
            <?php else: ?>
                <div class="platform-table-wrap">
                    <table class="platform-table">
                        <thead>
                            <tr>
                                <th>Club</th>
                                <th>Status</th>
                                <th>Roles (A/C/An/P)</th>
                                <th>Matches</th>
                                <th>Videos</th>
                                <th>Last Activity</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($clubOverviews as $clubItem): ?>
                                <tr>
                                    <td>
                                        <a class="platform-table__primary-link" href="/platform/clubs/<?= htmlspecialchars((string) $clubItem->clubId, ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($clubItem->clubName, ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                        <div class="platform-table__sub">
                                            <?= htmlspecialchars($clubItem->city, ENT_QUOTES, 'UTF-8') ?>
                                            <?php if ($clubItem->league !== null): ?>
                                                &middot; <?= htmlspecialchars($clubItem->league, ENT_QUOTES, 'UTF-8') ?>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="platform-badge <?= $clubItem->isActive ? 'platform-badge--success' : 'platform-badge--muted' ?>">
                                            <?= $clubItem->isActive ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </td>
                                    <td class="platform-mono">
                                        <?= htmlspecialchars((string) $clubItem->adminsCount, ENT_QUOTES, 'UTF-8') ?> /
                                        <?= htmlspecialchars((string) $clubItem->coachesCount, ENT_QUOTES, 'UTF-8') ?> /
                                        <?= htmlspecialchars((string) $clubItem->analystsCount, ENT_QUOTES, 'UTF-8') ?> /
                                        <?= htmlspecialchars((string) $clubItem->playersCount, ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td class="platform-mono"><?= htmlspecialchars((string) $clubItem->matchesCount, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="platform-mono"><?= htmlspecialchars((string) $clubItem->videosCount, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="platform-mono">
                                        <?= $clubItem->lastActivityAt !== null ? htmlspecialchars($clubItem->lastActivityAt->format('Y-m-d H:i'), ENT_QUOTES, 'UTF-8') : '—' ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="platform-card" aria-labelledby="overview-audit-heading">
            <header class="platform-card__header">
                <div>
                    <h2 id="overview-audit-heading" class="platform-card__title">Recent Audit Events</h2>
                    <p class="platform-card__subtitle">Latest 10 entries in <code>audit_logs</code></p>
                </div>
                <a class="platform-link" href="/platform/audit">View all events &rarr;</a>
            </header>

            <?php if ($recentAuditLogs === []): ?>
                <p class="platform-empty">No audit events recorded yet.</p>
            <?php else: ?>
                <ul class="platform-audit-list">
                    <?php foreach ($recentAuditLogs as $entry): ?>
                        <li class="platform-audit-list__item">
                            <div class="platform-audit-list__top">
                                <span class="platform-badge platform-badge--action">
                                    <?= htmlspecialchars($entry->action, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <time class="platform-mono" datetime="<?= htmlspecialchars($entry->createdAt->format(\DateTimeInterface::ATOM), ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($entry->createdAt->format('Y-m-d H:i:s'), ENT_QUOTES, 'UTF-8') ?>
                                </time>
                            </div>
                            <div class="platform-audit-list__meta">
                                <span>
                                    Actor:
                                    <strong><?= htmlspecialchars($entry->actorEmail ?? 'System', ENT_QUOTES, 'UTF-8') ?></strong>
                                </span>
                                <span>&middot;</span>
                                <span>
                                    Scope:
                                    <?php if ($entry->clubId !== null): ?>
                                        <a href="/platform/clubs/<?= htmlspecialchars((string) $entry->clubId, ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($entry->clubName ?? ('Club #' . $entry->clubId), ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                    <?php else: ?>
                                        Global
                                    <?php endif; ?>
                                </span>
                                <span>&middot;</span>
                                <span class="platform-mono">
                                    <?= htmlspecialchars($entry->entityType, ENT_QUOTES, 'UTF-8') ?><?= $entry->entityId !== null ? '#' . htmlspecialchars((string) $entry->entityId, ENT_QUOTES, 'UTF-8') : '' ?>
                                </span>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>
</main>
