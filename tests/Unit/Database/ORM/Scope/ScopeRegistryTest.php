<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\ORM\Scope;

use Careminate\Database\ORM\Scope\ScopeException;
use Careminate\Database\ORM\Scope\ScopeRegistry;
use Careminate\Database\ORM\SoftDelete\SoftDeleteScope;
use Careminate\Tests\Fixtures\Database\ORM\User;
use PHPUnit\Framework\TestCase;

final class ScopeRegistryTest extends TestCase
{
    public function testRegistersLocalScope(): void
    {
        $registry = new ScopeRegistry();

        $scope = new SoftDeleteScope();

        $registry->register(
            User::class,
            'example',
            $scope
        );

        self::assertSame(
            $scope,
            $registry->local(
                User::class,
                'example'
            )
        );
    }

    public function testRegistersGlobalScope(): void
    {
        $registry = new ScopeRegistry();

        $scope = new SoftDeleteScope();

        $registry->register(
            User::class,
            'example',
            $scope,
            global: true
        );

        self::assertSame(
            ['example' => $scope],
            $registry->globals(User::class)
        );
    }

    public function testRejectsDuplicateLocalScope(): void
    {
        $registry = new ScopeRegistry();

        $registry->register(
            User::class,
            'example',
            new SoftDeleteScope()
        );

        $this->expectException(ScopeException::class);

        $registry->register(
            User::class,
            'example',
            new SoftDeleteScope()
        );
    }

    public function testRejectsUnknownLocalScope(): void
    {
        $registry = new ScopeRegistry();

        $this->expectException(ScopeException::class);

        $registry->local(User::class, 'missing');
    }

    public function testReturnsEmptyGlobalScopes(): void
    {
        self::assertSame(
            [],
            new ScopeRegistry()->globals(User::class)
        );
    }
}
