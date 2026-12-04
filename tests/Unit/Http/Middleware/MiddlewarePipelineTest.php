<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Http\Middleware;

use Careminate\Container\Container;
use Careminate\Foundation\Application;
use Careminate\Http\HttpServiceProvider;
use Careminate\Http\Middleware\CallableRequestHandler;
use Careminate\Http\Middleware\Contract\PipelineInterface;
use Careminate\Http\Middleware\MiddlewarePipeline;
use Careminate\Tests\Fixtures\Http\Middleware\ExampleMiddleware;
use InvalidArgumentException;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class MiddlewarePipelineTest extends TestCase
{
    private function createPipeline(): MiddlewarePipeline
    {
        return new MiddlewarePipeline(
            new Container()
        );
    }

    private function request(): ServerRequestInterface
    {
        return new Psr17Factory()
            ->createServerRequest('GET', '/');
    }

    private function terminal(): RequestHandlerInterface
    {
        return new CallableRequestHandler(
            static fn (
                ServerRequestInterface $request
            ): ResponseInterface =>
                new Psr17Factory()
                    ->createResponse()
                    ->withHeader(
                        'X-Terminal',
                        'executed'
                    )
        );
    }

    private function headerMiddleware(
        string $value
    ): MiddlewareInterface {
        return new class ($value) implements MiddlewareInterface {
            public function __construct(
                private readonly string $value
            ) {
            }

            public function process(
                ServerRequestInterface $request,
                RequestHandlerInterface $handler
            ): ResponseInterface {
                return $handler->handle($request)
                    ->withAddedHeader(
                        'X-Middleware',
                        $this->value
                    );
            }
        };
    }

    public function testImplementsPipelineContract(): void
    {
        self::assertInstanceOf(
            PipelineInterface::class,
            $this->createPipeline()
        );
    }

    public function testImplementsPsr15MiddlewareContract(): void
    {
        self::assertInstanceOf(
            MiddlewareInterface::class,
            $this->createPipeline()
        );
    }

    public function testPipelineIsInitiallyEmpty(): void
    {
        self::assertSame(
            [],
            $this->createPipeline()->middleware()
        );
    }

    public function testEmptyPipelineExecutesTerminal(): void
    {
        $response = $this->createPipeline()->process(
            $this->request(),
            $this->terminal()
        );

        self::assertSame(
            'executed',
            $response->getHeaderLine('X-Terminal')
        );
    }

    public function testRegistersMiddlewareInstance(): void
    {
        $pipeline = $this->createPipeline();

        $middleware = $this->headerMiddleware('A');

        $pipeline->pipe($middleware);

        self::assertSame(
            [$middleware],
            $pipeline->middleware()
        );
    }

    public function testRegistersMiddlewareClass(): void
    {
        $pipeline = $this->createPipeline();

        $pipeline->pipe(ExampleMiddleware::class);

        self::assertSame(
            [ExampleMiddleware::class],
            $pipeline->middleware()
        );
    }

    public function testExecutesRegisteredMiddleware(): void
    {
        $pipeline = $this->createPipeline();

        $pipeline->pipe(
            $this->headerMiddleware('A')
        );

        $response = $pipeline->process(
            $this->request(),
            $this->terminal()
        );

        self::assertSame(
            'A',
            $response->getHeaderLine('X-Middleware')
        );
    }

    public function testResponsesReturnInReverseOrder(): void
    {
        $pipeline = $this->createPipeline();

        $pipeline->pipe(
            $this->headerMiddleware('A')
        );

        $pipeline->pipe(
            $this->headerMiddleware('B')
        );

        $pipeline->pipe(
            $this->headerMiddleware('C')
        );

        $response = $pipeline->process(
            $this->request(),
            $this->terminal()
        );

        self::assertSame(
            ['C', 'B', 'A'],
            $response->getHeader('X-Middleware')
        );
    }

    public function testMiddlewareCanModifyRequest(): void
    {
        $pipeline = $this->createPipeline();

        $pipeline->pipe(
            new class () implements MiddlewareInterface {
                public function process(
                    ServerRequestInterface $request,
                    RequestHandlerInterface $handler
                ): ResponseInterface {
                    return $handler->handle(
                        $request->withHeader(
                            'X-Modified',
                            'yes'
                        )
                    );
                }
            }
        );

        $terminal = new CallableRequestHandler(
            static fn (
                ServerRequestInterface $request
            ): ResponseInterface =>
                new Psr17Factory()
                    ->createResponse()
                    ->withHeader(
                        'X-Received',
                        $request->getHeaderLine(
                            'X-Modified'
                        )
                    )
        );

        $response = $pipeline->process(
            $this->request(),
            $terminal
        );

        self::assertSame(
            'yes',
            $response->getHeaderLine('X-Received')
        );
    }

    public function testMiddlewareCanShortCircuit(): void
    {
        $pipeline = $this->createPipeline();

        $pipeline->pipe(
            new class () implements MiddlewareInterface {
                public function process(
                    ServerRequestInterface $request,
                    RequestHandlerInterface $handler
                ): ResponseInterface {
                    return new Psr17Factory()
                        ->createResponse(403);
                }
            }
        );

        $pipeline->pipe(
            $this->headerMiddleware('skipped')
        );

        $response = $pipeline->process(
            $this->request(),
            $this->terminal()
        );

        self::assertSame(
            403,
            $response->getStatusCode()
        );

        self::assertFalse(
            $response->hasHeader('X-Terminal')
        );

        self::assertFalse(
            $response->hasHeader('X-Middleware')
        );
    }

    public function testPipelineCanBeReused(): void
    {
        $pipeline = $this->createPipeline();

        $pipeline->pipe(
            $this->headerMiddleware('A')
        );

        $first = $pipeline->process(
            $this->request(),
            $this->terminal()
        );

        $second = $pipeline->process(
            $this->request(),
            $this->terminal()
        );

        self::assertSame(
            ['A'],
            $first->getHeader('X-Middleware')
        );

        self::assertSame(
            ['A'],
            $second->getHeader('X-Middleware')
        );

        self::assertNotSame($first, $second);
    }

    public function testPipelineDoesNotConsumeMiddleware(): void
    {
        $pipeline = $this->createPipeline();

        $middleware = $this->headerMiddleware('A');

        $pipeline->pipe($middleware);

        $pipeline->process(
            $this->request(),
            $this->terminal()
        );

        self::assertSame(
            [$middleware],
            $pipeline->middleware()
        );
    }

    public function testResolvesMiddlewareThroughContainer(): void
    {
        $application = new Application(
            dirname(__DIR__, 4)
        );

        $application->register(
            HttpServiceProvider::class
        );

        $pipeline = new MiddlewarePipeline(
            $application->container()
        );

        $pipeline->pipe(ExampleMiddleware::class);

        $response = $pipeline->process(
            $this->request(),
            $this->terminal()
        );

        self::assertSame(
            'executed',
            $response->getHeaderLine(
                'X-Example-Middleware'
            )
        );

        self::assertSame(
            'executed',
            $response->getHeaderLine('X-Terminal')
        );
    }

    public function testSeparatePipelinesAreIsolated(): void
    {
        $first = $this->createPipeline();
        $second = $this->createPipeline();

        $first->pipe(
            $this->headerMiddleware('A')
        );

        self::assertCount(
            1,
            $first->middleware()
        );

        self::assertSame(
            [],
            $second->middleware()
        );
    }

    public function testSupportsNestedPipelines(): void
    {
        $outer = $this->createPipeline();
        $inner = $this->createPipeline();

        $inner->pipe(
            $this->headerMiddleware('inner')
        );

        $outer->pipe($inner);

        $outer->pipe(
            $this->headerMiddleware('outer')
        );

        $response = $outer->process(
            $this->request(),
            $this->terminal()
        );

        self::assertSame(
            ['outer', 'inner'],
            $response->getHeader('X-Middleware')
        );
    }

    public function testRejectsDirectSelfRegistration(): void
    {
        $pipeline = $this->createPipeline();

        $this->expectException(
            InvalidArgumentException::class
        );

        $pipeline->pipe($pipeline);
    }
}
