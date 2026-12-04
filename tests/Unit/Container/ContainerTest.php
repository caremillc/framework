<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Container;

use Careminate\Container\Container;
use Careminate\Container\Exception\CircularDependencyException;
use Careminate\Container\Exception\ContainerException;
use Careminate\Container\Exception\EntryNotFoundException;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use RuntimeException;
use stdClass;

final class ContainerTest extends TestCase
{
    public function testImplementsPsrContainerInterface(): void
    {
        self::assertInstanceOf(
            ContainerInterface::class,
            new Container()
        );
    }

    public function testResolvesRegisteredFactory(): void
    {
        $container = new Container();

        $container->bind(
            'service',
            static fn (ContainerInterface $container): string => 'value'
        );

        self::assertTrue($container->has('service'));
        self::assertSame('value', $container->get('service'));
    }

    public function testResolvesRegisteredInstance(): void
    {
        $container = new Container();
        $service = new stdClass();

        $container->instance('service', $service);

        $first = $container->get('service');
        $second = $container->get('service');

        self::assertTrue($container->has('service'));
        self::assertSame($service, $first);
        self::assertSame($service, $second);
    }


    public function testFactoriesAreTransient(): void
    {
        $container = new Container();

        $container->bind(
            'service',
            static fn (ContainerInterface $container): stdClass => new stdClass()
        );

        self::assertNotSame(
            $container->get('service'),
            $container->get('service')
        );
    }

    public function testHasDoesNotExecuteFactory(): void
    {
        $container = new Container();
        $calls = 0;

        $container->bind(
            'service',
            static function (ContainerInterface $container) use (&$calls): string {
                $calls++;

                return 'value';
            }
        );

        self::assertTrue($container->has('service'));
        self::assertSame(0, $calls);
    }

    public function testUnknownEntryIsNotRegistered(): void
    {
        $container = new Container();

        self::assertFalse($container->has('missing'));
    }

    public function testUnknownEntryThrowsNotFoundException(): void
    {
        $container = new Container();

        $this->expectException(
            EntryNotFoundException::class
        );

        $this->expectExceptionMessage(
            'Container entry "missing" is not registered.'
        );

        $container->get('missing');
    }

    public function testExceptionContracts(): void
    {
        self::assertInstanceOf(
            ContainerExceptionInterface::class,
            new ContainerException()
        );

        self::assertInstanceOf(
            NotFoundExceptionInterface::class,
            new EntryNotFoundException()
        );
    }

    public function testFactoriesCanResolveDependencies(): void
    {
        $container = new Container();
        $dependency = new stdClass();

        $container->instance('dependency', $dependency);

        $container->bind(
            'service',
            static fn (ContainerInterface $container): mixed => $container->get('dependency')
        );

        self::assertSame(
            $dependency,
            $container->get('service')
        );
    }

    public function testFactoryMayReturnNull(): void
    {
        $container = new Container();

        $container->bind(
            'nullable',
            static fn (ContainerInterface $container): null => null
        );

        self::assertTrue($container->has('nullable'));
        self::assertNull($container->get('nullable'));
    }

    public function testInstanceReplacesExistingFactory(): void
    {
        $container = new Container();

        $container->bind(
            'service',
            static fn (ContainerInterface $container): stdClass => new stdClass()
        );

        $instance = new stdClass();

        $container->instance('service', $instance);

        self::assertSame(
            $instance,
            $container->get('service')
        );
    }

    public function testFactoryReplacesExistingInstance(): void
    {
        $container = new Container();

        $container->instance('service', new stdClass());

        $container->bind(
            'service',
            static fn (ContainerInterface $container): string => 'replacement'
        );

        self::assertSame(
            'replacement',
            $container->get('service')
        );
    }

    public function testFactoryFailurePreservesOriginalException(): void
    {
        $container = new Container();

        $failure = new RuntimeException('Factory failure.');

        $container->bind(
            'service',
            static function (ContainerInterface $container) use ($failure): never {
                throw $failure;
            }
        );

        try {
            $container->get('service');

            self::fail('Expected a container resolution exception.');
        } catch (ContainerException $exception) {
            self::assertSame(
                $failure,
                $exception->getPrevious()
            );
        }
    }

    public function testMissingDependencyIsAResolutionFailure(): void
    {
        $container = new Container();

        $container->bind(
            'service',
            static fn (ContainerInterface $container): mixed => $container->get('missing')
        );

        try {
            $container->get('service');

            self::fail('Expected a container resolution exception.');
        } catch (ContainerException $exception) {
            self::assertSame(
                ContainerException::class,
                $exception::class
            );

            self::assertInstanceOf(
                EntryNotFoundException::class,
                $exception->getPrevious()
            );
        }
    }

    public function testDetectsDirectCircularDependency(): void
    {
        $container = new Container();

        $container->bind(
            'service',
            static fn (ContainerInterface $container): mixed => $container->get('service')
        );

        $this->expectException(
            CircularDependencyException::class
        );

        $this->expectExceptionMessage(
            'service -> service'
        );

        $container->get('service');
    }

    public function testDetectsIndirectCircularDependency(): void
    {
        $container = new Container();

        $container->bind(
            'a',
            static fn (ContainerInterface $container): mixed => $container->get('b')
        );

        $container->bind(
            'b',
            static fn (ContainerInterface $container): mixed => $container->get('a')
        );

        $this->expectException(
            CircularDependencyException::class
        );

        $this->expectExceptionMessage(
            'a -> b -> a'
        );

        $container->get('a');
    }

    public function testResolutionStateIsClearedAfterFailure(): void
    {
        $container = new Container();
        $attempts = 0;

        $container->bind(
            'service',
            static function (ContainerInterface $container) use (&$attempts): string {
                $attempts++;

                if ($attempts === 1) {
                    throw new RuntimeException('First attempt failed.');
                }

                return 'recovered';
            }
        );

        try {
            $container->get('service');

            self::fail('Expected the first attempt to fail.');
        } catch (ContainerException $exception) {
            self::assertInstanceOf(
                RuntimeException::class,
                $exception->getPrevious()
            );
        }

        self::assertSame(
            'recovered',
            $container->get('service')
        );
    }

    public function testRejectsEmptyFactoryIdentifier(): void
    {
        $container = new Container();

        $this->expectException(
            ContainerException::class
        );

        $container->bind(
            '',
            static fn (ContainerInterface $container): stdClass => new stdClass()
        );
    }

    public function testRejectsEmptyInstanceIdentifier(): void
    {
        $container = new Container();

        $this->expectException(
            ContainerException::class
        );

        $container->instance('', new stdClass());
    }

    public function testRegistrationDuringResolutionIsRejected(): void
    {
        $container = new Container();

        $container->bind(
            'service',
            static function (ContainerInterface $services) use ($container): stdClass {
                $container->instance('new-entry', new stdClass());

                return new stdClass();
            }
        );

        try {
            $container->get('service');

            self::fail('Expected registration to be rejected.');
        } catch (ContainerException $exception) {
            self::assertInstanceOf(
                ContainerException::class,
                $exception->getPrevious()
            );
        }

        self::assertFalse($container->has('new-entry'));
    }
}
