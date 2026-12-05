<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Log;

use Careminate\Log\Handler\HandlerInterface;
use Careminate\Log\Level;
use Careminate\Log\Logger;
use Careminate\Log\LogRecord;
use Careminate\Tests\Fixtures\Log\RecordingHandler;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Stringable;

final class LoggerTest extends TestCase
{
    private RecordingHandler $handler;

    private Logger $logger;

    protected function setUp(): void
    {
        $this->handler = new RecordingHandler();

        $this->logger = new Logger(
            'application',
            [$this->handler]
        );
    }

    public function testImplementsPsrLogger(): void
    {
        self::assertInstanceOf(
            LoggerInterface::class,
            $this->logger
        );
    }

    public function testRecordsMessageAndLevel(): void
    {
        $this->logger->info('Application started.');

        self::assertCount(
            1,
            $this->handler->records
        );

        $record = $this->handler->records[0];

        self::assertSame(
            Level::Info,
            $record->level
        );

        self::assertSame(
            'Application started.',
            $record->message
        );

        self::assertSame(
            'application',
            $record->channel
        );

        self::assertSame(
            'UTC',
            $record->timestamp
                ->getTimezone()
                ->getName()
        );
    }

    public function testSupportsAllSeverityMethods(): void
    {
        $this->logger->debug('Debug');
        $this->logger->info('Info');
        $this->logger->notice('Notice');
        $this->logger->warning('Warning');
        $this->logger->error('Error');
        $this->logger->critical('Critical');
        $this->logger->alert('Alert');
        $this->logger->emergency('Emergency');

        self::assertSame(
            Level::cases(),
            array_map(
                static fn (LogRecord $record): Level =>
                    $record->level,
                $this->handler->records
            )
        );
    }

    public function testInterpolatesScalarContext(): void
    {
        $this->logger->info(
            'User {id}: {active}, {optional}',
            [
                'id' => 42,
                'active' => true,
                'optional' => null,
            ]
        );

        self::assertSame(
            'User 42: true, null',
            $this->handler->records[0]->message
        );
    }

    public function testPreservesUnknownPlaceholders(): void
    {
        $this->logger->info(
            'User {missing}'
        );

        self::assertSame(
            'User {missing}',
            $this->handler->records[0]->message
        );
    }

    public function testRedactsBeforeInterpolation(): void
    {
        $this->logger->info(
            'Password: {password}',
            ['password' => 'example']
        );

        self::assertSame(
            'Password: [REDACTED]',
            $this->handler->records[0]->message
        );
    }

    public function testFiltersMessagesBelowMinimumLevel(): void
    {
        $handler = new RecordingHandler(
            Level::Warning
        );

        $logger = new Logger(
            'application',
            [$handler]
        );

        $logger->debug('Ignored');
        $logger->info('Ignored');
        $logger->warning('Accepted');
        $logger->error('Accepted');

        self::assertCount(
            2,
            $handler->records
        );
    }

    public function testSupportsMultipleHandlers(): void
    {
        $second = new RecordingHandler(
            Level::Error
        );

        $logger = new Logger(
            'application',
            [$this->handler, $second]
        );

        $logger->info('Information');
        $logger->error('Failure');

        self::assertCount(
            2,
            $this->handler->records
        );

        self::assertCount(
            1,
            $second->records
        );

        self::assertSame(
            $this->handler->records[1],
            $second->records[0]
        );
    }

    public function testSupportsStringableMessage(): void
    {
        $message = new class () implements Stringable {
            public function __toString(): string
            {
                return 'Stringable message';
            }
        };

        $this->logger->info($message);

        self::assertSame(
            'Stringable message',
            $this->handler->records[0]->message
        );
    }

    public function testRejectsInvalidChannel(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        new Logger("invalid\nchannel", []);
    }

    public function testAttemptsOtherHandlersAfterFailure(): void
    {
        $failing = new class () implements HandlerInterface {
            public function accepts(Level $level): bool
            {
                return true;
            }

            public function handle(LogRecord $record): void
            {
                throw new RuntimeException(
                    'Handler failure.'
                );
            }
        };

        $logger = new Logger(
            'application',
            [$failing, $this->handler]
        );

        try {
            $logger->error('Application failure.');

            self::fail(
                'Logging failure was not propagated.'
            );
        } catch (RuntimeException $exception) {
            self::assertSame(
                'Handler failure.',
                $exception->getMessage()
            );
        }

        self::assertCount(
            1,
            $this->handler->records
        );
    }

    public function testAcceptsLoggerWithoutHandlers(): void
    {
        $logger = new Logger(
            'application',
            []
        );

        $logger->info('Ignored.');

        self::assertInstanceOf(
            LoggerInterface::class,
            $logger
        );
    }
}
