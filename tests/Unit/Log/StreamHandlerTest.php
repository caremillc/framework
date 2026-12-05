<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Log;

use Careminate\Log\Exception\LoggingException;
use Careminate\Log\Formatter\JsonFormatter;
use Careminate\Log\Formatter\LineFormatter;
use Careminate\Log\Handler\StreamHandler;
use Careminate\Log\Level;
use Careminate\Log\LogRecord;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class StreamHandlerTest extends TestCase
{
    private string $path;

    protected function setUp(): void
    {
        $path = tempnam(
            sys_get_temp_dir(),
            'careminate-log-'
        );

        if ($path === false) {
            throw new RuntimeException(
                'Unable to create temporary log file.'
            );
        }

        $this->path = $path;
    }

    protected function tearDown(): void
    {
        if (
            isset($this->path)
            && is_file($this->path)
        ) {
            unlink($this->path);
        }
    }

    private function record(
        Level $level = Level::Info,
        string $message = 'Application started.'
    ): LogRecord {
        return new LogRecord(
            new DateTimeImmutable(
                '2026-01-01T12:00:00+00:00'
            ),
            'application',
            $level,
            $message
        );
    }

    private function contents(): string
    {
        $contents = file_get_contents($this->path);

        if ($contents === false) {
            throw new RuntimeException(
                'Unable to read test log file.'
            );
        }

        return $contents;
    }

    public function testWritesLogRecord(): void
    {
        $handler = new StreamHandler(
            $this->path,
            new LineFormatter()
        );

        $handler->handle($this->record());

        self::assertStringContainsString(
            'application.INFO: Application started.',
            $this->contents()
        );
    }

    public function testAppendsWithoutOverwriting(): void
    {
        $handler = new StreamHandler(
            $this->path,
            new LineFormatter()
        );

        $handler->handle(
            $this->record(Level::Info, 'First')
        );

        $handler->handle(
            $this->record(Level::Info, 'Second')
        );

        $contents = $this->contents();

        self::assertStringContainsString(
            'First',
            $contents
        );

        self::assertStringContainsString(
            'Second',
            $contents
        );

        self::assertSame(
            2,
            substr_count($contents, PHP_EOL)
        );
    }

    public function testFiltersBelowMinimumLevel(): void
    {
        $handler = new StreamHandler(
            $this->path,
            new LineFormatter(),
            Level::Warning
        );

        $handler->handle($this->record());

        self::assertSame('', $this->contents());
    }

    public function testWritesStructuredJson(): void
    {
        $handler = new StreamHandler(
            $this->path,
            new JsonFormatter()
        );

        $handler->handle($this->record());

        self::assertJson(
            trim($this->contents())
        );
    }

    public function testRejectsStreamWrapperPath(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        new StreamHandler(
            'php://output',
            new LineFormatter()
        );
    }

    public function testReportsFileOpenFailure(): void
    {
        $handler = new StreamHandler(
            $this->path . '/invalid.log',
            new LineFormatter()
        );

        $this->expectException(
            LoggingException::class
        );

        $handler->handle($this->record());
    }
}
