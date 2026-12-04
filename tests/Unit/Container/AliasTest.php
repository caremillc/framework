<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Container;

use Careminate\Container\Container;
use Careminate\Container\Exception\CircularAliasException;
use Careminate\Container\Exception\CircularDependencyException;
use Careminate\Container\Exception\EntryNotFoundException;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use stdClass;

final class AliasTest extends TestCase
{
    public function testAliasResolvesRegisteredEntry(): void
    {
        $container = new Container();
        $service = new stdClass();

        $container->instance('service', $service);
        $container->alias('alternative', 'service');

        self::assertTrue($container->has('alternative'));
        self::assertSame(
            $service,
            $container->get('alternative')
        );
    }

    public function testAliasChainsAreResolved(): void
    {
        $container = new Container();
        $service = new stdClass();

        $container->instance('service', $service);

        $container->alias('first', 'service');
        $container->alias('second', 'first');
        $container->alias('third', 'second');

        self::assertTrue($container->has('third'));
        self::assertSame(
            $service,
            $container->get('third')
        );
    }

    public function testForwardAliasBecomesAvailableAfterRegistration(): void
    {
        $container = new Container();

        $container->alias('alternative', 'service');

        $availableBefore = $container->has('alternative');

        $container->bind(
            'service',
            static fn (ContainerInterface $container): string => 'value'
        );

        $availableAfter = $container->has('alternative');

        self::assertFalse($availableBefore);
        self::assertTrue($availableAfter);
        self::assertSame(
            'value',
            $container->get('alternative')
        );
    }

    public function testUnresolvedAliasThrowsNotFoundException(): void
    {
        $container = new Container();

        $container->alias('alternative', 'missing');

        $this->expectException(
            EntryNotFoundException::class
        );

        $this->expectExceptionMessage(
            'Container entry "alternative" is not registered.'
        );

        $container->get('alternative');
    }

    public function testRejectsDirectCircularAlias(): void
    {
        $container = new Container();

        $this->expectException(
            CircularAliasException::class
        );

        $this->expectExceptionMessage(
            'service -> service'
        );

        $container->alias('service', 'service');
    }

    public function testRejectsIndirectCircularAlias(): void
    {
        $container = new Container();

        $container->alias('a', 'b');
        $container->alias('b', 'c');

        $this->expectException(
            CircularAliasException::class
        );

        $this->expectExceptionMessage(
            'c -> a -> b -> c'
        );

        $container->alias('c', 'a');
    }

    public function testInvalidAliasPreservesExistingRegistration(): void
    {
        $container = new Container();
        $service = new stdClass();

        $container->instance('service', $service);
        $container->alias('alternative', 'service');

        try {
            $container->alias('service', 'alternative');

            self::fail('Expected circular alias registration to fail.');
        } catch (CircularAliasException $exception) {
            self::assertStringContainsString(
                'service -> alternative -> service',
                $exception->getMessage()
            );
        }

        self::assertSame(
            $service,
            $container->get('service')
        );
    }

    public function testBindingReplacesAlias(): void
    {
        $container = new Container();

        $container->bind(
            'service',
            static fn (ContainerInterface $container): string => 'original'
        );

        $container->alias('alternative', 'service');

        $container->bind(
            'alternative',
            static fn (ContainerInterface $container): string => 'replacement'
        );

        self::assertSame(
            'original',
            $container->get('service')
        );

        self::assertSame(
            'replacement',
            $container->get('alternative')
        );
    }

    public function testAliasesShareCanonicalSingleton(): void
    {
        $container = new Container();

        $container->singleton(
            'service',
            static fn (ContainerInterface $container): stdClass => new stdClass()
        );

        $container->alias('first', 'service');
        $container->alias('second', 'first');

        $original = $container->get('service');
        $first = $container->get('first');
        $second = $container->get('second');

        self::assertInstanceOf(stdClass::class, $original);
        self::assertSame($original, $first);
        self::assertSame($original, $second);
    }

    public function testAliasCannotHideCircularFactoryDependency(): void
    {
        $container = new Container();

        $container->bind(
            'service',
            static fn (ContainerInterface $container): mixed => $container->get('alternative')
        );

        $container->alias('alternative', 'service');

        $this->expectException(
            CircularDependencyException::class
        );

        $this->expectExceptionMessage(
            'service -> service'
        );

        $container->get('service');
    }
}
