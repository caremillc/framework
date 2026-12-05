<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Log;

use Careminate\Log\Formatter\JsonFormatter;
use Careminate\Log\Formatter\LineFormatter;
use Careminate\Log\Level;
use Careminate\Log\LogRecord;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class FormatterTest extends TestCase
{
    private function record(
        string $message = 'Application started.'
    ): LogRecord {
        return new LogRecord(
            new DateTimeImmutable(
                '2026-01-01T12:00:00+00:00'
            ),
            'application',
            Level::Info,
            $message,
            ['id' => 42]
        );
    }

    public function testFormatsPlainTextRecord(): void
    {
        $formatted = new LineFormatter()->format(
            $this->record()
        );

        self::assertSame(
            '[2026-01-01T12:00:00.000000+00:00] '
            . 'application.INFO: Application started. '
            . '{"id":42}',
            $formatted
        );
    }

    public function testEscapesMultilineMessages(): void
    {
        $formatted = new LineFormatter()->format(
            $this->record("First\r\nSecond")
        );

        self::assertStringNotContainsString(
            "\n",
            $formatted
        );

        self::assertStringContainsString(
            'First\r\nSecond',
            $formatted
        );
    }

    public function testFormatsJsonRecord(): void
    {
        $formatted = new JsonFormatter()->format(
            $this->record()
        );

        self::assertJsonStringEqualsJsonString(
            json_encode(
                [
                    'timestamp' =>
                        '2026-01-01T12:00:00.000000+00:00',
                    'channel' => 'application',
                    'level' => 'info',
                    'message' => 'Application started.',
                    'context' => ['id' => 42],
                ],
                JSON_THROW_ON_ERROR
            ),
            $formatted
        );
    }

    public function testHandlesInvalidUtf8InJson(): void
    {
        $formatted = new JsonFormatter()->format(
            $this->record("Invalid \xFF")
        );

        self::assertJson($formatted);
    }

    public function testPreservesUnicodeMessages(): void
    {
        $formatted = new JsonFormatter()->format(
            $this->record('Résumé')
        );

        self::assertStringContainsString(
            'Résumé',
            $formatted
        );
    }
}
