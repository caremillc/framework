<?php

declare(strict_types=1);

namespace Careminate\Http\Cookie;

use Careminate\Http\Cookie\Exception\CookieException;
use Closure;

final readonly class CookieFactory
{
    /** @param Closure(): int|null $clock */
    public function __construct(private ?Closure $clock = null)
    {
    }

    public function create(string $name, #[\SensitiveParameter] string $value, ?int $seconds = null, ?CookieOptions $options = null): Cookie
    {
        $options ??= new CookieOptions();
        if ($seconds === null) {
            return new Cookie($name, $value, $options);
        }
        if ($seconds <= 0 || $seconds > 34560000) {
            throw new CookieException('Invalid persistent cookie lifetime.');
        }
        $now = $this->clock === null ? time() : ($this->clock)();
        if ($now < 0 || $now > 253402300799 - $seconds) {
            throw new CookieException('Invalid cookie clock.');
        }
        return new Cookie($name, $value, $options, $seconds, $now + $seconds);
    }

    public function expire(string $name, ?CookieOptions $options = null): Cookie
    {
        return new Cookie($name, '', $options ?? new CookieOptions(), 0, 0);
    }
}
