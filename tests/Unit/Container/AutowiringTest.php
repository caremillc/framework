<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Container;

use Careminate\Container\Container;
use Careminate\Container\Exception\AutowiringException;
use Careminate\Container\Exception\CircularDependencyException;
use Careminate\Container\Exception\EntryNotFoundException;
use Careminate\Tests\Fixtures\Container\CycleA;
use Careminate\Tests\Fixtures\Container\Dependency;
use Careminate\Tests\Fixtures\Container\DependencyContract;
use Careminate\Tests\Fixtures\Container\Service;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use stdClass;

final class AutowiringTest extends TestCase
{
    public function testConstructsClassWithoutConstructor(): void
    {
        $container = new Container();

        $dependency = $container->make(Dependency::class);

        self::assertSame(
            'Careminate',
            $dependency->name()
        );
    }

    public function testAutomaticallyConstructedClassesAreTransient(): void
    {
        $container = new Container();

        $first = $container->make(Dependency::class);
        $second = $container->make(Dependency::class);

        self::assertNotSame($first, $second);
    }

    public function testAutowiringDoesNotRegisterClass(): void
    {
        $container = new Container();

        $before = $container->has(Dependency::class);

        $container->make(Dependency::class);

        $after = $container->has(Dependency::class);

        self::assertFalse($before);
        self::assertFalse($after);
    }

    public function testGetDoesNotAutomaticallyConstructClass(): void
    {
        $container = new Container();

        $this->expectException(
            EntryNotFoundException::class
        );

        $container->get(Dependency::class);
    }

    public function testResolvesRegisteredInstance(): void
    {
        $container = new Container();
        $dependency = new Dependency();

        $container->instance(
            Dependency::class,
            $dependency
        );

        $resolved = $container->make(Dependency::class);

        self::assertSame($dependency, $resolved);
    }

    public function testResolvesRegisteredInterface(): void
    {
        $container = new Container();
        $dependency = new Dependency();

        $container->instance(
            DependencyContract::class,
            $dependency
        );

        $resolved = $container->make(
            DependencyContract::class
        );

        self::assertSame($dependency, $resolved);
    }

    public function testResolvesConstructorDependencies(): void
    {
        $container = new Container();
        $dependency = new Dependency();

        $container->instance(
            DependencyContract::class,
            $dependency
        );

        $service = $container->make(Service::class);

        self::assertSame(
            'Careminate',
            $service->dependency->name()
        );

        self::assertSame(
            $dependency,
            $service->contract
        );

        self::assertNotSame(
            $dependency,
            $service->dependency
        );
    }

    public function testHonorsSingletonLifetime(): void
    {
        $container = new Container();

        $container->singleton(
            Dependency::class,
            static fn (): Dependency => new Dependency()
        );

        $first = $container->make(Dependency::class);
        $second = $container->make(Dependency::class);

        self::assertSame($first, $second);
    }

    public function testResolvesInterfaceThroughAlias(): void
    {
        $container = new Container();

        $container->singleton(
            Dependency::class,
            static fn (): Dependency => new Dependency()
        );

        $container->alias(
            DependencyContract::class,
            Dependency::class
        );

        $service = $container->make(Service::class);

        self::assertSame(
            $service->dependency,
            $service->contract
        );
    }

    public function testRejectsUnregisteredInterface(): void
    {
        $container = new Container();

        $this->expectException(
            AutowiringException::class
        );

        $this->expectExceptionMessage(
            'is not instantiable'
        );

        $container->make(DependencyContract::class);
    }

    public function testRejectsIncompatibleRegistration(): void
    {
        $container = new Container();

        $container->instance(
            DependencyContract::class,
            new stdClass()
        );

        $this->expectException(
            AutowiringException::class
        );

        $this->expectExceptionMessage(
            'must resolve to an instance'
        );

        $container->make(DependencyContract::class);
    }

    public function testDetectsCircularConstructorDependencies(): void
    {
        $container = new Container();

        $this->expectException(
            CircularDependencyException::class
        );

        $this->expectExceptionMessage(
            CycleA::class . ' -> '
            . \Careminate\Tests\Fixtures\Container\CycleB::class
            . ' -> ' . CycleA::class
        );

        $container->make(CycleA::class);
    }

    public function testResolutionStateIsClearedAfterConstructorCycle(): void
    {
        $container = new Container();

        try {
            $container->make(CycleA::class);

            self::fail('Expected circular dependency exception.');
        } catch (CircularDependencyException $exception) {
            self::assertStringContainsString(
                CycleA::class,
                $exception->getMessage()
            );
        }

        $dependency = new Dependency();

        $container->instance(
            DependencyContract::class,
            $dependency
        );

        $service = $container->make(Service::class);

        self::assertSame(
            $dependency,
            $service->contract
        );
    }

    public function testCanRetryAfterDependencyFactoryFailure(): void
    {
        $container = new Container();
        $attempts = 0;

        $container->singleton(
            DependencyContract::class,
            static function () use (&$attempts): Dependency {
                $attempts++;

                if ($attempts === 1) {
                    throw new RuntimeException('Dependency failed.');
                }

                return new Dependency();
            }
        );

        try {
            $container->make(Service::class);

            self::fail('Expected dependency resolution failure.');
        } catch (
            \Careminate\Container\Exception\ContainerException $exception
        ) {
            self::assertInstanceOf(
                RuntimeException::class,
                $exception->getPrevious()
            );
        }

        $service = $container->make(Service::class);

        self::assertSame(
            'Careminate',
            $service->contract->name()
        );

        self::assertSame(2, $attempts);
    }

    public function testDetectsCircularFactoryAndConstructorDependencies(): void
    {
        $container = new Container();

        $container->bind(
            DependencyContract::class,
            static fn (): Service => $container->make(Service::class)
        );

        $this->expectException(
            CircularDependencyException::class
        );

        $container->make(Service::class);
    }

    public function testRejectsRequiredScalarConstructorParameter(): void
    {
        $container = new Container();

        $example = new class ('value') {
            public function __construct(
                public readonly string $value
            ) {
            }
        };

        $this->expectException(
            AutowiringException::class
        );

        $this->expectExceptionMessage(
            'Cannot automatically resolve constructor parameter "$value"'
        );

        $container->make($example::class);
    }
}
