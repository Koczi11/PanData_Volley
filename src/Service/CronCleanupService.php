<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\AuditLogRepositoryInterface;
use App\Repository\TokenRepositoryInterface;

final class CronCleanupService
{
    public const DEFAULT_AUDIT_RETENTION_DAYS = 90;

    public function __construct(
        private readonly TokenRepositoryInterface $tokens,
        private readonly AuditLogRepositoryInterface $auditLogs,
        private readonly string $logFilePath,
        private readonly int $defaultAuditRetentionDays = self::DEFAULT_AUDIT_RETENTION_DAYS,
    ) {
        if ($this->defaultAuditRetentionDays < 1) {
            throw new \InvalidArgumentException('Audit retention days must be at least 1.');
        }
    }

    /**
     * @return array{
     *     executedAt: string,
     *     purgedTokens: int,
     *     purgedAuditLogs: int,
     *     auditRetentionDays: int,
     *     logFile: string
     * }
     */
    public function run(?int $auditRetentionDays = null): array
    {
        $retentionDays = $auditRetentionDays ?? $this->defaultAuditRetentionDays;
        if ($retentionDays < 1) {
            throw new \InvalidArgumentException('Audit retention days must be at least 1.');
        }

        $executedAt = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM);

        try {
            $purgedTokens = $this->tokens->purgeExpired();
            $purgedAuditLogs = $this->auditLogs->purgeOlderThan($retentionDays);

            $line = sprintf(
                "[%s] INFO cron.cleanup completed purged_tokens=%d purged_audit_logs=%d audit_retention_days=%d\n",
                $executedAt,
                $purgedTokens,
                $purgedAuditLogs,
                $retentionDays,
            );
            $this->appendLog($line);

            return [
                'executedAt' => $executedAt,
                'purgedTokens' => $purgedTokens,
                'purgedAuditLogs' => $purgedAuditLogs,
                'auditRetentionDays' => $retentionDays,
                'logFile' => $this->logFilePath,
            ];
        } catch (\Throwable $exception) {
            $sanitized = str_replace(["\r", "\n"], ' ', $exception->getMessage());
            $line = sprintf(
                "[%s] ERROR cron.cleanup failed error=%s\n",
                $executedAt,
                $sanitized,
            );
            $this->appendLog($line);

            throw $exception;
        }
    }

    private function appendLog(string $line): void
    {
        $dir = dirname($this->logFilePath);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException(sprintf('Unable to create log directory: %s', $dir));
        }

        $written = @file_put_contents($this->logFilePath, $line, FILE_APPEND | LOCK_EX);
        if ($written === false) {
            throw new \RuntimeException(sprintf('Unable to write cron log file: %s', $this->logFilePath));
        }
    }
}
