<?php
use App\Model\MatchEntity;
use App\Model\MatchSet;
use App\Model\MatchVideo;

/** @var string $routePrefix */
/** @var string $editMatchCsrfToken */
/** @var list<string> $matchStatuses */
/** @var bool $openEditModal */
/** @var ?int $editMatchId */
/** @var array<string, string> $editFormErrors */
/** @var array<string, string> $editFormValues */
/** @var string $editReturnTo */
/** @var ?MatchEntity $editInitialMatch */
/** @var list<MatchSet> $editInitialSets */
/** @var ?MatchVideo $editInitialVideo */

$tr = isset($t) && is_callable($t) ? $t : static fn (string $k, array $p = []): string => $k;
$setsByNumber = [];
foreach ($editInitialSets as $setItem) {
    $setsByNumber[$setItem->setNumber] = $setItem;
}

$useSubmitted = $openEditModal && $editFormValues !== [];
$targetMatchId = $editMatchId ?? $editInitialMatch?->id;
$editAction = $targetMatchId !== null
    ? sprintf('%s/matches/%d/edit', $routePrefix, $targetMatchId)
    : sprintf('%s/matches', $routePrefix);

$valOpponent = $useSubmitted
    ? (string) ($editFormValues['opponent_name'] ?? '')
    : (string) ($editInitialMatch?->opponentName ?? '');
$valCompetition = $useSubmitted
    ? (string) ($editFormValues['competition'] ?? '')
    : (string) ($editInitialMatch?->competition ?? '');
$valSeason = $useSubmitted
    ? (string) ($editFormValues['season'] ?? '')
    : (string) ($editInitialMatch?->season ?? '');
$valDate = $useSubmitted
    ? (string) ($editFormValues['match_date'] ?? '')
    : ($editInitialMatch?->matchDate->format('Y-m-d\TH:i') ?? '');
$valLocation = $useSubmitted
    ? (string) ($editFormValues['location'] ?? '')
    : (string) ($editInitialMatch?->location ?? '');
$valIsHome = $useSubmitted
    ? (string) ($editFormValues['is_home'] ?? 'home')
    : (($editInitialMatch === null || $editInitialMatch->isHome) ? 'home' : 'away');
$valStatus = $useSubmitted
    ? (string) ($editFormValues['status'] ?? 'scheduled')
    : (string) ($editInitialMatch?->status ?? 'scheduled');
$valNotes = $useSubmitted
    ? (string) ($editFormValues['notes'] ?? '')
    : (string) ($editInitialMatch?->notes ?? '');
$valYoutubeUrl = $useSubmitted
    ? (string) ($editFormValues['youtube_url'] ?? '')
    : (string) ($editInitialVideo?->youtubeUrl ?? '');
$valVideoTitle = $useSubmitted
    ? (string) ($editFormValues['video_title'] ?? '')
    : (string) ($editInitialVideo?->title ?? '');
?>

<div
    class="match-modal"
    id="edit-match-modal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="match-edit-modal-title"
    data-match-edit-modal
    data-route-prefix="<?= htmlspecialchars($routePrefix, ENT_QUOTES, 'UTF-8') ?>"
    <?= $openEditModal ? '' : 'hidden' ?>
