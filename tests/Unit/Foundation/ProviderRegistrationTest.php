<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Foundation;

use Careminate\Foundation\Application;
use Careminate\Foundation\Exception\ServiceProviderException;
use Careminate\Tests\Fixtures\Foundation\AnotherServiceProvider;
use Careminate\Tests\Fixtures\Foundation\ExampleServiceProvider;
use Careminate\Tests\Fixtures\Foundation\FailingServiceProvider;
use Careminate\Tests\Fixtures\Foundation\RecursiveServiceProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ProviderRegistrationTest extends TestCase
{
    private function createApplication(): Application
    {
        return new Application(dirname(__DIR__, 3));
    }

    public function testApplicationInitiallyHasNoProviders(): void
    {
        $application = $this->createApplication();

        self::assertSame([], $application->providers());
    }

    public function testRegistersServiceProvider(): void
    {
        $application = $this->createApplication();

        $provider = $application->register(
            ExampleServiceProvider::class
        );

        self::assertInstanceOf(
            ExampleServiceProvider::class,
            $provider
        );

        self::assertTrue(
            $application->hasProvider(
                ExampleServiceProvider::class
            )
        );
    }

    public function testRegistrationExecutesProviderRegister(): void
    {
        $application = $this->createApplication();

        $application->register(
            ExampleServiceProvider::class
        );

        self::assertTrue(
            $application->container()->has(
                'example.service'
            )
        );
    }

    public function testRegistrationDoesNotBootProvider(): void
    {
        $application = $this->createApplication();

        $provider = $application->register(
            ExampleServiceProvider::class
        );

        self::assertFalse($provider->isBooted());
    }

    public function testDuplicateRegistrationReturnsSameProvider(): void
    {
        $application = $this->createApplication();

        $first = $application->register(
            ExampleServiceProvider::class
        );

        $second = $application->register(
            ExampleServiceProvider::class
        );

        self::assertSame($first, $second);

        self::assertCount(
            1,
            $application->providers()
        );
    }

    public function testDuplicateRegistrationPreservesSingleton(): void
    {
        $application = $this->createApplication();

        $application->register(
            ExampleServiceProvider::class
        );

        $first = $application->container()->get(
            'example.service'
        );

        $application->register(
            ExampleServiceProvider::class
        );

        $second = $application->container()->get(
            'example.service'
        );

        self::assertSame($first, $second);
    }

    public function testProvidersPreserveRegistrationOrder(): void
    {
        $application = $this->createApplication();

        $first = $application->register(
            ExampleServiceProvider::class
        );

        $second = $application->register(
            AnotherServiceProvider::class
        );

        self::assertSame(
            [$first, $second],
            $application->providers()
        );
    }

    public function testUnregisteredProviderIsUnavailable(): void
    {
        $application = $this->createApplication();

        self::assertFalse(
            $application->hasProvider(
                ExampleServiceProvider::class
            )
        );
    }

    public function testProviderRegistriesAreIsolated(): void
    {
        $first = $this->createApplication();
        $second = $this->createApplication();

        $first->register(
            ExampleServiceProvider::class
        );

        self::assertTrue(
            $first->hasProvider(
                ExampleServiceProvider::class
            )
        );

        self::assertFalse(
            $second->hasProvider(
                ExampleServiceProvider::class
            )
        );
    }

    public function testProvidersAreIsolatedBetweenApplications(): void
    {
        $first = $this->createApplication();
        $second = $this->createApplication();

        $firstProvider = $first->register(
            ExampleServiceProvider::class
        );

        $secondProvider = $second->register(
            ExampleServiceProvider::class
        );

        self::assertNotSame(
            $firstProvider,
            $secondProvider
        );
    }

    public function testFailedRegistrationPreservesOriginalException(): void
    {
        $application = $this->createApplication();

        try {
            $application->register(
                FailingServiceProvider::class
            );

            self::fail(
                'Expected service provider exception.'
            );
        } catch (ServiceProviderException $exception) {
            self::assertInstanceOf(
                RuntimeException::class,
                $exception->getPrevious()
            );

            self::assertStringContainsString(
                FailingServiceProvider::class,
                $exception->getMessage()
            );
        }
    }

    public function testFailedProviderIsNotRegistered(): void
    {
        $application = $this->createApplication();

        try {
            $application->register(
                FailingServiceProvider::class
            );

            self::fail(
                'Expected service provider exception.'
            );
        } catch (ServiceProviderException) {
            self::assertFalse(
                $application->hasProvider(
                    FailingServiceProvider::class
                )
            );

            self::assertSame(
                [],
                $application->providers()
            );
        }
    }

    public function testRegistrationCanContinueAfterFailure(): void
    {
        $application = $this->createApplication();

        try {
            $application->register(
                FailingServiceProvider::class
            );

            self::fail(
                'Expected service provider exception.'
            );
        } catch (ServiceProviderException) {
            $provider = $application->register(
                ExampleServiceProvider::class
            );

            self::assertInstanceOf(
                ExampleServiceProvider::class,
                $provider
            );
        }
    }

    public function testDetectsRecursiveProviderRegistration(): void
    {
        $application = $this->createApplication();

        $this->expectException(
            ServiceProviderException::class
        );

        $this->expectExceptionMessage(
            'Circular service provider registration detected'
        );

        $application->register(
            RecursiveServiceProvider::class
        );
    }

    public function testRecursiveRegistrationClearsState(): void
    {
        $application = $this->createApplication();

        try {
            $application->register(
                RecursiveServiceProvider::class
            );

            self::fail(
                'Expected circular registration exception.'
            );
        } catch (ServiceProviderException) {
            self::assertFalse(
                $application->hasProvider(
                    RecursiveServiceProvider::class
                )
            );

            $application->register(
                ExampleServiceProvider::class
            );

            self::assertCount(
                1,
                $application->providers()
            );
        }
    }


    public function testRejectsNonexistentProviderClass(): void
    {
        $application = $this->createApplication();

        $this->expectException(
            ServiceProviderException::class
        );

        $this->expectExceptionMessage(
            'must implement'
        );

        $application->register(
            'NonexistentServiceProvider'
        );
    }

    public function testRejectsClassWithoutProviderContract(): void
    {
        $application = $this->createApplication();

        $this->expectException(
            ServiceProviderException::class
        );

        $this->expectExceptionMessage(
            'must implement'
        );

        $application->register(
            \stdClass::class
        );
    }

    public function testRejectsEmptyProviderClass(): void
    {
        $application = $this->createApplication();

        $this->expectException(
            ServiceProviderException::class
        );

        $application->register('');
    }
}
