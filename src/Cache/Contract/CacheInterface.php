<?php

declare(strict_types=1);

namespace Careminate\Cache\Contract;

use Closure;
use DateInterval;

interface CacheInterface extends \Psr\SimpleCache\CacheInterface
{
    /**
     * @param Closure(): mixed $compute
     * @return mixed
     */
    public function remember(string $key, Closure $compute, null|int|DateInterval $ttl = null): mixed;
}
