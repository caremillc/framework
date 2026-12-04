<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Foundation;

use Careminate\Foundation\Application;
use Careminate\Foundation\Contract\ServiceProviderInterface;
use Careminate\Foundation\ServiceProvider;
use Careminate\Tests\Fixtures\Foundation\ExampleServiceProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

final class ServiceProviderTest extends TestCase
{
    public function testProviderImplementsContract(): void
    {
        $application = new Application(
            dirname(__DIR__, 3)
        );

        $provider = new ExampleServiceProvider(
            $application
        );

        self::assertInstanceOf(
            ServiceProviderInterface::class,
            $provider
        );
    }

    public function testProviderUsesAbstractBaseClass(): void
    {
        $application = new Application(
            dirname(__DIR__, 3)
        );

        $provider = new ExampleServiceProvider(
            $application
        );

        self::assertInstanceOf(
            ServiceProvider::class,
            $provider
        );
    }

    public function testProviderRetainsOwningApplication(): void
    {
        $application = new Application(
            dirname(__DIR__, 3)
        );

        $provider = new ExampleServiceProvider(
            $application
        );

        self::assertSame(
            $application,
            $provider->getApplication()
        );
    }

    public function testProviderUsesApplicationContainer(): void
    {
        $application = new Application(
            dirname(__DIR__, 3)
        );

        $provider = new ExampleServiceProvider(
            $application
        );

        self::assertSame(
            $application->container(),
            $provider->getContainer()
        );
    }

    public function testProviderDoesNotAutomaticallyRegisterServices(): void
    {
        $application = new Application(
            dirname(__DIR__, 3)
        );

        $provider = new ExampleServiceProvider(
            $application
        );

        self::assertFalse(
            $provider->getContainer()->has('example.service')
        );
    }

    public function testProviderRegistersServices(): void
    {
        $application = new Application(
            dirname(__DIR__, 3)
        );

        $provider = new ExampleServiceProvider(
            $application
        );

        $provider->register();

        self::assertTrue(
            $application->container()->has('example.service')
        );

        self::assertInstanceOf(
            stdClass::class,
            $application->container()->get('example.service')
        );
    }

    public function testProviderRegisteredSingletonRetainsIdentity(): void
    {
        $application = new Application(
            dirname(__DIR__, 3)
        );

        $provider = new ExampleServiceProvider(
            $application
        );

        $provider->register();

        $first = $application->container()->get(
            'example.service'
        );

        $second = $application->container()->get(
            'example.service'
        );

        self::assertSame($first, $second);
    }

    public function testProviderDoesNotAutomaticallyBoot(): void
    {
        $application = new Application(
            dirname(__DIR__, 3)
        );

        $provider = new ExampleServiceProvider(
            $application
        );

        self::assertFalse(
            $provider->isBooted()
        );
    }

    public function testProviderBootMethodCanBeExecuted(): void
    {
        $application = new Application(
            dirname(__DIR__, 3)
        );

        $provider = new ExampleServiceProvider(
            $application
        );

        $provider->register();

        self::assertFalse(
            $provider->isBooted()
        );

        $provider->boot();

        self::assertTrue(
            $provider->isBooted()
        );
    }

    public function testProviderMayUseDefaultBootImplementation(): void
    {
        $application = new Application(
            dirname(__DIR__, 3)
        );

        $provider = new class ($application) extends ServiceProvider {
            public function register(): void
            {
                $this->container()->instance(
                    'default.service',
                    new stdClass()
                );
            }
        };

        $provider->register();
        $provider->boot();

        self::assertTrue(
            $application->container()->has('default.service')
        );
    }

    public function testProviderRegistrationsAreIsolated(): void
    {
        $path = dirname(__DIR__, 3);

        $first = new Application($path);
        $second = new Application($path);

        $provider = new ExampleServiceProvider($first);

        $provider->register();

        self::assertTrue(
            $first->container()->has('example.service')
        );

        self::assertFalse(
            $second->container()->has('example.service')
        );
    }

    public function testProviderBootStateIsIsolated(): void
    {
        $path = dirname(__DIR__, 3);

        $first = new ExampleServiceProvider(
            new Application($path)
        );

        $second = new ExampleServiceProvider(
            new Application($path)
        );

        $first->boot();

        self::assertTrue(
            $first->isBooted()
        );

        self::assertFalse(
            $second->isBooted()
        );
    }
}
