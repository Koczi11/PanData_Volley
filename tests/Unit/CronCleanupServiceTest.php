<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Repository\AuditLogRepositoryInterface;
use App\Repository\TokenRepositoryInterface;
use App\Service\CronCleanupService;
use PHPUnit\Framework\TestCase;

final class CronCleanupServiceTest extends TestCase
{
    private string $tempDir;
    private string $logPath;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/pandata-cron-test-' . bin2hex(random_bytes(6));
        $this->logPath = $this->tempDir . '/cron.log';
    }

    protected function tearDown(): void
    {
        if (is_file($this->logPath)) {
            @unlink($this->logPath);
        }
        if (is_dir($this->tempDir)) {
            @rmdir($this->tempDir);
        }
    }

    public function testPurgesExpiredRecordsAndWritesTimestampedLog(): void
    {
        $tokens = $this->createMock(TokenRepositoryInterface::class);
        $tokens->expects(self::once())->method('purgeExpired')->willReturn(4);

        $auditLogs = $this->createMock(AuditLogRepositoryInterface::class);
        $auditLogs->expects(self::once())->method('purgeOlderThan')->with(60)->willReturn(12);

        $service = new CronCleanupService($tokens, $auditLogs, $this->logPath, 60);
        $result = $service->run();

        self::assertSame(4, $result['purgedTokens']);
        self::assertSame(12, $result['purgedAuditLogs']);
        self::assertSame(60, $result['auditRetentionDays']);
        self::assertFileExists($this->logPath);

        $content = (string) file_get_contents($this->logPath);
        self::assertStringContainsString('INFO cron.cleanup completed purged_tokens=4 purged_audit_logs=12 audit_retention_days=60', $content);
    }

    public function testLogsErrorAndRethrowsOnRepositoryFailure(): void
    {
        $tokens = $this->createStub(TokenRepositoryInterface::class);
        $tokens->method('purgeExpired')->willThrowException(new \RuntimeException('DB down'));

        $auditLogs = $this->createStub(AuditLogRepositoryInterface::class);
        $service = new CronCleanupService($tokens, $auditLogs, $this->logPath, 90);

        try {
            $service->run();
            self::fail('Expected RuntimeException.');
        } catch (\RuntimeException $exception) {
            self::assertSame('DB down', $exception->getMessage());
        }

        $content = (string) file_get_contents($this->logPath);
        self::assertStringContainsString('ERROR cron.cleanup failed error=DB down', $content);
    }
}
