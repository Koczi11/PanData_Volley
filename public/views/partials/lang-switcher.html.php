<?php
$langCode = (string) ($currentLocale ?? 'en');
$langCsrf = (string) ($localeCsrfToken ?? '');
$langRedirect = (string) ($currentRequestUri ?? '/');
$langLabel = isset($t) && is_callable($t) ? (string) $t('lang.switcher_label') : 'Language';
$langPlTitle = isset($t) && is_callable($t) ? (string) $t('lang.switch_to_pl') : 'Switch language to Polish';
$langEnTitle = isset($t) && is_callable($t) ? (string) $t('lang.switch_to_en') : 'Switch language to English';
?>
<form
    class="lang-switcher"
    action="/locale"
    method="POST"
    aria-label="<?= htmlspecialchars($langLabel, ENT_QUOTES, 'UTF-8') ?>"
>
    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($langCsrf, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="redirect_to" value="<?= htmlspecialchars($langRedirect, ENT_QUOTES, 'UTF-8') ?>">
    <button
        type="submit"
        name="locale"
        value="pl"
        class="lang-switcher__btn<?= $langCode === 'pl' ? ' is-active' : '' ?>"
        aria-pressed="<?= $langCode === 'pl' ? 'true' : 'false' ?>"
        aria-label="<?= htmlspecialchars($langPlTitle, ENT_QUOTES, 'UTF-8') ?>"
        title="<?= htmlspecialchars($langPlTitle, ENT_QUOTES, 'UTF-8') ?>"
    >PL</button>
    <button
        type="submit"
        name="locale"
        value="en"
        class="lang-switcher__btn<?= $langCode === 'en' ? ' is-active' : '' ?>"
        aria-pressed="<?= $langCode === 'en' ? 'true' : 'false' ?>"
        aria-label="<?= htmlspecialchars($langEnTitle, ENT_QUOTES, 'UTF-8') ?>"
        title="<?= htmlspecialchars($langEnTitle, ENT_QUOTES, 'UTF-8') ?>"
    >EN</button>
</form>
