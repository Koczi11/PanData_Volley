<?php
/** @var string $routePrefix */
/** @var string $createMatchCsrfToken */
/** @var list<string> $cameraAngles */
/** @var list<string> $matchStatuses */
/** @var array<string, string> $formErrors */
/** @var array<string, string> $formValues */
/** @var bool $openCreateForm */

$createStatusLabels = [
    'scheduled' => 'Scheduled',
    'live' => 'Live',
    'finished' => 'Finished',
    'cancelled' => 'Cancelled',
];

$createAngleLabels = [
    'main' => 'Main Court',
    'behind_court' => 'Behind Court',
    'sideline' => 'Sideline',
    'tactical' => 'Tactical',
    'broadcast' => 'Broadcast',
    'other' => 'Other',
];

$selectedCreateHome = (string) ($formValues['is_home'] ?? 'home');
$selectedCreateStatus = (string) ($formValues['status'] ?? 'scheduled');
$selectedCreateAngle = (string) ($formValues['camera_angle'] ?? 'main');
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
                <h2 id="match-create-modal-title" class="match-modal__title">Add Match</h2>
                <p class="match-modal__subtitle">Create a club fixture and optionally attach a YouTube Unlisted feed.</p>
            </div>
            <button
                type="button"
                class="match-icon-btn"
                data-close-create-match
                aria-label="Close Add Match modal"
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

            <div class="match-modal__grid">
                <div class="matches-field">
                    <label for="create-opponent-name">Opponent Name *</label>
                    <input
                        id="create-opponent-name"
                        type="text"
                        name="opponent_name"
                        required
                        maxlength="150"
                        placeholder="e.g. Asseco Resovia Rzeszów"
                        value="<?= htmlspecialchars((string) ($formValues['opponent_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <?php if (!empty($formErrors['opponent_name'])): ?>
                        <span class="matches-field__error"><?= htmlspecialchars($formErrors['opponent_name'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="matches-field">
                    <label for="create-competition">Competition *</label>
                    <input
                        id="create-competition"
                        type="text"
                        name="competition"
                        required
                        maxlength="120"
                        placeholder="e.g. PlusLiga"
                        value="<?= htmlspecialchars((string) ($formValues['competition'] ?? 'PlusLiga'), ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <?php if (!empty($formErrors['competition'])): ?>
                        <span class="matches-field__error"><?= htmlspecialchars($formErrors['competition'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="matches-field">
                    <label for="create-season">Season *</label>
                    <input
                        id="create-season"
                        type="text"
                        name="season"
                        required
                        maxlength="20"
                        placeholder="2025/2026"
                        value="<?= htmlspecialchars((string) ($formValues['season'] ?? '2025/2026'), ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <?php if (!empty($formErrors['season'])): ?>
                        <span class="matches-field__error"><?= htmlspecialchars($formErrors['season'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="matches-field">
                    <label for="create-match-date">Match Date &amp; Time *</label>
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
                    <label for="create-location">Venue / Location</label>
                    <input
                        id="create-location"
                        type="text"
                        name="location"
                        maxlength="150"
                        placeholder="e.g. TAURON Arena Kraków"
                        value="<?= htmlspecialchars((string) ($formValues['location'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <?php if (!empty($formErrors['location'])): ?>
                        <span class="matches-field__error"><?= htmlspecialchars($formErrors['location'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="matches-field">
                    <label for="create-is-home">Venue Side</label>
                    <select id="create-is-home" name="is_home">
                        <option value="home" <?= $selectedCreateHome === 'home' ? 'selected' : '' ?>>Home</option>
                        <option value="away" <?= $selectedCreateHome === 'away' ? 'selected' : '' ?>>Away</option>
                    </select>
                    <?php if (!empty($formErrors['is_home'])): ?>
                        <span class="matches-field__error"><?= htmlspecialchars($formErrors['is_home'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="matches-field">
                    <label for="create-status">Match Status</label>
                    <select id="create-status" name="status">
                        <?php foreach ($matchStatuses as $st): ?>
                            <option value="<?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>" <?= $selectedCreateStatus === $st ? 'selected' : '' ?>>
                                <?= htmlspecialchars($createStatusLabels[$st] ?? ucfirst($st), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!empty($formErrors['status'])): ?>
                        <span class="matches-field__error"><?= htmlspecialchars($formErrors['status'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="matches-field match-modal__field--full">
                    <label for="create-notes">Notes (optional)</label>
                    <textarea
                        id="create-notes"
                        name="notes"
                        rows="2"
                        maxlength="2000"
                        placeholder="Scouting notes or match context..."
                    ><?= htmlspecialchars((string) ($formValues['notes'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                    <?php if (!empty($formErrors['notes'])): ?>
                        <span class="matches-field__error"><?= htmlspecialchars($formErrors['notes'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <fieldset class="match-modal__section">
                <legend class="match-modal__legend">Initial YouTube Unlisted Video (optional)</legend>
                <div class="match-modal__grid">
                    <div class="matches-field match-modal__field--full">
                        <label for="create-youtube-url">YouTube Unlisted URL</label>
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

                    <div class="matches-field">
                        <label for="create-video-title">Video Title (optional)</label>
                        <input
                            id="create-video-title"
                            type="text"
                            name="video_title"
                            maxlength="200"
                            placeholder="e.g. Full Match Broadcast"
                            value="<?= htmlspecialchars((string) ($formValues['video_title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        >
                        <?php if (!empty($formErrors['video_title'])): ?>
                            <span class="matches-field__error"><?= htmlspecialchars($formErrors['video_title'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="matches-field">
                        <label for="create-camera-angle">Camera Angle</label>
                        <select id="create-camera-angle" name="camera_angle">
                            <?php foreach ($cameraAngles as $angle): ?>
                                <option value="<?= htmlspecialchars($angle, ENT_QUOTES, 'UTF-8') ?>" <?= $selectedCreateAngle === $angle ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($createAngleLabels[$angle] ?? ucfirst($angle), ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (!empty($formErrors['camera_angle'])): ?>
                            <span class="matches-field__error"><?= htmlspecialchars($formErrors['camera_angle'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </fieldset>

            <footer class="match-modal__footer">
                <button type="button" class="matches-btn matches-btn--ghost" data-close-create-match>Cancel</button>
                <button type="submit" class="matches-btn matches-btn--primary">Create Match</button>
            </footer>
        </form>
    </div>
</div>
