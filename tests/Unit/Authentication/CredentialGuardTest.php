<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Authentication;

use Careminate\Authentication\AuthenticationManager;
use Careminate\Authentication\Contract\UserProviderInterface;
use Careminate\Authentication\CredentialGuard;
use Careminate\Authentication\CredentialRecord;
use Careminate\Authentication\Hashing\PasswordHasher;
use Careminate\Authentication\Identity;
use PHPUnit\Framework\TestCase;

final class CredentialGuardTest extends TestCase
{
    public function testAuthenticatesWithoutRetainingIdentity(): void
    {
        $hasher = new PasswordHasher();
        $provider = $this->createStub(UserProviderInterface::class);
        $provider->method('retrieveByLogin')->willReturn(new CredentialRecord(new Identity(42), $hasher->hash('example password')));
        $guard = new CredentialGuard($provider, $hasher);
        self::assertSame(42, $guard->authenticate('test', 'example password')?->identifier());
        self::assertNull($guard->authenticate('test', 'wrong'));
    }
    public function testRejectsUnknownUser(): void
    {
        $provider = $this->createStub(UserProviderInterface::class);
        $provider->method('retrieveByLogin')->willReturn(null);
        $guard = new CredentialGuard($provider, new PasswordHasher());
        self::assertNull($guard->authenticate('missing', 'example password'));
    }
    public function testRegistersNamedGuard(): void
    {
        $manager = new AuthenticationManager();
        $guard = $this->createStub(\Careminate\Authentication\Contract\GuardInterface::class);
        $manager->register('default', $guard);
        self::assertSame($guard, $manager->guard());
        $this->expectException(\InvalidArgumentException::class);
        $manager->register('default', $guard);
    }
}
