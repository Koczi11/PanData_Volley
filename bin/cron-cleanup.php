#!/usr/bin/env php
<?php

declare(strict_types=1);

use App\Config\ContainerFactory;
use App\Service\CronCleanupService;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "This script can only be executed from the CLI.\n";
    exit(1);
}

$rootPath = dirname(__DIR__);
require_once $rootPath . '/vendor/autoload.php';

$retentionOverride = null;
foreach (array_slice($argv ?? [], 1) as $arg) {
    if (str_starts_with($arg, '--retention-days=')) {
        $rawValue = substr($arg, strlen('--retention-days='));
        $parsed = filter_var($rawValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($parsed === false) {
            fwrite(STDERR, "Invalid --retention-days value. Expected a positive integer.\n");
            exit(1);
        }

        $retentionOverride = $parsed;
    } else {
        fwrite(STDERR, sprintf("Unknown argument: %s\n", $arg));
        exit(1);
    }
}

try {
    $container = ContainerFactory::create($rootPath);

    /** @var CronCleanupService $cleanup */
    $cleanup = $container->get(CronCleanupService::class);
    $result = $cleanup->run($retentionOverride);

    fwrite(
        STDOUT,
        sprintf(
            "[%s] OK purged_tokens=%d purged_audit_logs=%d audit_retention_days=%d log=%s\n",
            $result['executedAt'],
            $result['purgedTokens'],
            $result['purgedAuditLogs'],
            $result['auditRetentionDays'],
            $result['logFile'],
        )
    );
    exit(0);
} catch (\Throwable $exception) {
    fwrite(STDERR, sprintf("CRON cleanup failed: %s\n", $exception->getMessage()));
    exit(1);
}
