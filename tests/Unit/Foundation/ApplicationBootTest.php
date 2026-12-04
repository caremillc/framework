<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Foundation;

use Careminate\Foundation\Application;
use Careminate\Foundation\ApplicationState;
use Careminate\Foundation\Exception\ApplicationBootException;
use Careminate\Foundation\Exception\ServiceProviderException;
use Careminate\Foundation\ServiceProvider;
use Careminate\Tests\Fixtures\Foundation\AnotherServiceProvider;
use Careminate\Tests\Fixtures\Foundation\BootTrackingServiceProvider;
use Careminate\Tests\Fixtures\Foundation\ExampleServiceProvider;
use Careminate\Tests\Fixtures\Foundation\FailingBootServiceProvider;
use Careminate\Tests\Fixtures\Foundation\RecursiveBootServiceProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ApplicationBootTest extends TestCase
{
    private function createApplication(): Application
    {
        return new Application(dirname(__DIR__, 3));
    }

    public function testApplicationInitiallyIsNotBooted(): void
    {
        $application = $this->createApplication();

        self::assertFalse($application->isBooted());

        self::assertSame(
            ApplicationState::REGISTERING,
            $application->state()
        );
    }

    public function testApplicationCanBootWithoutProviders(): void
    {
        $application = $this->createApplication();

        $application->boot();

        self::assertTrue($application->isBooted());

        self::assertSame(
            ApplicationState::BOOTED,
            $application->state()
        );
    }

    public function testApplicationBootsRegisteredProviders(): void
    {
        $application = $this->createApplication();

        $provider = $application->register(
            ExampleServiceProvider::class
        );

        self::assertFalse($provider->isBooted());

        $application->boot();

        self::assertTrue($provider->isBooted());
        self::assertTrue($application->isBooted());
    }

    public function testProvidersBootInRegistrationOrder(): void
    {
        $application = $this->createApplication();

        $application->register(
            ExampleServiceProvider::class
        );

        $tracking = $application->register(
            BootTrackingServiceProvider::class
        );

        $application->boot();

        self::assertTrue(
            $tracking->previousProviderBooted()
        );
    }

    public function testProvidersAreNotBootedAheadOfTheirOrder(): void
    {
        $application = $this->createApplication();

        $tracking = $application->register(
            BootTrackingServiceProvider::class
        );

        $application->register(
            ExampleServiceProvider::class
        );

        $application->boot();

        self::assertFalse(
            $tracking->previousProviderBooted()
        );
    }

    public function testApplicationBootIsIdempotent(): void
    {
        $application = $this->createApplication();

        $provider = $application->register(
            BootTrackingServiceProvider::class
        );

        $application->boot();
        $application->boot();
        $application->boot();

        self::assertSame(1, $provider->bootCount());

        self::assertTrue($application->isBooted());
    }

    public function testBootFailurePreservesOriginalException(): void
    {
        $application = $this->createApplication();

        $application->register(
            FailingBootServiceProvider::class
        );

        try {
            $application->boot();

            self::fail('Expected application boot exception.');
        } catch (ApplicationBootException $exception) {
            self::assertInstanceOf(
                RuntimeException::class,
                $exception->getPrevious()
            );

            self::assertStringContainsString(
                FailingBootServiceProvider::class,
                $exception->getMessage()
            );
        }
    }

    public function testFailedApplicationIsNotBooted(): void
    {
        $application = $this->createApplication();

        $application->register(
            FailingBootServiceProvider::class
        );

        try {
            $application->boot();

            self::fail('Expected application boot exception.');
        } catch (ApplicationBootException) {
            self::assertFalse($application->isBooted());

            self::assertSame(
                ApplicationState::FAILED,
                $application->state()
            );
        }
    }

    public function testFailedApplicationCannotBootAgain(): void
    {
        $application = $this->createApplication();

        $application->register(
            FailingBootServiceProvider::class
        );

        try {
            $application->boot();

            self::fail('Expected application boot exception.');
        } catch (ApplicationBootException) {
            self::assertFalse($application->isBooted());
        }

        $this->expectException(
            ApplicationBootException::class
        );

        $this->expectExceptionMessage(
            'previously failed to boot'
        );

        $application->boot();
    }

    public function testBootStopsAfterProviderFailure(): void
    {
        $application = $this->createApplication();

        $first = $application->register(
            BootTrackingServiceProvider::class
        );

        $application->register(
            FailingBootServiceProvider::class
        );

        $last = $application->register(
            ExampleServiceProvider::class
        );

        try {
            $application->boot();

            self::fail('Expected application boot exception.');
        } catch (ApplicationBootException) {
            self::assertSame(1, $first->bootCount());

            self::assertFalse($last->isBooted());

            self::assertSame(
                ApplicationState::FAILED,
                $application->state()
            );
        }
    }

    public function testRecursiveBootIsRejected(): void
    {
        $application = $this->createApplication();

        $application->register(
            RecursiveBootServiceProvider::class
        );

        try {
            $application->boot();

            self::fail('Expected recursive boot exception.');
        } catch (ApplicationBootException $exception) {
            $previous = $exception->getPrevious();

            self::assertInstanceOf(
                ApplicationBootException::class,
                $previous
            );

            self::assertStringContainsString(
                'Recursive application boot detected',
                $previous->getMessage()
            );

            self::assertSame(
                ApplicationState::FAILED,
                $application->state()
            );
        }
    }

    public function testCannotRegisterNewProviderAfterBoot(): void
    {
        $application = $this->createApplication();

        $application->boot();

        $this->expectException(
            ServiceProviderException::class
        );

        $application->register(
            ExampleServiceProvider::class
        );
    }

    public function testExistingProviderRemainsAvailableAfterBoot(): void
    {
        $application = $this->createApplication();

        $first = $application->register(
            ExampleServiceProvider::class
        );

        $application->boot();

        $second = $application->register(
            ExampleServiceProvider::class
        );

        self::assertSame($first, $second);

        self::assertCount(1, $application->providers());
    }

    public function testCannotRegisterNewProviderDuringBoot(): void
    {
        $application = $this->createApplication();

        $provider = new class ($application) extends ServiceProvider {
            public function register(): void
            {
            }

            public function boot(): void
            {
                $this->application()->register(
                    AnotherServiceProvider::class
                );
            }
        };

        $application->container()->instance(
            $provider::class,
            $provider
        );

        $application->register($provider::class);

        try {
            $application->boot();

            self::fail('Expected application boot exception.');
        } catch (ApplicationBootException $exception) {
            self::assertInstanceOf(
                ServiceProviderException::class,
                $exception->getPrevious()
            );

            self::assertFalse(
                $application->hasProvider(
                    AnotherServiceProvider::class
                )
            );
        }
    }

    public function testCannotBootDuringProviderRegistration(): void
    {
        $application = $this->createApplication();

        $provider = new class ($application) extends ServiceProvider {
            public function register(): void
            {
                $this->application()->boot();
            }
        };

        $application->container()->instance(
            $provider::class,
            $provider
        );

        try {
            $application->register($provider::class);

            self::fail('Expected service provider exception.');
        } catch (ServiceProviderException $exception) {
            self::assertInstanceOf(
                ApplicationBootException::class,
                $exception->getPrevious()
            );

            self::assertSame(
                ApplicationState::REGISTERING,
                $application->state()
            );

            self::assertSame(
                [],
                $application->providers()
            );
        }
    }

    public function testCannotRegisterNewProviderAfterFailedBoot(): void
    {
        $application = $this->createApplication();

        $application->register(
            FailingBootServiceProvider::class
        );

        try {
            $application->boot();

            self::fail('Expected application boot exception.');
        } catch (ApplicationBootException) {
            self::assertSame(
                ApplicationState::FAILED,
                $application->state()
            );
        }

        $this->expectException(
            ServiceProviderException::class
        );

        $application->register(
            AnotherServiceProvider::class
        );
    }

    public function testApplicationBootStatesAreIsolated(): void
    {
        $first = $this->createApplication();
        $second = $this->createApplication();

        $first->boot();

        self::assertTrue($first->isBooted());
        self::assertFalse($second->isBooted());

        self::assertSame(
            ApplicationState::REGISTERING,
            $second->state()
        );
    }
}
