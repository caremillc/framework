<?php

declare(strict_types=1);

namespace Careminate\Session;

use Careminate\Authentication\Contract\AuthenticatableInterface;
use Careminate\Authentication\Contract\GuardInterface;
use Careminate\RateLimiting\AuthenticationThrottle;
use Careminate\Session\Contract\IdentityResolverInterface;
use Careminate\Session\Contract\SessionInterface;

final readonly class SessionAuthentication
{
    private const KEY = '_careminate_identity';

    public function __construct(private IdentityResolverInterface $resolver)
    {
    }

    /** Trusted non-HTTP entry point; web logins must use loginThrottled(). */
    public function login(SessionInterface $session, GuardInterface $guard, string $login, #[\SensitiveParameter] string $password): bool
    {
        return $this->establish($session, $guard->authenticate($login, $password));
    }

    public function loginThrottled(
        SessionInterface $session,
        GuardInterface $guard,
        AuthenticationThrottle $throttle,
        string $client,
        string $login,
        #[\SensitiveParameter] string $password,
    ): bool {
        return $this->establish($session, $throttle->authenticate($guard, $client, $login, $password));
    }

    private function establish(SessionInterface $session, ?AuthenticatableInterface $identity): bool
    {
        if ($identity === null) {
            return false;
        }

        $id = $identity->identifier();
        // Recheck account availability through the application's identity resolver.
        $resolved = $id === '' ? null : $this->resolver->resolve($id);
        if ($resolved === null || $resolved->identifier() !== $id) {
            return false;
        }

        // Rotate the identifier, clear pre-login state and discard the previous CSRF token.
        $session->invalidate();
        $session->put(self::KEY, $id);

        return true;
    }

    public function identity(SessionInterface $session): ?AuthenticatableInterface
    {
        $id = $session->get(self::KEY);
        if ($id === null) {
            return null;
        }

        if ((!is_int($id) && !is_string($id)) || $id === '') {
            $session->invalidate();
            return null;
        }

        $identity = $this->resolver->resolve($id);
        if ($identity === null || $identity->identifier() !== $id) {
            $session->invalidate();
            return null;
        }

        return $identity;
    }

    public function logout(SessionInterface $session): void
    {
        $session->invalidate();
    }
}
