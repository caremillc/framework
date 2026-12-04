<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Foundation;

use Careminate\Container\Container;
use Careminate\Foundation\Application;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use stdClass;

final class ApplicationTest extends TestCase
{
    public function testApplicationStoresBasePath(): void
    {
        $path = dirname(__DIR__, 3);

        $application = new Application($path);

        self::assertSame(
            realpath($path),
            $application->basePath()
        );
    }

    public function testApplicationNormalizesBasePath(): void
    {
        $path = dirname(__DIR__, 3);

        $application = new Application(
            $path . DIRECTORY_SEPARATOR . '.'
        );

        self::assertSame(
            realpath($path),
            $application->basePath()
        );
    }

    public function testApplicationRejectsNonexistentPath(): void
    {
        $path = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'careminate-'
            . bin2hex(random_bytes(16));

        $this->expectException(
            InvalidArgumentException::class
        );

        new Application($path);
    }

    public function testApplicationRejectsFileAsBasePath(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        new Application(__FILE__);
    }

    public function testApplicationCreatesContainer(): void
    {
        $application = new Application(
            dirname(__DIR__, 3)
        );

        self::assertInstanceOf(
            Container::class,
            $application->container()
        );
    }

    public function testApplicationReturnsSameContainer(): void
    {
        $application = new Application(
            dirname(__DIR__, 3)
        );

        self::assertSame(
            $application->container(),
            $application->container()
        );
    }

    public function testContainerResolvesApplicationInstance(): void
    {
        $application = new Application(
            dirname(__DIR__, 3)
        );

        $container = $application->container();

        self::assertTrue(
            $container->has(Application::class)
        );

        self::assertSame(
            $application,
            $container->get(Application::class)
        );
    }

    public function testContainerResolvesItsOwnInstance(): void
    {
        $application = new Application(
            dirname(__DIR__, 3)
        );

        $container = $application->container();

        self::assertTrue(
            $container->has(Container::class)
        );

        self::assertSame(
            $container,
            $container->get(Container::class)
        );
    }

    public function testContainerResolvesPsrContainerInterface(): void
    {
        $application = new Application(
            dirname(__DIR__, 3)
        );

        $container = $application->container();

        self::assertTrue(
            $container->has(ContainerInterface::class)
        );

        self::assertSame(
            $container,
            $container->get(ContainerInterface::class)
        );
    }

    public function testApplicationsHaveIndependentContainers(): void
    {
        $path = dirname(__DIR__, 3);

        $first = new Application($path);
        $second = new Application($path);

        self::assertNotSame(
            $first->container(),
            $second->container()
        );
    }

    public function testApplicationContainerRegistrationsAreIsolated(): void
    {
        $path = dirname(__DIR__, 3);

        $first = new Application($path);
        $second = new Application($path);

        $service = new stdClass();

        $first->container()->instance(
            'example.service',
            $service
        );

        self::assertSame(
            $service,
            $first->container()->get('example.service')
        );

        self::assertFalse(
            $second->container()->has('example.service')
        );
    }

    public function testCoreInstancesAreAvailableThroughAutowiring(): void
    {
        $application = new Application(
            dirname(__DIR__, 3)
        );

        $container = $application->container();

        self::assertSame(
            $application,
            $container->make(Application::class)
        );

        self::assertSame(
            $container,
            $container->make(Container::class)
        );

        self::assertSame(
            $container,
            $container->make(ContainerInterface::class)
        );
    }
}
