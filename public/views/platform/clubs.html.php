<?php
use App\Model\ClubOverview;
use App\Model\PlatformSummary;

/** @var list<ClubOverview> $clubOverviews */
/** @var PlatformSummary $summary */
/** @var string $filterQuery */
/** @var string $filterStatus */
/** @var array<string, string> $formErrors */
/** @var array<string, string> $formValues */
/** @var ?string $flashSuccess */
/** @var ?string $flashError */
/** @var string $createClubCsrfToken */
/** @var string $toggleCsrfToken */
$tr = isset($t) && is_callable($t) ? $t : static fn (string $k, array $p = []): string => $k;
?>

<main class="app-shell platform-page" id="main-content" aria-label="<?= htmlspecialchars($tr('platform.clubs_title'), ENT_QUOTES, 'UTF-8') ?>">
    <section class="platform-page-header">
        <div>
            <span class="workspace-banner__badge"><?= htmlspecialchars($tr('platform.badge.tenant_mgmt'), ENT_QUOTES, 'UTF-8') ?></span>
            <h1 class="platform-page-header__title"><?= htmlspecialchars($tr('platform.clubs_title'), ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="platform-page-header__desc">
                <?= htmlspecialchars($tr('platform.section_desc.clubs'), ENT_QUOTES, 'UTF-8') ?>
            </p>
        </div>
        <div class="platform-page-header__stats">
            <div class="platform-mini-stat">
                <span class="platform-mini-stat__label"><?= htmlspecialchars($tr('common.active'), ENT_QUOTES, 'UTF-8') ?></span>
                <strong class="platform-mini-stat__value" data-kpi-active-clubs><?= htmlspecialchars((string) $summary->activeClubsCount, ENT_QUOTES, 'UTF-8') ?></strong>
            </div>
            <div class="platform-mini-stat">
                <span class="platform-mini-stat__label"><?= htmlspecialchars($tr('common.inactive'), ENT_QUOTES, 'UTF-8') ?></span>
                <strong class="platform-mini-stat__value" data-kpi-inactive-clubs><?= htmlspecialchars((string) $summary->inactiveClubsCount, ENT_QUOTES, 'UTF-8') ?></strong>
            </div>
            <a class="platform-btn platform-btn--primary" href="#create-club">
                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                <span><?= htmlspecialchars($tr('platform.new_club'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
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

    <section class="platform-card" aria-labelledby="clubs-directory-heading">
        <header class="platform-card__header">
            <div>
                <h2 id="clubs-directory-heading" class="platform-card__title"><?= htmlspecialchars($tr('platform.clubs_directory'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="platform-card__subtitle">
                    <?= htmlspecialchars($tr('platform.showing_clubs', ['count' => (string) count($clubOverviews)]), ENT_QUOTES, 'UTF-8') ?>
                </p>
            </div>
        </header>

        <form class="platform-filter-bar" method="GET" action="/platform/clubs">
            <div class="platform-field platform-field--grow">
                <label for="clubs-filter-q"><?= htmlspecialchars($tr('platform.filter.search'), ENT_QUOTES, 'UTF-8') ?></label>
                <input
                    id="clubs-filter-q"
                    type="search"
                    name="q"
                    placeholder="<?= htmlspecialchars($tr('platform.filter.search_clubs_ph'), ENT_QUOTES, 'UTF-8') ?>"
                    value="<?= htmlspecialchars($filterQuery, ENT_QUOTES, 'UTF-8') ?>"
                >
            </div>
            <div class="platform-field">
                <label for="clubs-filter-status"><?= htmlspecialchars($tr('platform.filter.status'), ENT_QUOTES, 'UTF-8') ?></label>
                <select id="clubs-filter-status" name="status">
                    <option value="all" <?= $filterStatus === 'all' ? 'selected' : '' ?>><?= htmlspecialchars($tr('matches.all_statuses'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="active" <?= $filterStatus === 'active' ? 'selected' : '' ?>><?= htmlspecialchars($tr('platform.filter.active_only'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="inactive" <?= $filterStatus === 'inactive' ? 'selected' : '' ?>><?= htmlspecialchars($tr('platform.filter.inactive_only'), ENT_QUOTES, 'UTF-8') ?></option>
                </select>
            </div>
            <div class="platform-filter-bar__actions">
                <button type="submit" class="platform-btn platform-btn--secondary"><?= htmlspecialchars($tr('common.filter'), ENT_QUOTES, 'UTF-8') ?></button>
                <?php if ($filterQuery !== '' || $filterStatus !== 'all'): ?>
                    <a href="/platform/clubs" class="platform-btn platform-btn--ghost"><?= htmlspecialchars($tr('common.reset'), ENT_QUOTES, 'UTF-8') ?></a>
                <?php endif; ?>
            </div>
        </form>

        <?php if ($clubOverviews === []): ?>
            <p class="platform-empty"><?= htmlspecialchars($tr('platform.no_clubs_filtered'), ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
            <div class="platform-table-wrap">
                <table class="platform-table">
                    <thead>
                        <tr>
                            <th><?= htmlspecialchars($tr('platform.col.club'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('platform.col.code_slug'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('platform.col.city_league'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('platform.col.roles_compact'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('platform.col.matches'), ENT_QUOTES, 'UTF-8') ?> / <?= htmlspecialchars($tr('platform.col.videos'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('platform.col.last_activity'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('common.status'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th><?= htmlspecialchars($tr('common.actions'), ENT_QUOTES, 'UTF-8') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($clubOverviews as $clubItem): ?>
                            <tr data-club-row="<?= htmlspecialchars((string) $clubItem->clubId, ENT_QUOTES, 'UTF-8') ?>">
                                <td>
                                    <a class="platform-table__primary-link" href="/platform/clubs/<?= htmlspecialchars((string) $clubItem->clubId, ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($clubItem->clubName, ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                </td>
                                <td>
                                    <span class="platform-pill"><?= htmlspecialchars($clubItem->shortName, ENT_QUOTES, 'UTF-8') ?></span>
                                    <div class="platform-table__sub platform-mono"><?= htmlspecialchars($clubItem->slug, ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td>
                                    <div><?= htmlspecialchars($clubItem->city, ENT_QUOTES, 'UTF-8') ?></div>
                                    <div class="platform-table__sub"><?= htmlspecialchars($clubItem->league ?? $tr('club.not_set'), ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td class="platform-mono">
                                    <strong><?= htmlspecialchars((string) $clubItem->usersTotal, ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span class="platform-table__sub">
                                        (<?= htmlspecialchars((string) $clubItem->adminsCount, ENT_QUOTES, 'UTF-8') ?>/<?= htmlspecialchars((string) $clubItem->coachesCount, ENT_QUOTES, 'UTF-8') ?>/<?= htmlspecialchars((string) $clubItem->analystsCount, ENT_QUOTES, 'UTF-8') ?>/<?= htmlspecialchars((string) $clubItem->playersCount, ENT_QUOTES, 'UTF-8') ?>)
                                    </span>
                                </td>
                                <td class="platform-mono">
                                    <?= htmlspecialchars((string) $clubItem->matchesCount, ENT_QUOTES, 'UTF-8') ?> /
                                    <?= htmlspecialchars((string) $clubItem->videosCount, ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td class="platform-mono">
                                    <?= $clubItem->lastActivityAt !== null ? htmlspecialchars($clubItem->lastActivityAt->format('Y-m-d H:i'), ENT_QUOTES, 'UTF-8') : '—' ?>
                                </td>
                                <td>
                                    <span
                                        class="platform-badge <?= $clubItem->isActive ? 'platform-badge--success' : 'platform-badge--muted' ?>"
                                        data-club-status-badge="<?= htmlspecialchars((string) $clubItem->clubId, ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                        <?= htmlspecialchars($tr($clubItem->isActive ? 'common.active' : 'common.inactive'), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="platform-row-actions">
                                        <a class="platform-btn platform-btn--ghost platform-btn--sm" href="/platform/clubs/<?= htmlspecialchars((string) $clubItem->clubId, ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($tr('platform.open_details'), ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                        <button
                                            type="button"
                                            class="platform-btn platform-btn--sm <?= $clubItem->isActive ? 'platform-btn--danger-outline' : 'platform-btn--success-outline' ?>"
                                            data-toggle-club
                                            data-club-id="<?= htmlspecialchars((string) $clubItem->clubId, ENT_QUOTES, 'UTF-8') ?>"
                                            data-active="<?= $clubItem->isActive ? '1' : '0' ?>"
                                            data-csrf-token="<?= htmlspecialchars($toggleCsrfToken, ENT_QUOTES, 'UTF-8') ?>"
                                        >
                                            <?= htmlspecialchars($tr($clubItem->isActive ? 'common.deactivate' : 'common.activate'), ENT_QUOTES, 'UTF-8') ?>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section id="create-club" class="platform-card" aria-labelledby="create-club-heading">
        <header class="platform-card__header">
            <div>
                <h2 id="create-club-heading" class="platform-card__title"><?= htmlspecialchars($tr('platform.create_club_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="platform-card__subtitle">
                    <?= htmlspecialchars($tr('platform.create_club_sub'), ENT_QUOTES, 'UTF-8') ?>
                </p>
            </div>
        </header>

        <form class="platform-form" method="POST" action="/platform/clubs" data-club-create-form>
            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($createClubCsrfToken, ENT_QUOTES, 'UTF-8') ?>">

            <div class="platform-form__section">
                <h3 class="platform-form__section-title">1. <?= htmlspecialchars($tr('club.badge'), ENT_QUOTES, 'UTF-8') ?></h3>
                <div class="platform-form__grid">
                    <div class="platform-field">
                        <label for="club-name"><?= htmlspecialchars($tr('club.name'), ENT_QUOTES, 'UTF-8') ?> *</label>
                        <input
                            id="club-name"
                            type="text"
                            name="name"
                            required
                            maxlength="150"
                            placeholder="e.g. KS Warta Zawiercie"
                            value="<?= htmlspecialchars((string) ($formValues['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            data-slug-source
                        >
                        <?php if (!empty($formErrors['name'])): ?>
                            <span class="platform-field__error"><?= htmlspecialchars($formErrors['name'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="platform-field">
                        <label for="club-short-name"><?= htmlspecialchars($tr('club.short_name'), ENT_QUOTES, 'UTF-8') ?> *</label>
                        <input
                            id="club-short-name"
                            type="text"
                            name="short_name"
                            required
                            maxlength="32"
                            placeholder="e.g. KSW"
                            value="<?= htmlspecialchars((string) ($formValues['short_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <?php if (!empty($formErrors['short_name'])): ?>
                            <span class="platform-field__error"><?= htmlspecialchars($formErrors['short_name'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="platform-field">
                        <label for="club-slug"><?= htmlspecialchars($tr('platform.slug_auto_label'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input
                            id="club-slug"
                            type="text"
                            name="slug"
                            maxlength="100"
                            placeholder="e.g. ks-warta-zawiercie"
                            value="<?= htmlspecialchars((string) ($formValues['slug'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                            data-slug-target
                        >
                        <?php if (!empty($formErrors['slug'])): ?>
                            <span class="platform-field__error"><?= htmlspecialchars($formErrors['slug'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="platform-field">
                        <label for="club-city"><?= htmlspecialchars($tr('club.city'), ENT_QUOTES, 'UTF-8') ?> *</label>
                        <input
                            id="club-city"
                            type="text"
                            name="city"
                            required
                            maxlength="100"
                            placeholder="e.g. Zawiercie"
                            value="<?= htmlspecialchars((string) ($formValues['city'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <?php if (!empty($formErrors['city'])): ?>
                            <span class="platform-field__error"><?= htmlspecialchars($formErrors['city'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="platform-field">
                        <label for="club-league"><?= htmlspecialchars($tr('club.league'), ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($tr('common.optional'), ENT_QUOTES, 'UTF-8') ?>)</label>
                        <input
                            id="club-league"
                            type="text"
                            name="league"
                            maxlength="100"
                            placeholder="<?= htmlspecialchars($tr('club.placeholder.league'), ENT_QUOTES, 'UTF-8') ?>"
                            value="<?= htmlspecialchars((string) ($formValues['league'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <?php if (!empty($formErrors['league'])): ?>
                            <span class="platform-field__error"><?= htmlspecialchars($formErrors['league'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="platform-form__section">
                <h3 class="platform-form__section-title">2. <?= htmlspecialchars($tr('platform.initial_admin_section'), ENT_QUOTES, 'UTF-8') ?></h3>
                <div class="platform-form__grid">
                    <div class="platform-field">
                        <label for="admin-first-name"><?= htmlspecialchars($tr('profile.first_name'), ENT_QUOTES, 'UTF-8') ?> *</label>
                        <input
                            id="admin-first-name"
                            type="text"
                            name="admin_first_name"
                            required
                            maxlength="80"
                            value="<?= htmlspecialchars((string) ($formValues['admin_first_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <?php if (!empty($formErrors['admin_first_name'])): ?>
                            <span class="platform-field__error"><?= htmlspecialchars($formErrors['admin_first_name'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="platform-field">
                        <label for="admin-last-name"><?= htmlspecialchars($tr('profile.last_name'), ENT_QUOTES, 'UTF-8') ?> *</label>
                        <input
                            id="admin-last-name"
                            type="text"
                            name="admin_last_name"
                            required
                            maxlength="80"
                            value="<?= htmlspecialchars((string) ($formValues['admin_last_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <?php if (!empty($formErrors['admin_last_name'])): ?>
                            <span class="platform-field__error"><?= htmlspecialchars($formErrors['admin_last_name'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="platform-field">
                        <label for="admin-email"><?= htmlspecialchars($tr('profile.work_email'), ENT_QUOTES, 'UTF-8') ?> *</label>
                        <input
                            id="admin-email"
                            type="email"
                            name="admin_email"
                            required
                            maxlength="255"
                            placeholder="admin@club-domain.com"
                            value="<?= htmlspecialchars((string) ($formValues['admin_email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <?php if (!empty($formErrors['admin_email'])): ?>
                            <span class="platform-field__error"><?= htmlspecialchars($formErrors['admin_email'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="platform-field">
                        <label for="admin-locale"><?= htmlspecialchars($tr('accounts.preferred_locale'), ENT_QUOTES, 'UTF-8') ?></label>
                        <?php $selectedLocale = (string) ($formValues['admin_locale'] ?? 'pl'); ?>
                        <select id="admin-locale" name="admin_locale">
                            <option value="pl" <?= $selectedLocale === 'pl' ? 'selected' : '' ?>><?= htmlspecialchars($tr('common.locale_pl'), ENT_QUOTES, 'UTF-8') ?></option>
                            <option value="en" <?= $selectedLocale === 'en' ? 'selected' : '' ?>><?= htmlspecialchars($tr('common.locale_en'), ENT_QUOTES, 'UTF-8') ?></option>
                        </select>
                        <?php if (!empty($formErrors['admin_locale'])): ?>
                            <span class="platform-field__error"><?= htmlspecialchars($formErrors['admin_locale'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="platform-form__footer">
                <button type="submit" class="platform-btn platform-btn--primary">
                    <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
                    <span><?= htmlspecialchars($tr('platform.create_club_btn'), ENT_QUOTES, 'UTF-8') ?></span>
                </button>
            </div>
        </form>
    </section>
</main>
