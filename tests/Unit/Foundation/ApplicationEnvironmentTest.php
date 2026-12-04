<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Foundation;

use Careminate\Environment\Contract\RepositoryInterface;
use Careminate\Environment\Repository;
use Careminate\Foundation\Application;
use PHPUnit\Framework\TestCase;

final class ApplicationEnvironmentTest extends TestCase
{
    private function createApplication(): Application
    {
        return new Application(dirname(__DIR__, 4));
    }

    public function testApplicationExposesEnvironment(): void
    {
        $application = $this->createApplication();

        self::assertInstanceOf(
            RepositoryInterface::class,
            $application->environment()
        );
    }

    public function testContainerResolvesConcreteRepository(): void
    {
        $application = $this->createApplication();

        self::assertSame(
            $application->environment(),
            $application->container()->get(
                Repository::class
            )
        );
    }

    public function testContainerResolvesEnvironmentContract(): void
    {
        $application = $this->createApplication();

        self::assertSame(
            $application->environment(),
            $application->container()->get(
                RepositoryInterface::class
            )
        );
    }

    public function testContainerResolvesEnvironmentAlias(): void
    {
        $application = $this->createApplication();

        self::assertSame(
            $application->environment(),
            $application->container()->get('env')
        );
    }

    public function testEnvironmentRepositoryCanBeReplaced(): void
    {
        $application = $this->createApplication();

        $environment = new Repository([
            'APP_NAME' => 'Careminate',
        ]);

        $application->container()->instance(
            Repository::class,
            $environment
        );

        self::assertSame(
            $environment,
            $application->environment()
        );

        self::assertSame(
            'Careminate',
            $application->environment()->get('APP_NAME')
        );
    }

    public function testEnvironmentRepositoriesAreIsolated(): void
    {
        $first = $this->createApplication();
        $second = $this->createApplication();

        self::assertNotSame(
            $first->environment(),
            $second->environment()
        );
    }

    public function testEnvironmentRemainsAvailableAfterBoot(): void
    {
        $application = $this->createApplication();

        $application->container()->instance(
            Repository::class,
            new Repository([
                'APP_NAME' => 'Careminate',
            ])
        );

        $application->boot();

        self::assertTrue(
            $application->isBooted()
        );

        self::assertSame(
            'Careminate',
            $application->environment()->get('APP_NAME')
        );
    }

    public function testConfigurationCanUseEnvironment(): void
    {
        $application = $this->createApplication();

        $environment = new Repository([
            'APP_NAME' => 'Careminate Test',
            'APP_DEBUG' => 'true',
            'APP_PORT' => '9000',
        ]);

        /** @var \Closure(RepositoryInterface): array<string, mixed> $configuration */
        $configuration = require $application->basePath()
            . '/config/app.php';

        $application->config()->set(
            'app',
            $configuration($environment)
        );

        self::assertSame(
            'Careminate Test',
            $application->config()->get('app.name')
        );

        self::assertTrue(
            $application->config()->get('app.debug')
        );

        self::assertSame(
            9000,
            $application->config()->get('app.port')
        );
    }
}
