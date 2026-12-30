<?php
if (empty($provisionedCredentials) || !is_array($provisionedCredentials)) {
    return;
}

$tr = isset($t) && is_callable($t) ? $t : static fn (string $k, array $p = []): string => $k;
$credClubName = (string) ($provisionedCredentials['clubName'] ?? '');
$credFullName = (string) ($provisionedCredentials['fullName'] ?? '');
$credEmail = (string) ($provisionedCredentials['email'] ?? '');
$credPassword = (string) ($provisionedCredentials['temporaryPassword'] ?? '');
$credToken = (string) ($provisionedCredentials['inviteToken'] ?? '');
$credExpiresAt = (string) ($provisionedCredentials['inviteExpiresAt'] ?? '');
$credEmailSent = !empty($provisionedCredentials['inviteEmailSent']);
?>

<section class="platform-credentials" aria-labelledby="provisioned-credentials-heading">
    <div class="platform-credentials__header">
        <div>
            <span class="platform-badge platform-badge--success"><?= htmlspecialchars($tr('platform.credentials_badge'), ENT_QUOTES, 'UTF-8') ?></span>
            <h2 id="provisioned-credentials-heading" class="platform-credentials__title">
                <?= htmlspecialchars($tr('platform.credentials_title'), ENT_QUOTES, 'UTF-8') ?>
            </h2>
        </div>
        <p class="platform-credentials__note">
            <?= htmlspecialchars($tr('platform.credentials_note'), ENT_QUOTES, 'UTF-8') ?>
            <?php if ($credEmailSent): ?>
                <?= htmlspecialchars($tr('platform.credentials_email_sent', ['email' => $credEmail]), ENT_QUOTES, 'UTF-8') ?>
            <?php else: ?>
                <?= htmlspecialchars($tr('platform.credentials_email_failed'), ENT_QUOTES, 'UTF-8') ?>
            <?php endif; ?>
        </p>
    </div>

    <dl class="platform-credentials__grid">
        <div class="platform-credentials__item">
            <dt><?= htmlspecialchars($tr('platform.credentials_club'), ENT_QUOTES, 'UTF-8') ?></dt>
            <dd><?= htmlspecialchars($credClubName, ENT_QUOTES, 'UTF-8') ?></dd>
        </div>
        <div class="platform-credentials__item">
            <dt><?= htmlspecialchars($tr('platform.credentials_admin'), ENT_QUOTES, 'UTF-8') ?></dt>
            <dd>
                <?= htmlspecialchars($credFullName, ENT_QUOTES, 'UTF-8') ?>
                (<?= htmlspecialchars($credEmail, ENT_QUOTES, 'UTF-8') ?>)
            </dd>
        </div>
        <div class="platform-credentials__item">
            <dt><?= htmlspecialchars($tr('platform.credentials_temp_password'), ENT_QUOTES, 'UTF-8') ?></dt>
            <dd class="platform-credentials__secret">
                <code><?= htmlspecialchars($credPassword, ENT_QUOTES, 'UTF-8') ?></code>
                <button
                    type="button"
                    class="platform-btn platform-btn--ghost platform-btn--xs"
                    data-copy-value="<?= htmlspecialchars($credPassword, ENT_QUOTES, 'UTF-8') ?>"
                >
                    <i class="fa-regular fa-copy" aria-hidden="true"></i>
                    <span><?= htmlspecialchars($tr('common.copy'), ENT_QUOTES, 'UTF-8') ?></span>
                </button>
            </dd>
        </div>
        <div class="platform-credentials__item">
            <dt><?= htmlspecialchars($tr('platform.credentials_invite_token', ['date' => $credExpiresAt]), ENT_QUOTES, 'UTF-8') ?></dt>
            <dd class="platform-credentials__secret">
                <code class="platform-credentials__token"><?= htmlspecialchars($credToken, ENT_QUOTES, 'UTF-8') ?></code>
                <button
                    type="button"
                    class="platform-btn platform-btn--ghost platform-btn--xs"
                    data-copy-value="<?= htmlspecialchars($credToken, ENT_QUOTES, 'UTF-8') ?>"
                >
                    <i class="fa-regular fa-copy" aria-hidden="true"></i>
                    <span><?= htmlspecialchars($tr('common.copy'), ENT_QUOTES, 'UTF-8') ?></span>
                </button>
            </dd>
        </div>
    </dl>
</section>
