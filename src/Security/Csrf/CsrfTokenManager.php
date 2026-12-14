<?php

declare(strict_types=1);

namespace Careminate\Security\Csrf;

use Careminate\Security\Csrf\Contract\CsrfTokenManagerInterface;
use Careminate\Session\Contract\SessionInterface;

final class CsrfTokenManager implements CsrfTokenManagerInterface
{
    private const KEY = '_careminate_csrf';

    public function token(SessionInterface $session): string
    {
        $token = $session->get(self::KEY);
        return is_string($token) && self::valid($token)
            ? $token : $this->regenerate($session);
    }

    public function regenerate(SessionInterface $session): string
    {
        $token = bin2hex(random_bytes(32));
        $session->put(self::KEY, $token);
        return $token;
    }

    public function verify(SessionInterface $session, #[\SensitiveParameter] mixed $candidate): bool
    {
        $token = $session->get(self::KEY);
        return is_string($token) && self::valid($token)
            && is_string($candidate) && self::valid($candidate)
            && hash_equals($token, $candidate);
    }

    private static function valid(string $token): bool
    {
        return strlen($token) === 64 && preg_match('/\\A[0-9a-f]{64}\\z/', $token) === 1;
    }
}
