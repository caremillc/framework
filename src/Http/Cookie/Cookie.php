<?php

declare(strict_types=1);

namespace Careminate\Http\Cookie;

use Careminate\Http\Cookie\Exception\CookieException;

final readonly class Cookie
{
    public function __construct(
        public string $name,
        #[\SensitiveParameter] public string $value,
        public CookieOptions $options = new CookieOptions(),
        public ?int $maxAge = null,
        public ?int $expires = null
    ) {
        self::validateName($name);
        if (preg_match('/\A[\x21\x23-\x2B\x2D-\x3A\x3C-\x5B\x5D-\x7E]*\z/', $value) !== 1) {
            throw new CookieException('Invalid cookie value.');
        }
        $lower = strtolower($name);
        if ((str_starts_with($lower, '__secure-') || str_starts_with($lower, '__host-')) && !$options->secure) {
            throw new CookieException('Cookie prefix requires Secure.');
        }
        if (str_starts_with($lower, '__host-') && ($options->path !== '/' || $options->domain !== null)) {
            throw new CookieException('Host cookie requires root path and no Domain.');
        }
        if (($maxAge === null) !== ($expires === null) || ($maxAge !== null && ($maxAge < 0 || $maxAge > 34560000)) || ($expires !== null && ($expires < 0 || $expires > 253402300799))) {
            throw new CookieException('Invalid cookie lifetime.');
        }
        if ($maxAge === 0 && $expires !== 0) {
            throw new CookieException('Deletion requires epoch expiration.');
        }
        if (strlen($this->toHeader()) > 4096) {
            throw new CookieException('Cookie exceeds header size limit.');
        }
    }

    public static function validateName(string $name): void
    {
        if (preg_match('/\A[!#$%&\x27*+\-.^_`|~0-9A-Za-z]+\z/', $name) !== 1) {
            throw new CookieException('Invalid cookie name.');
        }
    }

    public function toHeader(): string
    {
        $parts = [$this->name . '=' . $this->value];
        if ($this->maxAge !== null && $this->expires !== null) {
            $parts[] = 'Max-Age=' . $this->maxAge;
            $parts[] = 'Expires=' . gmdate('D, d M Y H:i:s', $this->expires) . ' GMT';
        }
        $parts[] = 'Path=' . $this->options->path;
        if ($this->options->domain !== null) {
            $parts[] = 'Domain=' . strtolower($this->options->domain);
        }
        if ($this->options->secure) {
            $parts[] = 'Secure';
        }
        if ($this->options->httpOnly) {
            $parts[] = 'HttpOnly';
        }
        $parts[] = 'SameSite=' . $this->options->sameSite->value;
        return implode('; ', $parts);
    }
}
