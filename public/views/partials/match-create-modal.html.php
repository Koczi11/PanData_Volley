<?php
/** @var string $routePrefix */
/** @var string $createMatchCsrfToken */
/** @var list<string> $matchStatuses */
/** @var array<string, string> $formErrors */
/** @var array<string, string> $formValues */
/** @var bool $openCreateForm */

$tr = isset($t) && is_callable($t) ? $t : static fn (string $k, array $p = []): string => $k;
$selectedCreateHome = (string) ($formValues['is_home'] ?? 'home');
?>

<div
    class="match-modal"
    id="add-match"
    role="dialog"
    aria-modal="true"
    aria-labelledby="match-create-modal-title"
    data-match-create-modal
    <?= $openCreateForm ? '' : 'hidden' ?>
>
    <div class="match-modal__backdrop" data-close-create-match></div>
    <div class="match-modal__dialog">
        <header class="match-modal__header">
            <div>
                <h2 id="match-create-modal-title" class="match-modal__title"><?= htmlspecialchars($tr('matches.add_match'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="match-modal__subtitle"><?= htmlspecialchars($tr('matches.create_modal_subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <button
                type="button"
                class="match-icon-btn"
                data-close-create-match
                aria-label="<?= htmlspecialchars($tr('matches.close_create_aria'), ENT_QUOTES, 'UTF-8') ?>"
            >
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 6 6 18"/>
                    <path d="m6 6 12 12"/>
                </svg>
            </button>
        </header>

        <form
            class="match-modal__form"
            method="POST"
            action="<?= htmlspecialchars($routePrefix . '/matches', ENT_QUOTES, 'UTF-8') ?>"
        >
            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($createMatchCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="status" value="scheduled">

            <div class="match-modal__grid">
                <div class="matches-field">
                    <label for="create-opponent-name"><?= htmlspecialchars($tr('matches.opponent_required'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        id="create-opponent-name"
                        type="text"
                        name="opponent_name"
                        required
                        maxlength="150"
                        placeholder="<?= htmlspecialchars($tr('matches.placeholder.opponent'), ENT_QUOTES, 'UTF-8') ?>"
                        value="<?= htmlspecialchars((string) ($formValues['opponent_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <?php if (!empty($formErrors['opponent_name'])): ?>
                        <span class="matches-field__error"><?= htmlspecialchars($formErrors['opponent_name'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="matches-field">
                    <label for="create-competition"><?= htmlspecialchars($tr('matches.competition_required'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        id="create-competition"
                        type="text"
                        name="competition"
                        required
                        maxlength="120"
                        placeholder="<?= htmlspecialchars($tr('matches.placeholder.competition'), ENT_QUOTES, 'UTF-8') ?>"
                        value="<?= htmlspecialchars((string) ($formValues['competition'] ?? 'PlusLiga'), ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <?php if (!empty($formErrors['competition'])): ?>
                        <span class="matches-field__error"><?= htmlspecialchars($formErrors['competition'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="matches-field">
                    <label for="create-season"><?= htmlspecialchars($tr('matches.season_required'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        id="create-season"
                        type="text"
                        name="season"
                        required
                        maxlength="20"
                        placeholder="<?= htmlspecialchars($tr('matches.placeholder.season'), ENT_QUOTES, 'UTF-8') ?>"
                        value="<?= htmlspecialchars((string) ($formValues['season'] ?? '2025/2026'), ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <?php if (!empty($formErrors['season'])): ?>
                        <span class="matches-field__error"><?= htmlspecialchars($formErrors['season'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="matches-field">
                    <label for="create-match-date"><?= htmlspecialchars($tr('matches.date_required'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        id="create-match-date"
                        type="datetime-local"
                        name="match_date"
                        required
                        value="<?= htmlspecialchars((string) ($formValues['match_date'] ?? date('Y-m-d\TH:i')), ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <?php if (!empty($formErrors['match_date'])): ?>
                        <span class="matches-field__error"><?= htmlspecialchars($formErrors['match_date'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="matches-field">
                    <label for="create-location"><?= htmlspecialchars($tr('matches.venue_location'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        id="create-location"
                        type="text"
                        name="location"
                        maxlength="150"
                        placeholder="<?= htmlspecialchars($tr('matches.placeholder.location'), ENT_QUOTES, 'UTF-8') ?>"
                        value="<?= htmlspecialchars((string) ($formValues['location'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <?php if (!empty($formErrors['location'])): ?>
                        <span class="matches-field__error"><?= htmlspecialchars($formErrors['location'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="matches-field">
                    <label for="create-is-home"><?= htmlspecialchars($tr('matches.venue_side'), ENT_QUOTES, 'UTF-8') ?></label>
                    <select id="create-is-home" name="is_home">
                        <option value="home" <?= $selectedCreateHome === 'home' ? 'selected' : '' ?>><?= htmlspecialchars($tr('common.home'), ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="away" <?= $selectedCreateHome === 'away' ? 'selected' : '' ?>><?= htmlspecialchars($tr('common.away'), ENT_QUOTES, 'UTF-8') ?></option>
                    </select>
                    <?php if (!empty($formErrors['is_home'])): ?>
                        <span class="matches-field__error"><?= htmlspecialchars($formErrors['is_home'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <fieldset class="match-modal__section">
                <legend class="match-modal__legend"><?= htmlspecialchars($tr('matches.youtube_optional'), ENT_QUOTES, 'UTF-8') ?></legend>
                <div class="match-modal__grid">
                    <div class="matches-field match-modal__field--full">
                        <label for="create-youtube-url"><?= htmlspecialchars($tr('matches.youtube_unlisted_url'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input
                            id="create-youtube-url"
                            type="url"
                            name="youtube_url"
                            maxlength="255"
                            placeholder="https://www.youtube.com/watch?v=..."
                            value="<?= htmlspecialchars((string) ($formValues['youtube_url'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <?php if (!empty($formErrors['youtube_url'])): ?>
                            <span class="matches-field__error"><?= htmlspecialchars($formErrors['youtube_url'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="matches-field match-modal__field--full">
                        <label for="create-video-title"><?= htmlspecialchars($tr('matches.video_title_optional'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input
                            id="create-video-title"
                            type="text"
                            name="video_title"
                            maxlength="200"
                            placeholder="<?= htmlspecialchars($tr('matches.placeholder.video_title'), ENT_QUOTES, 'UTF-8') ?>"
                            value="<?= htmlspecialchars((string) ($formValues['video_title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <?php if (!empty($formErrors['video_title'])): ?>
                            <span class="matches-field__error"><?= htmlspecialchars($formErrors['video_title'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </fieldset>

            <footer class="match-modal__footer">
                <button type="button" class="matches-btn matches-btn--ghost" data-close-create-match><?= htmlspecialchars($tr('common.cancel'), ENT_QUOTES, 'UTF-8') ?></button>
                <button type="submit" class="matches-btn matches-btn--primary"><?= htmlspecialchars($tr('matches.create_match_btn'), ENT_QUOTES, 'UTF-8') ?></button>
            </footer>
        </form>
    </div>
</div>
