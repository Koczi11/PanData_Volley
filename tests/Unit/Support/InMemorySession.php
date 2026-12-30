<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Security\SessionInterface;

final class InMemorySession implements SessionInterface
{
    /** @var array<string, mixed> */
    private array $data = [];

    /** @var array<string, mixed> */
    private array $flash = [];

    public int $regenerateCount = 0;
    public int $destroyCount = 0;
    public int $noCacheHeaderCount = 0;

    public function __construct(private readonly bool $secure = false)
    {
    }

    public function start(int $cookieLifetime = 0): void
    {
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->data);
    }

    public function remove(string $key): void
    {
        unset($this->data[$key]);
    }

    public function flash(string $key, mixed $value): void
    {
        $this->flash[$key] = $value;
    }

    public function consumeFlash(string $key, mixed $default = null): mixed
    {
        if (!array_key_exists($key, $this->flash)) {
            return $default;
        }

        $value = $this->flash[$key];
        unset($this->flash[$key]);

        return $value;
    }

    public function regenerate(?int $cookieLifetime = null): void
    {
        $this->regenerateCount++;
    }

    public function destroy(): void
    {
        $this->data = [];
        $this->flash = [];
        $this->destroyCount++;
    }

    public function sendNoCacheHeaders(): void
    {
        $this->noCacheHeaderCount++;
    }

    public function isSecure(): bool
    {
        return $this->secure;
    }
}
