<?php

declare(strict_types=1);

namespace App\Security;

interface SessionInterface
{
    public function start(int $cookieLifetime = 0): void;

    public function get(string $key, mixed $default = null): mixed;

    public function set(string $key, mixed $value): void;

    public function has(string $key): bool;

    public function remove(string $key): void;

    public function flash(string $key, mixed $value): void;

    public function consumeFlash(string $key, mixed $default = null): mixed;

    public function regenerate(?int $cookieLifetime = null): void;

    public function destroy(): void;

    public function sendNoCacheHeaders(): void;

    public function isSecure(): bool;
}
