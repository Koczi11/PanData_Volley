<?php
if (empty($provisionedCredentials) || !is_array($provisionedCredentials)) {
    return;
}

$credClubName = (string) ($provisionedCredentials['clubName'] ?? '');
$credFullName = (string) ($provisionedCredentials['fullName'] ?? '');
$credEmail = (string) ($provisionedCredentials['email'] ?? '');
$credPassword = (string) ($provisionedCredentials['temporaryPassword'] ?? '');
$credToken = (string) ($provisionedCredentials['inviteToken'] ?? '');
$credExpiresAt = (string) ($provisionedCredentials['inviteExpiresAt'] ?? '');
?>

<section class="platform-credentials" aria-labelledby="provisioned-credentials-heading">
    <div class="platform-credentials__header">
        <div>
            <span class="platform-badge platform-badge--success">One-Time Credentials</span>
            <h2 id="provisioned-credentials-heading" class="platform-credentials__title">
                Club Admin Account Provisioned
            </h2>
        </div>
        <p class="platform-credentials__note">
            Copy these credentials now &mdash; they are displayed only once. Automated email delivery will be connected in Stage 8.
        </p>
    </div>

    <dl class="platform-credentials__grid">
        <div class="platform-credentials__item">
            <dt>Club</dt>
            <dd><?= htmlspecialchars($credClubName, ENT_QUOTES, 'UTF-8') ?></dd>
        </div>
        <div class="platform-credentials__item">
            <dt>Administrator</dt>
            <dd>
                <?= htmlspecialchars($credFullName, ENT_QUOTES, 'UTF-8') ?>
                (<?= htmlspecialchars($credEmail, ENT_QUOTES, 'UTF-8') ?>)
            </dd>
        </div>
        <div class="platform-credentials__item">
            <dt>Temporary Password</dt>
            <dd class="platform-credentials__secret">
                <code><?= htmlspecialchars($credPassword, ENT_QUOTES, 'UTF-8') ?></code>
                <button
                    type="button"
                    class="platform-btn platform-btn--ghost platform-btn--xs"
                    data-copy-value="<?= htmlspecialchars($credPassword, ENT_QUOTES, 'UTF-8') ?>"
                >
                    <i class="fa-regular fa-copy" aria-hidden="true"></i>
                    <span>Copy</span>
                </button>
            </dd>
        </div>
        <div class="platform-credentials__item">
            <dt>Invite Token (expires <?= htmlspecialchars($credExpiresAt, ENT_QUOTES, 'UTF-8') ?>)</dt>
            <dd class="platform-credentials__secret">
                <code class="platform-credentials__token"><?= htmlspecialchars($credToken, ENT_QUOTES, 'UTF-8') ?></code>
                <button
                    type="button"
                    class="platform-btn platform-btn--ghost platform-btn--xs"
                    data-copy-value="<?= htmlspecialchars($credToken, ENT_QUOTES, 'UTF-8') ?>"
                >
                    <i class="fa-regular fa-copy" aria-hidden="true"></i>
                    <span>Copy</span>
                </button>
            </dd>
        </div>
    </dl>
</section>
