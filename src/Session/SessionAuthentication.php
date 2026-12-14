<?php

declare(strict_types=1);

namespace Careminate\Session;

use Careminate\Authentication\Contract\AuthenticatableInterface;
use Careminate\Authentication\Contract\GuardInterface;
use Careminate\Session\Contract\IdentityResolverInterface;
use Careminate\Session\Contract\SessionInterface;

final readonly class SessionAuthentication
{
    private const KEY = '_careminate_identity';
    public function __construct(private IdentityResolverInterface $resolver)
    {
    }
    public function login(SessionInterface $session, GuardInterface $guard, string $login, #[\SensitiveParameter] string $password): bool
    {
        $identity = $guard->authenticate($login, $password);
        if ($identity === null) {
            return false;
        }
        $session->invalidate();
        $session->put(self::KEY, $identity->identifier());
        return true;
    }
    public function identity(SessionInterface $session): ?AuthenticatableInterface
    {
        $id = $session->get(self::KEY);
        if (!is_int($id) && !is_string($id)) {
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
