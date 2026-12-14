<?php

declare(strict_types=1);

namespace Careminate\Authorization;

use Careminate\Authentication\Contract\AuthenticatableInterface;
use Careminate\Authorization\Contract\PermissionResolverInterface;
use Closure;

final readonly class RolePermissionResolver implements PermissionResolverInterface
{
    /**
     * @param array<string, list<string>> $permissions
     * @param Closure(AuthenticatableInterface): list<string> $roles
     */
    public function __construct(private array $permissions, private Closure $roles)
    {
        foreach ($permissions as $abilities) {
            foreach ($abilities as $ability) {
                Ability::validate($ability);
            }
        }
    }
    public function allows(AuthenticatableInterface $identity, string $ability): bool
    {
        foreach (($this->roles)($identity) as $role) {
            if (in_array($ability, $this->permissions[$role] ?? [], true)) {
                return true;
            }
        }
        return false;
    }
}
