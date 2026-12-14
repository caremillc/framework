<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Authorization;

use Careminate\Authentication\Contract\AuthenticatableInterface;
use Careminate\Authentication\Exception\AuthenticationException;
use Careminate\Authentication\Identity;
use Careminate\Authorization\Contract\PolicyInterface;
use Careminate\Authorization\Exception\AuthorizationException;
use Careminate\Authorization\Gate;
use Careminate\Authorization\PolicyRegistry;
use Careminate\Authorization\RolePermissionResolver;
use PHPUnit\Framework\TestCase;
use stdClass;

final class GateTest extends TestCase
{
    public function testUnknownAbilityDenied(): void
    {
        self::assertTrue(new Gate(new PolicyRegistry())->denies(new Identity(1), 'unknown'));
    }
    public function testGuestDenied(): void
    {
        self::assertFalse(new Gate(new PolicyRegistry())->allows(null, 'read'));
    }
    public function testExplicitAbility(): void
    {
        $gate = new Gate(new PolicyRegistry());
        $gate->define('read', static fn (AuthenticatableInterface $identity, ?object $resource): bool => $identity->identifier() === 1);
        self::assertTrue($gate->allows(new Identity(1), 'read'));
        self::assertFalse($gate->allows(new Identity(2), 'read'));
    }
    public function testDuplicateAbilityRejected(): void
    {
        $gate = new Gate(new PolicyRegistry());
        $rule = static fn (AuthenticatableInterface $identity, ?object $resource): bool => true;
        $gate->define('read', $rule);
        $this->expectException(\LogicException::class);
        $gate->define('read', $rule);
    }
    public function testGuestAuthorizationThrows(): void
    {
        $this->expectException(AuthenticationException::class);
        new Gate(new PolicyRegistry())->authorize(null, 'read');
    }
    public function testDeniedAuthorizationThrows(): void
    {
        $this->expectException(AuthorizationException::class);
        new Gate(new PolicyRegistry())->authorize(new Identity(1), 'read');
    }
    public function testResourceNeverFallsBackToBroadAbility(): void
    {
        $gate = new Gate(new PolicyRegistry());
        $gate->define('read', static fn (AuthenticatableInterface $identity, ?object $resource): bool => true);
        self::assertFalse($gate->allows(new Identity(1), 'read', new stdClass()));
    }
    public function testResourcePolicy(): void
    {
        $registry = new PolicyRegistry();
        $registry->register(stdClass::class, new class () implements PolicyInterface {
            public function allows(AuthenticatableInterface $identity, string $ability, object $resource): bool
            {
                return $ability === 'read' && $identity->identifier() === 1;
            }
        });
        $gate = new Gate($registry);
        self::assertTrue($gate->allows(new Identity(1), 'read', new stdClass()));
        self::assertFalse($gate->allows(new Identity(2), 'read', new stdClass()));
        self::assertFalse($gate->allows(new Identity(1), 'write', new stdClass()));
    }
    public function testRolePermissionAndExplicitDenial(): void
    {
        $resolver = new RolePermissionResolver(['reader' => ['read']], static fn (AuthenticatableInterface $identity): array => $identity->identifier() === 1 ? ['reader'] : []);
        $gate = new Gate(new PolicyRegistry(), $resolver);
        self::assertTrue($gate->allows(new Identity(1), 'read'));
        self::assertFalse($gate->allows(new Identity(2), 'read'));
        self::assertFalse($gate->allows(new Identity(1), 'write'));
        $gate->define('read', static fn (AuthenticatableInterface $identity, ?object $resource): bool => false);
        self::assertFalse($gate->allows(new Identity(1), 'read'));
    }
    public function testResolverFailurePropagates(): void
    {
        $resolver = new RolePermissionResolver([], static function (AuthenticatableInterface $identity): never {
            throw new \RuntimeException('Unavailable');
        });
        $this->expectException(\RuntimeException::class);
        new Gate(new PolicyRegistry(), $resolver)->allows(new Identity(1), 'read');
    }
    public function testWildcardRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Gate(new PolicyRegistry())->allows(new Identity(1), '*');
    }
}
