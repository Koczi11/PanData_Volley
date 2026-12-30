<?php
$toggleLabel = isset($t) && is_callable($t) ? (string) $t('theme.enable_dark') : 'Enable dark mode';
$toggleTitle = isset($t) && is_callable($t) ? (string) $t('theme.toggle_title') : 'Toggle theme';
?>
<button
    class="theme-toggle"
    type="button"
    aria-label="<?= htmlspecialchars($toggleLabel, ENT_QUOTES, 'UTF-8') ?>"
    aria-pressed="false"
    title="<?= htmlspecialchars($toggleTitle, ENT_QUOTES, 'UTF-8') ?>"
>
    <svg
        class="theme-toggle__icon"
        width="16"
        height="16"
        viewBox="0 0 24 24"
        aria-hidden="true"
    >
        <circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.8"/>
        <path d="M12 3a9 9 0 0 0 0 18z" fill="currentColor"/>
    </svg>
</button>
