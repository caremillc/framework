<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Http\Middleware;

use Careminate\Config\Repository;
use Careminate\Exception\ExceptionHandler;
use Careminate\Http\Exception\HttpException;
use Careminate\Http\Middleware\CallableRequestHandler;
use Careminate\Http\Middleware\ExceptionHandlingMiddleware;
use Careminate\Http\ResponseFactory;
use Careminate\Tests\Fixtures\Exception\RecordingExceptionReporter;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use RuntimeException;

final class ExceptionHandlingMiddlewareTest extends TestCase
{
    private Psr17Factory $factory;

    private RecordingExceptionReporter $reporter;

    private ExceptionHandlingMiddleware $middleware;

    protected function setUp(): void
    {
        $this->factory = new Psr17Factory();

        $this->reporter = new RecordingExceptionReporter();

        $this->middleware = new ExceptionHandlingMiddleware(
            new ExceptionHandler(
                new ResponseFactory(
                    $this->factory,
                    $this->factory
                ),
                $this->reporter,
                new Repository()
            )
        );
    }

    private function request(): ServerRequestInterface
    {
        return $this->factory->createServerRequest(
            'GET',
            '/'
        );
    }

    public function testImplementsMiddlewareContract(): void
    {
        self::assertInstanceOf(
            MiddlewareInterface::class,
            $this->middleware
        );
    }

    public function testReturnsSuccessfulResponseUnchanged(): void
    {
        $response = $this->factory->createResponse();

        $handler = new CallableRequestHandler(
            static fn (
                ServerRequestInterface $request
            ): ResponseInterface => $response
        );

        self::assertSame(
            $response,
            $this->middleware->process(
                $this->request(),
                $handler
            )
        );

        self::assertSame(
            0,
            $this->reporter->count()
        );
    }

    public function testConvertsExceptionIntoResponse(): void
    {
        $exception = new RuntimeException(
            'Application failure.'
        );

        $handler = new CallableRequestHandler(
            static function (
                ServerRequestInterface $request
            ) use ($exception): ResponseInterface {
                throw $exception;
            }
        );

        $response = $this->middleware->process(
            $this->request(),
            $handler
        );

        self::assertSame(
            500,
            $response->getStatusCode()
        );

        self::assertSame(
            [$exception],
            $this->reporter->exceptions()
        );
    }

    public function testHandlesClientExceptionWithoutReporting(): void
    {
        $handler = new CallableRequestHandler(
            static function (
                ServerRequestInterface $request
            ): ResponseInterface {
                throw new HttpException(403);
            }
        );

        $response = $this->middleware->process(
            $this->request()->withHeader(
                'Accept',
                'application/json'
            ),
            $handler
        );

        self::assertSame(
            403,
            $response->getStatusCode()
        );

        self::assertSame(
            'application/json',
            $response->getHeaderLine('Content-Type')
        );

        self::assertSame(
            0,
            $this->reporter->count()
        );
    }
}
