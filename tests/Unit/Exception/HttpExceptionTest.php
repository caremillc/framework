<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Exception;

use Careminate\Http\Exception\HttpException;
use Careminate\Http\Exception\HttpExceptionInterface;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class HttpExceptionTest extends TestCase
{
    public function testImplementsHttpExceptionContract(): void
    {
        self::assertInstanceOf(
            HttpExceptionInterface::class,
            new HttpException(404)
        );
    }

    public function testPreservesStatusAndMessage(): void
    {
        $exception = new HttpException(
            403,
            'Access denied.'
        );

        self::assertSame(403, $exception->statusCode());
        self::assertSame(403, $exception->getCode());

        self::assertSame(
            'Access denied.',
            $exception->getMessage()
        );
    }

    public function testPreservesHeaders(): void
    {
        $exception = new HttpException(
            429,
            '',
            ['Retry-After' => '60']
        );

        self::assertSame(
            ['Retry-After' => '60'],
            $exception->headers()
        );
    }

    public function testPreservesPreviousException(): void
    {
        $previous = new RuntimeException(
            'Original exception.'
        );

        $exception = new HttpException(
            500,
            'Wrapped exception.',
            [],
            $previous
        );

        self::assertSame(
            $previous,
            $exception->getPrevious()
        );
    }

    public function testRejectsStatusBelowErrorRange(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        new HttpException(399);
    }

    public function testRejectsStatusAboveErrorRange(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        new HttpException(600);
    }

    public function testRejectsInvalidHeaderName(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        new HttpException(
            400,
            '',
            ['Invalid Header' => 'value']
        );
    }

    public function testRejectsHeaderLineBreaks(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        new HttpException(
            400,
            '',
            ['Retry-After' => "60\r\nInvalid: value"]
        );
    }
}
