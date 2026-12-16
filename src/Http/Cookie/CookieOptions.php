<?php

declare(strict_types=1);

namespace Careminate\Http\Cookie;

use Careminate\Http\Cookie\Exception\CookieException;

final readonly class CookieOptions
{
    public function __construct(
        public string $path = '/',
        public ?string $domain = null,
        public bool $secure = true,
        public bool $httpOnly = true,
        public SameSite $sameSite = SameSite::Lax
    ) {
        if (!str_starts_with($path, '/') || preg_match('/[^\x21-\x3A\x3C-\x7E]/', $path) === 1) {
            throw new CookieException('Invalid cookie path.');
        }
        if ($domain !== null && (strlen($domain) > 253 || preg_match('/\A(?:[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?\.)+[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?\z/', $domain) !== 1 || filter_var($domain, FILTER_VALIDATE_IP) !== false)) {
            throw new CookieException('Invalid cookie domain.');
        }
        if ($sameSite === SameSite::None && !$secure) {
            throw new CookieException('SameSite=None requires Secure.');
        }
    }
}
