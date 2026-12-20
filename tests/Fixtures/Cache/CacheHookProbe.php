<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Cache;

final class CacheHookProbe
{
    public static int $calls = 0;

    /** @return array<string, mixed> */
    public function __serialize(): array
    {
        self::$calls++;
        return [];
    }

    public function __wakeup(): void
    {
        self::$calls++;
    }
}