>
    <div class="match-modal__backdrop" data-close-edit-match></div>
    <div class="match-modal__dialog match-modal__dialog--wide">
        <header class="match-modal__header">
            <div>
                <h2 id="match-edit-modal-title" class="match-modal__title" data-edit-modal-title>
                    <?= htmlspecialchars($tr('matches.edit_match_sets'), ENT_QUOTES, 'UTF-8') ?>
                </h2>
            </div>
            <button
                type="button"
                class="match-icon-btn"
                data-close-edit-match
                aria-label="<?= htmlspecialchars($tr('matches.close_edit_aria'), ENT_QUOTES, 'UTF-8') ?>"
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
            action="<?= htmlspecialchars($editAction, ENT_QUOTES, 'UTF-8') ?>"
            data-match-edit-form
        >
            <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($editMatchCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="return_to" value="<?= htmlspecialchars($editReturnTo, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="sets_submitted" value="1">
            <input type="hidden" name="video_submitted" value="1">
            <input type="hidden" name="status" value="<?= htmlspecialchars($valStatus, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="notes" value="<?= htmlspecialchars($valNotes, ENT_QUOTES, 'UTF-8') ?>">

            <div class="match-modal__grid">
                <div class="matches-field">
                    <label for="edit-opponent-name"><?= htmlspecialchars($tr('matches.opponent_required'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        id="edit-opponent-name"
                        type="text"
                        name="opponent_name"
                        required
                        maxlength="150"
                        value="<?= htmlspecialchars($valOpponent, ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <?php if (!empty($editFormErrors['opponent_name'])): ?>
                        <span class="matches-field__error"><?= htmlspecialchars($editFormErrors['opponent_name'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="matches-field">
                    <label for="edit-competition"><?= htmlspecialchars($tr('matches.competition_required'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        id="edit-competition"
                        type="text"
                        name="competition"
                        required
                        maxlength="120"
                        value="<?= htmlspecialchars($valCompetition, ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <?php if (!empty($editFormErrors['competition'])): ?>
                        <span class="matches-field__error"><?= htmlspecialchars($editFormErrors['competition'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="matches-field">
                    <label for="edit-season"><?= htmlspecialchars($tr('matches.season_required'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        id="edit-season"
                        type="text"
                        name="season"
                        required
                        maxlength="20"
                        value="<?= htmlspecialchars($valSeason, ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <?php if (!empty($editFormErrors['season'])): ?>
                        <span class="matches-field__error"><?= htmlspecialchars($editFormErrors['season'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="matches-field">
                    <label for="edit-match-date"><?= htmlspecialchars($tr('matches.date_required'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        id="edit-match-date"
                        type="datetime-local"
                        name="match_date"
                        required
                        value="<?= htmlspecialchars($valDate, ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <?php if (!empty($editFormErrors['match_date'])): ?>
                        <span class="matches-field__error"><?= htmlspecialchars($editFormErrors['match_date'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="matches-field">
                    <label for="edit-location"><?= htmlspecialchars($tr('matches.venue_location'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        id="edit-location"
                        type="text"
                        name="location"
                        maxlength="150"
                        value="<?= htmlspecialchars($valLocation, ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <?php if (!empty($editFormErrors['location'])): ?>
                        <span class="matches-field__error"><?= htmlspecialchars($editFormErrors['location'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="matches-field">
                    <label for="edit-is-home"><?= htmlspecialchars($tr('matches.venue_side'), ENT_QUOTES, 'UTF-8') ?></label>
                    <select id="edit-is-home" name="is_home">
                        <option value="home" <?= $valIsHome === 'home' ? 'selected' : '' ?>><?= htmlspecialchars($tr('common.home'), ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="away" <?= $valIsHome === 'away' ? 'selected' : '' ?>><?= htmlspecialchars($tr('common.away'), ENT_QUOTES, 'UTF-8') ?></option>
                    </select>
                    <?php if (!empty($editFormErrors['is_home'])): ?>
                        <span class="matches-field__error"><?= htmlspecialchars($editFormErrors['is_home'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <fieldset class="match-modal__section">
                <legend class="match-modal__legend"><?= htmlspecialchars($tr('matches.youtube_optional'), ENT_QUOTES, 'UTF-8') ?></legend>
                <p class="match-modal__hint">
                    <?= htmlspecialchars($tr('matches.youtube_remove_hint'), ENT_QUOTES, 'UTF-8') ?>
                </p>
                <div class="match-modal__grid">
                    <div class="matches-field match-modal__field--full">
                        <label for="edit-youtube-url"><?= htmlspecialchars($tr('matches.youtube_unlisted_url'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input
                            id="edit-youtube-url"
                            type="url"
                            name="youtube_url"
                            maxlength="255"
                            placeholder="https://www.youtube.com/watch?v=..."
                            value="<?= htmlspecialchars($valYoutubeUrl, ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <?php if (!empty($editFormErrors['youtube_url'])): ?>
                            <span class="matches-field__error"><?= htmlspecialchars($editFormErrors['youtube_url'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="matches-field match-modal__field--full">
                        <label for="edit-video-title"><?= htmlspecialchars($tr('matches.video_title_optional'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input
                            id="edit-video-title"
                            type="text"
                            name="video_title"
                            maxlength="200"
                            placeholder="<?= htmlspecialchars($tr('matches.placeholder.video_title'), ENT_QUOTES, 'UTF-8') ?>"
                            value="<?= htmlspecialchars($valVideoTitle, ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <?php if (!empty($editFormErrors['video_title'])): ?>
                            <span class="matches-field__error"><?= htmlspecialchars($editFormErrors['video_title'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </fieldset>

            <fieldset class="match-modal__section">
                <legend class="match-modal__legend"><?= htmlspecialchars($tr('matches.sets_legend'), ENT_QUOTES, 'UTF-8') ?></legend>
                <p class="match-modal__hint">
                    <?= htmlspecialchars($tr('matches.sets_hint'), ENT_QUOTES, 'UTF-8') ?>
                </p>

                <div class="match-sets-editor">
                    <div class="match-sets-editor__head" aria-hidden="true">
                        <span><?= htmlspecialchars($tr('matches.col.set'), ENT_QUOTES, 'UTF-8') ?></span>
                        <span><?= htmlspecialchars($tr('matches.col.club_pts'), ENT_QUOTES, 'UTF-8') ?></span>
                        <span><?= htmlspecialchars($tr('matches.col.opponent_pts'), ENT_QUOTES, 'UTF-8') ?></span>
                        <span><?= htmlspecialchars($tr('matches.col.min_opt'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>

                    <?php for ($n = 1; $n <= 5; $n++): ?>
                        <?php
                        $existingSet = $setsByNumber[$n] ?? null;
                        $clubPts = $useSubmitted
                            ? (string) ($editFormValues["set_{$n}_club_points"] ?? '')
                            : ($existingSet !== null ? (string) $existingSet->clubPoints : '');
                        $oppPts = $useSubmitted
                            ? (string) ($editFormValues["set_{$n}_opponent_points"] ?? '')
                            : ($existingSet !== null ? (string) $existingSet->opponentPoints : '');
                        $durationMin = $useSubmitted
                            ? (string) ($editFormValues["set_{$n}_duration_minutes"] ?? '')
                            : ($existingSet !== null && $existingSet->durationMinutes !== null ? (string) $existingSet->durationMinutes : '');
                        $setErr = $editFormErrors["set_{$n}"] ?? null;
                        $setLabel = $tr('matches.set_label', ['n' => $n]);
                        ?>
                        <div class="match-sets-editor__row">
                            <span class="match-sets-editor__label"><?= htmlspecialchars($setLabel, ENT_QUOTES, 'UTF-8') ?></span>
                            <div class="match-sets-editor__cell">
                                <label class="sr-only" for="edit-set-<?= $n ?>-club"><?= htmlspecialchars($setLabel . ' — ' . $tr('matches.col.club_pts'), ENT_QUOTES, 'UTF-8') ?></label>
                                <input
                                    id="edit-set-<?= $n ?>-club"
                                    type="number"
                                    name="set_<?= $n ?>_club_points"
                                    min="0"
                                    max="99"
                                    placeholder="—"
                                    value="<?= htmlspecialchars($clubPts, ENT_QUOTES, 'UTF-8') ?>"
                                >
                            </div>
                            <div class="match-sets-editor__cell">
                                <label class="sr-only" for="edit-set-<?= $n ?>-opp"><?= htmlspecialchars($setLabel . ' — ' . $tr('matches.col.opponent_pts'), ENT_QUOTES, 'UTF-8') ?></label>
                                <input
                                    id="edit-set-<?= $n ?>-opp"
                                    type="number"
                                    name="set_<?= $n ?>_opponent_points"
                                    min="0"
                                    max="99"
                                    placeholder="—"
                                    value="<?= htmlspecialchars($oppPts, ENT_QUOTES, 'UTF-8') ?>"
                                >
                            </div>
                            <div class="match-sets-editor__cell">
                                <label class="sr-only" for="edit-set-<?= $n ?>-dur"><?= htmlspecialchars($setLabel . ' — ' . $tr('matches.col.min_opt'), ENT_QUOTES, 'UTF-8') ?></label>
                                <input
                                    id="edit-set-<?= $n ?>-dur"
                                    type="number"
                                    name="set_<?= $n ?>_duration_minutes"
                                    min="1"
                                    max="240"
                                    placeholder="min"
                                    value="<?= htmlspecialchars($durationMin, ENT_QUOTES, 'UTF-8') ?>"
                                >
                            </div>
                            <?php if ($setErr !== null): ?>
                                <span class="matches-field__error match-sets-editor__error"><?= htmlspecialchars($setErr, ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endfor; ?>
                </div>
            </fieldset>

            <footer class="match-modal__footer">
                <button type="button" class="matches-btn matches-btn--ghost" data-close-edit-match><?= htmlspecialchars($tr('common.cancel'), ENT_QUOTES, 'UTF-8') ?></button>
                <button type="submit" class="matches-btn matches-btn--primary"><?= htmlspecialchars($tr('common.save_changes'), ENT_QUOTES, 'UTF-8') ?></button>
            </footer>
        </form>
    </div>
</div>
