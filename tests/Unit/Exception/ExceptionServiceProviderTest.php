<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Exception;

use Careminate\Exception\Contract\ExceptionHandlerInterface;
use Careminate\Exception\Contract\ExceptionReporterInterface;
use Careminate\Exception\ExceptionHandler;
use Careminate\Exception\ExceptionReporter;
use Careminate\Exception\ExceptionServiceProvider;
use Careminate\Foundation\Application;
use Careminate\Http\HttpServiceProvider;
use Careminate\Http\Middleware\ExceptionHandlingMiddleware;
use Careminate\Log\LogServiceProvider;
use PHPUnit\Framework\TestCase;

final class ExceptionServiceProviderTest extends TestCase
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
            LogServiceProvider::class
        );

        $application->register(
            ExceptionServiceProvider::class
        );

        return $application;
    }


    public function testRegistersExceptionHandler(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertInstanceOf(
            ExceptionHandler::class,
            $container->get(
                ExceptionHandlerInterface::class
            )
        );
    }

    public function testRegistersExceptionReporter(): void
    {
        $container = $this->createApplication()
            ->container();

        self::assertInstanceOf(
            ExceptionReporter::class,
            $container->get(
                ExceptionReporterInterface::class
            )
        );
    }

    public function testHandlerAliasesShareInstance(): void
    {
        $container = $this->createApplication()
            ->container();

        $handler = $container->get(
            ExceptionHandler::class
        );

        self::assertSame(
            $handler,
            $container->get(
                ExceptionHandlerInterface::class
            )
        );

        self::assertSame(
            $handler,
            $container->get('exceptions')
        );
    }

    public function testRegistersExceptionMiddleware(): void
    {
        $application = $this->createApplication();

        $application->boot();

        self::assertInstanceOf(
            ExceptionHandlingMiddleware::class,
            $application->container()->get(
                ExceptionHandlingMiddleware::class
            )
        );
    }
}
