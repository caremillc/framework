<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Http\Middleware;

use Careminate\Http\Middleware\CallableRequestHandler;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;

final class CallableRequestHandlerTest extends TestCase
{
    public function testImplementsPsr15Contract(): void
    {
        $factory = new Psr17Factory();

        $handler = new CallableRequestHandler(
            static fn (
                ServerRequestInterface $request
            ): ResponseInterface =>
                $factory->createResponse()
        );

        self::assertInstanceOf(
            RequestHandlerInterface::class,
            $handler
        );
    }

    public function testReturnsClosureResponse(): void
    {
        $factory = new Psr17Factory();

        $response = $factory->createResponse(201);

        $handler = new CallableRequestHandler(
            static fn (
                ServerRequestInterface $request
            ): ResponseInterface => $response
        );

        self::assertSame(
            $response,
            $handler->handle(
                $factory->createServerRequest(
                    'GET',
                    '/'
                )
            )
        );
    }

    public function testPassesRequestToClosure(): void
    {
        $factory = new Psr17Factory();

        $handler = new CallableRequestHandler(
            static fn (
                ServerRequestInterface $request
            ): ResponseInterface =>
                $factory->createResponse()
                    ->withHeader(
                        'X-Request-Method',
                        $request->getMethod()
                    )
        );

        $response = $handler->handle(
            $factory->createServerRequest(
                'POST',
                '/'
            )
        );

        self::assertSame(
            'POST',
            $response->getHeaderLine(
                'X-Request-Method'
            )
        );
    }

    public function testPropagatesExceptions(): void
    {
        $factory = new Psr17Factory();

        $handler = new CallableRequestHandler(
            static function (
                ServerRequestInterface $request
            ): ResponseInterface {
                throw new RuntimeException(
                    'Handler failed.'
                );
            }
        );

        $this->expectException(
            RuntimeException::class
        );

        $this->expectExceptionMessage(
            'Handler failed.'
        );

        $handler->handle(
            $factory->createServerRequest(
                'GET',
                '/'
            )
        );
    }
}
