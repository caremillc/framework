<?php

declare(strict_types=1);

namespace Careminate\Authorization;

use Careminate\Authentication\Contract\AuthenticatableInterface;
use Careminate\Authentication\Exception\AuthenticationException;
use Careminate\Authorization\Contract\GateInterface;
use Careminate\Authorization\Contract\PermissionResolverInterface;
use Careminate\Authorization\Exception\AuthorizationException;
use Closure;

final class Gate implements GateInterface
{
    /** @var array<string, Closure(AuthenticatableInterface, ?object): bool> */
    private array $abilities = [];
    public function __construct(private readonly PolicyRegistry $policies, private readonly ?PermissionResolverInterface $permissions = null)
    {
    }
    /** @param Closure(AuthenticatableInterface, ?object): bool $callback */
    public function define(string $ability, Closure $callback): void
    {
        Ability::validate($ability);
        if (isset($this->abilities[$ability])) {
            throw new \LogicException('Duplicate authorization ability.');
        }
        $this->abilities[$ability] = $callback;
    }
    public function inspect(?AuthenticatableInterface $identity, string $ability, ?object $resource = null): AccessDecision
    {
        Ability::validate($ability);
        if ($identity === null) {
            return AccessDecision::deny();
        }
        // Resource checks never fall back to a broad permission or ability.
        if ($resource !== null) {
            $allowed = $this->policies->resolve($resource)?->allows($identity, $ability, $resource) ?? false;
        } elseif (isset($this->abilities[$ability])) {
            $allowed = ($this->abilities[$ability])($identity, null);
        } else {
            $allowed = $this->permissions?->allows($identity, $ability) ?? false;
        }
        return $allowed ? AccessDecision::allow() : AccessDecision::deny();
    }
    public function allows(?AuthenticatableInterface $identity, string $ability, ?object $resource = null): bool
    {
        return $this->inspect($identity, $ability, $resource)->allowed();
    }
    public function denies(?AuthenticatableInterface $identity, string $ability, ?object $resource = null): bool
    {
        return !$this->allows($identity, $ability, $resource);
    }
    public function authorize(?AuthenticatableInterface $identity, string $ability, ?object $resource = null): void
    {
        if ($identity === null) {
            throw new AuthenticationException();
        }
        if ($this->denies($identity, $ability, $resource)) {
            throw new AuthorizationException();
        }
    }
}
