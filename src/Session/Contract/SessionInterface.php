<?php

declare(strict_types=1);

namespace Careminate\Session\Contract;

interface SessionInterface
{
    public function get(string $key, mixed $default = null): mixed;
    public function put(string $key, mixed $value): void;
    public function forget(string $key): void;
    public function flash(string $key, mixed $value): void;
    public function regenerate(): void;
    public function invalidate(): void;
}
