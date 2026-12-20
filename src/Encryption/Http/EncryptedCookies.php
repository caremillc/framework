<?php

declare(strict_types=1);

namespace Careminate\Encryption\Http;

use Careminate\Encryption\Contract\EncrypterInterface;
use Careminate\Encryption\Exception\DecryptionException;
use Careminate\Http\Cookie\Contract\CookieJarInterface;
use Careminate\Http\Cookie\Cookie;
use Careminate\Http\Cookie\CookieFactory;
use Careminate\Http\Cookie\CookieOptions;
use Careminate\Http\Cookie\Exception\CookieException;
use Psr\Http\Message\ServerRequestInterface;

final readonly class EncryptedCookies
{
    /** @param (\Closure(): int)|null $clock */
    public function __construct(
        private EncrypterInterface $encrypter,
        private CookieFactory $factory,
        private CookieJarInterface $jar,
        private ?\Closure $clock = null,
    ) {
    }

    public function create(string $name, #[\SensitiveParameter] string $value, ?int $seconds = null, ?CookieOptions $options = null): Cookie
    {
        Cookie::validateName($name);
        $options = self::secureOptions($options);
        self::validateValue($value);
        return $this->factory->create($name, $this->encrypter->encrypt($value, 'cookie:' . $name), $seconds, $options);
    }

    /** Strict legacy reader: malformed or unauthenticated values throw. */
    public function get(ServerRequestInterface $request, string $name): ?string
    {
        Cookie::validateName($name);
        $payload = $this->jar->get($request, $name);
        if ($payload === null) {
            return null;
        }
        if (strlen($payload) > 4096) {
            throw new DecryptionException('Invalid encrypted payload.');
        }
        return $this->encrypter->decrypt($payload, 'cookie:' . $name);
    }

    /** Optional preferences may treat an invalid cookie as absent. */
    public function getOrNull(ServerRequestInterface $request, string $name): ?string
    {
        try {
            return $this->get($request, $name);
        } catch (DecryptionException) {
            return null;
        }
    }

    /** Server-enforced expiration, using a separate authenticated context. */
    public function createExpiring(string $name, #[\SensitiveParameter] string $value, int $seconds, ?CookieOptions $options = null): Cookie
    {
        Cookie::validateName($name);
        $options = self::secureOptions($options);
        self::validateValue($value);
        $now = $this->now();
        if ($seconds < 1 || $seconds > 34560000 || $now > 253402300799 - $seconds) {
            throw new CookieException('Invalid encrypted cookie lifetime.');
        }
        $payload = $this->encrypter->encrypt(($now + $seconds) . ':' . $value, 'cookie:expiring:' . $name);
        return $this->factory->create($name, $payload, $seconds, $options);
    }

    /** No fallback to the legacy format; invalid or expired input is absent. */
    public function getExpiring(ServerRequestInterface $request, string $name): ?string
    {
        Cookie::validateName($name);
        $payload = $this->jar->get($request, $name);
        if ($payload === null || strlen($payload) > 4096) {
            return null;
        }
        try {
            $plain = $this->encrypter->decrypt($payload, 'cookie:expiring:' . $name);
        } catch (DecryptionException) {
            return null;
        }
        $parts = explode(':', $plain, 2);
        if (count($parts) !== 2 || preg_match('/\A[1-9][0-9]{0,11}\z/', $parts[0]) !== 1) {
            return null;
        }
        $expires = (int) $parts[0];
        if ($expires > 253402300799 || $expires <= $this->now()) {
            return null;
        }
        return $parts[1];
    }

    private function now(): int
    {
        $now = $this->clock === null ? time() : ($this->clock)();
        if ($now < 0 || $now > 253402300799) {
            throw new CookieException('Invalid encrypted cookie clock.');
        }
        return $now;
    }

    private static function validateValue(#[\SensitiveParameter] string $value): void
    {
        if (strlen($value) > 4096) {
            throw new CookieException('Encrypted cookie exceeds size limit.');
        }
    }

    private static function secureOptions(?CookieOptions $options): CookieOptions
    {
        $options ??= new CookieOptions();
        if (!$options->secure || !$options->httpOnly) {
            throw new CookieException('Encrypted cookies require Secure and HttpOnly.');
        }
        return $options;
    }
}
