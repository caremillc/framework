<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Controller;

use Careminate\Controller\ArgumentResolver;
use Careminate\Controller\Contract\ArgumentResolverInterface;
use Careminate\Controller\Contract\DispatcherInterface;
use Careminate\Controller\ControllerDispatcher;
use Careminate\Controller\ControllerServiceProvider;
use Careminate\Foundation\Application;
use Careminate\Http\HttpServiceProvider;
use PHPUnit\Framework\TestCase;

final class ControllerServiceProviderTest extends TestCase
{
    private function createApplication(): Application
    {
        $application = new Application(
            dirname(__DIR__, 3)
        );

        $application->register(
            HttpServiceProvider::class
        );

        $application->register(
            ControllerServiceProvider::class
        );

        return $application;
    }

    public function testRegistersArgumentResolver(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertInstanceOf(
            ArgumentResolver::class,
            $container->get(
                ArgumentResolverInterface::class
            )
        );
    }

    public function testRegistersDispatcher(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertInstanceOf(
            ControllerDispatcher::class,
            $container->get(
                DispatcherInterface::class
            )
        );
    }

    public function testDispatcherAliasesShareInstance(): void
    {
        $container = $this->createApplication()
            ->container();

        $dispatcher = $container->get(
            ControllerDispatcher::class
        );

        self::assertSame(
            $dispatcher,
            $container->get(
                DispatcherInterface::class
            )
        );

        self::assertSame(
            $dispatcher,
            $container->get(
                'controller.dispatcher'
            )
        );
    }

    public function testResolverAliasesShareInstance(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertSame(
            $container->get(ArgumentResolver::class),
            $container->get(
                ArgumentResolverInterface::class
            )
        );
    }

    public function testDispatchersAreApplicationScoped(): void
    {
        $first = $this->createApplication()
            ->container()
            ->make(DispatcherInterface::class);

        $second = $this->createApplication()
            ->container()
            ->make(DispatcherInterface::class);

        self::assertNotSame($first, $second);
    }

    public function testApplicationBootsWithControllerProvider(): void
    {
        $application = $this->createApplication();

        $application->boot();

        self::assertTrue(
            $application->isBooted()
        );

        self::assertInstanceOf(
            DispatcherInterface::class,
            $application->container()->get(
                DispatcherInterface::class
            )
        );
    }
}
