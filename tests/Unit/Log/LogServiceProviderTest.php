<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Log;

use Careminate\Exception\ExceptionReporter;
use Careminate\Foundation\Application;
use Careminate\Log\Contract\LoggerManagerInterface;
use Careminate\Log\Level;
use Careminate\Log\Logger;
use Careminate\Log\LoggerManager;
use Careminate\Log\LogServiceProvider;
use Careminate\Tests\Fixtures\Log\RecordingHandler;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use RuntimeException;

final class LogServiceProviderTest extends TestCase
{
    private function application(): Application
    {
        $application = new Application(
            dirname(__DIR__, 3)
        );

        $application->register(
            LogServiceProvider::class
        );

        return $application;
    }

    public function testRegistersLoggerManager(): void
    {
        $container = $this->application()
            ->container();

        self::assertInstanceOf(
            LoggerManager::class,
            $container->get(
                LoggerManagerInterface::class
            )
        );
    }

    public function testRegistersPsrLogger(): void
    {
        self::assertInstanceOf(
            LoggerInterface::class,
            $this->application()
                ->container()
                ->get(LoggerInterface::class)
        );
    }

    public function testManagerAliasesShareInstance(): void
    {
        $container = $this->application()
            ->container();

        $manager = $container->get(
            LoggerManager::class
        );

        self::assertSame(
            $manager,
            $container->get(
                LoggerManagerInterface::class
            )
        );

        self::assertSame(
            $manager,
            $container->get('log.manager')
        );
    }

    public function testLoggerAliasesShareInstance(): void
    {
        $container = $this->application()
            ->container();

        self::assertSame(
            $container->get(LoggerInterface::class),
            $container->get('log')
        );
    }

    public function testRespectsConfiguredDefaultChannel(): void
    {
        $application = $this->application();

        $application->config()->set(
            'logging.default',
            'null'
        );

        $application->config()->set(
            'logging.channels.null',
            ['driver' => 'null']
        );

        self::assertInstanceOf(
            NullLogger::class,
            $application->container()
                ->get(LoggerInterface::class)
        );
    }

    public function testManagersAreApplicationScoped(): void
    {
        self::assertNotSame(
            $this->application()
                ->container()
                ->make(LoggerManagerInterface::class),
            $this->application()
                ->container()
                ->make(LoggerManagerInterface::class)
        );
    }

    public function testExceptionReporterUsesPsrLogger(): void
    {
        $handler = new RecordingHandler();

        $reporter = new ExceptionReporter(
            new Logger(
                'application',
                [$handler]
            )
        );

        $reporter->report(
            new RuntimeException('Private detail.')
        );

        self::assertCount(
            1,
            $handler->records
        );

        self::assertSame(
            Level::Error,
            $handler->records[0]->level
        );

        self::assertSame(
            'Unhandled application exception.',
            $handler->records[0]->message
        );

        self::assertSame(
            [
                'exception' => [
                    'class' => RuntimeException::class,
                    'code' => 0,
                ],
            ],
            $handler->records[0]->context
        );
    }
}
