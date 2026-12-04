<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Container;

use Careminate\Container\Container;
use Careminate\Container\Exception\ContainerException;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use RuntimeException;
use stdClass;

final class SingletonTest extends TestCase
{
    public function testSingletonIsResolvedLazily(): void
    {
        $container = new Container();
        $calls = 0;

        $container->singleton(
            'service',
            static function (ContainerInterface $container) use (&$calls): stdClass {
                $calls++;

                return new stdClass();
            }
        );

        self::assertTrue($container->has('service'));
        self::assertSame(0, $calls);
    }

    public function testSingletonReturnsSameObject(): void
    {
        $container = new Container();

        $container->singleton(
            'service',
            static fn (ContainerInterface $container): stdClass => new stdClass()
        );

        $first = $container->get('service');
        $second = $container->get('service');

        self::assertInstanceOf(stdClass::class, $first);
        self::assertSame($first, $second);
    }

    public function testSingletonCachesNull(): void
    {
        $container = new Container();
        $calls = 0;

        $container->singleton(
            'service',
            static function (ContainerInterface $container) use (&$calls): null {
                $calls++;

                return null;
            }
        );

        $first = $container->get('service');
        $second = $container->get('service');

        self::assertNull($first);
        self::assertNull($second);
        self::assertSame(1, $calls);
    }

    public function testSingletonCachesFalse(): void
    {
        $container = new Container();
        $calls = 0;

        $container->singleton(
            'service',
            static function (ContainerInterface $container) use (&$calls): bool {
                $calls++;

                return false;
            }
        );

        $first = $container->get('service');
        $second = $container->get('service');

        self::assertFalse($first);
        self::assertFalse($second);
        self::assertSame(1, $calls);
    }

    public function testFailedSingletonCanBeResolvedAgain(): void
    {
        $container = new Container();
        $attempts = 0;

        $container->singleton(
            'service',
            static function (ContainerInterface $container) use (&$attempts): stdClass {
                $attempts++;

                if ($attempts === 1) {
                    throw new RuntimeException('First attempt failed.');
                }

                return new stdClass();
            }
        );

        try {
            $container->get('service');

            self::fail('Expected singleton resolution to fail.');
        } catch (ContainerException $exception) {
            self::assertInstanceOf(
                RuntimeException::class,
                $exception->getPrevious()
            );
        }

        $first = $container->get('service');
        $second = $container->get('service');

        self::assertInstanceOf(stdClass::class, $first);
        self::assertSame($first, $second);
        self::assertSame(2, $attempts);
    }

    public function testTransientBindingReplacesCachedSingleton(): void
    {
        $container = new Container();

        $container->singleton(
            'service',
            static fn (ContainerInterface $container): stdClass => new stdClass()
        );

        $original = $container->get('service');

        $container->bind(
            'service',
            static fn (ContainerInterface $container): stdClass => new stdClass()
        );

        $first = $container->get('service');
        $second = $container->get('service');

        self::assertNotSame($original, $first);
        self::assertNotSame($first, $second);
    }

    public function testInstanceReplacesCachedSingleton(): void
    {
        $container = new Container();

        $container->singleton(
            'service',
            static fn (ContainerInterface $container): stdClass => new stdClass()
        );

        $original = $container->get('service');
        $replacement = new stdClass();

        $container->instance('service', $replacement);

        $resolved = $container->get('service');

        self::assertNotSame($original, $resolved);
        self::assertSame($replacement, $resolved);
    }

    public function testReplacingSingletonClearsCachedValue(): void
    {
        $container = new Container();

        $container->singleton(
            'service',
            static fn (ContainerInterface $container): string => 'original'
        );

        $original = $container->get('service');

        $container->singleton(
            'service',
            static fn (ContainerInterface $container): string => 'replacement'
        );

        $replacement = $container->get('service');

        self::assertSame('original', $original);
        self::assertSame('replacement', $replacement);
    }
}
