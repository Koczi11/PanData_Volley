<?php
$tr = isset($t) && is_callable($t) ? $t : static fn (string $k, array $p = []): string => $k;
$scopeLabel = isset($clubName) && is_string($clubName) && $clubName !== ''
    ? $clubName
    : $tr('workspace.global_scope');
?>

<section class="workspace-banner" aria-labelledby="workspace-heading">
    <span class="workspace-banner__badge">
        <?= htmlspecialchars((string) ($consoleLabel ?? 'CONSOLE'), ENT_QUOTES, 'UTF-8') ?>
    </span>
    <h1 id="workspace-heading" class="workspace-banner__title">
        <?= htmlspecialchars((string) ($sectionTitle ?? $tr('workspace.default_title')), ENT_QUOTES, 'UTF-8') ?>
    </h1>
    <p class="workspace-banner__description">
        <?= htmlspecialchars((string) ($sectionDescription ?? ''), ENT_QUOTES, 'UTF-8') ?>
    </p>
    <dl class="workspace-banner__meta">
        <div class="workspace-banner__meta-item">
            <dt><?= htmlspecialchars($tr('workspace.signed_in_as'), ENT_QUOTES, 'UTF-8') ?></dt>
            <dd><?= htmlspecialchars((string) ($userFullName ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
        </div>
        <div class="workspace-banner__meta-item">
            <dt><?= htmlspecialchars($tr('workspace.role'), ENT_QUOTES, 'UTF-8') ?></dt>
            <dd><?= htmlspecialchars((string) ($userRoleLabel ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
        </div>
        <div class="workspace-banner__meta-item">
            <dt><?= htmlspecialchars($tr('workspace.email'), ENT_QUOTES, 'UTF-8') ?></dt>
            <dd><?= htmlspecialchars((string) ($userEmail ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
        </div>
        <div class="workspace-banner__meta-item">
            <dt><?= htmlspecialchars($tr('workspace.scope'), ENT_QUOTES, 'UTF-8') ?></dt>
            <dd><?= htmlspecialchars($scopeLabel, ENT_QUOTES, 'UTF-8') ?></dd>
        </div>
    </dl>
</section>
