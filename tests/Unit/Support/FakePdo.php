<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

final class FakePdo extends \PDO
{
    private bool $activeTransaction = false;
    public int $beginCount = 0;
    public int $commitCount = 0;
    public int $rollBackCount = 0;

    public function __construct()
    {
        // Intentionally skips parent::__construct() to remain DB-free in unit tests.
    }

    public function beginTransaction(): bool
    {
        $this->activeTransaction = true;
        $this->beginCount++;

        return true;
    }

    public function commit(): bool
    {
        $this->activeTransaction = false;
        $this->commitCount++;

        return true;
    }

    public function rollBack(): bool
    {
        $this->activeTransaction = false;
        $this->rollBackCount++;

        return true;
    }

    public function inTransaction(): bool
    {
        return $this->activeTransaction;
    }
}
