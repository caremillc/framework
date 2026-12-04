<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Foundation;

use Careminate\Config\Contract\RepositoryInterface;
use Careminate\Config\Repository;
use Careminate\Foundation\Application;
use PHPUnit\Framework\TestCase;

final class ApplicationConfigTest extends TestCase
{
    private function createApplication(): Application
    {
        return new Application(dirname(__DIR__, 3));
    }

    public function testApplicationExposesConfigurationRepository(): void
    {
        $application = $this->createApplication();

        self::assertInstanceOf(
            RepositoryInterface::class,
            $application->config()
        );
    }

    public function testApplicationConfigurationIsInitiallyEmpty(): void
    {
        $application = $this->createApplication();

        self::assertSame(
            [],
            $application->config()->all()
        );
    }

    public function testContainerResolvesConcreteRepository(): void
    {
        $application = $this->createApplication();

        self::assertTrue(
            $application->container()->has(
                Repository::class
            )
        );

        self::assertSame(
            $application->config(),
            $application->container()->get(
                Repository::class
            )
        );
    }

    public function testContainerResolvesRepositoryContract(): void
    {
        $application = $this->createApplication();

        self::assertTrue(
            $application->container()->has(
                RepositoryInterface::class
            )
        );

        self::assertSame(
            $application->config(),
            $application->container()->get(
                RepositoryInterface::class
            )
        );
    }

    public function testContainerResolvesConfigurationAlias(): void
    {
        $application = $this->createApplication();

        self::assertTrue(
            $application->container()->has('config')
        );

        self::assertSame(
            $application->config(),
            $application->container()->get('config')
        );
    }

    public function testApplicationRetainsConfigurationIdentity(): void
    {
        $application = $this->createApplication();

        self::assertSame(
            $application->config(),
            $application->config()
        );
    }

    public function testConfigurationIsAvailableThroughAutowiring(): void
    {
        $application = $this->createApplication();

        self::assertSame(
            $application->config(),
            $application->container()->make(
                RepositoryInterface::class
            )
        );
    }

    public function testConfigurationCanBeModified(): void
    {
        $application = $this->createApplication();

        $application->config()->set(
            'app.name',
            'Careminate'
        );

        self::assertSame(
            'Careminate',
            $application->config()->get('app.name')
        );
    }

    public function testApplicationsHaveIndependentRepositories(): void
    {
        $first = $this->createApplication();
        $second = $this->createApplication();

        self::assertNotSame(
            $first->config(),
            $second->config()
        );
    }

    public function testApplicationConfigurationValuesAreIsolated(): void
    {
        $first = $this->createApplication();
        $second = $this->createApplication();

        $first->config()->set(
            'app.name',
            'Careminate'
        );

        self::assertTrue(
            $first->config()->has('app.name')
        );

        self::assertFalse(
            $second->config()->has('app.name')
        );
    }

    public function testConfigurationSurvivesApplicationBoot(): void
    {
        $application = $this->createApplication();

        $application->config()->set(
            'app.name',
            'Careminate'
        );

        $application->boot();

        self::assertTrue(
            $application->isBooted()
        );

        self::assertSame(
            'Careminate',
            $application->config()->get('app.name')
        );
    }
}
