<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Http;

use Careminate\Controller\Contract\DispatcherInterface;
use Careminate\Controller\ControllerServiceProvider;
use Careminate\Exception\Contract\ExceptionHandlerInterface;
use Careminate\Exception\ExceptionHandler;
use Careminate\Exception\ExceptionServiceProvider;
use Careminate\Foundation\Application;
use Careminate\Http\Contract\KernelInterface;
use Careminate\Http\Contract\RequestFactoryInterface;
use Careminate\Http\Contract\ResponseEmitterInterface;
use Careminate\Http\Handler\RoutingRequestHandler;
use Careminate\Http\HttpServiceProvider;
use Careminate\Http\Kernel;
use Careminate\Http\KernelServiceProvider;
use Careminate\Http\Middleware\Contract\PipelineInterface;
use Careminate\Http\Middleware\ExceptionHandlingMiddleware;
use Careminate\Http\Middleware\MiddlewareServiceProvider;
use Careminate\Http\ResponseFactory;
use Careminate\Routing\Contract\RouterInterface;
use Careminate\Routing\RouteMatch;
use Careminate\Routing\RoutingServiceProvider;
use Careminate\Tests\Fixtures\Controller\ExampleController;
use Careminate\Tests\Fixtures\Exception\RecordingExceptionReporter;
use Careminate\Tests\Fixtures\Routing\RouteHeaderMiddleware;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;

final class KernelTest extends TestCase
{
    private Application $application;

    private RouterInterface $router;

    private PipelineInterface $pipeline;

    private ResponseFactory $responses;

    private RecordingExceptionReporter $reporter;

    private ExceptionHandler $exceptions;

    protected function setUp(): void
    {
        $this->application = new Application(
            dirname(__DIR__, 3)
        );

        $this->application->register(
            HttpServiceProvider::class
        );

        $this->application->register(
            RoutingServiceProvider::class
        );

        $this->application->register(
            MiddlewareServiceProvider::class
        );

        $this->application->register(
            ExceptionServiceProvider::class
        );

        $this->application->register(
            ControllerServiceProvider::class
        );

        $this->application->register(
            KernelServiceProvider::class
        );

        $container = $this->application->container();

        $this->router = $container->make(
            RouterInterface::class
        );

        $this->pipeline = $container->make(
            PipelineInterface::class
        );

        $this->responses = $container->make(
            ResponseFactory::class
        );

        $this->reporter = new RecordingExceptionReporter();

        $this->exceptions = new ExceptionHandler(
            $this->responses,
            $this->reporter,
            $this->application->config()
        );
    }

    private function createKernel(
        ?RequestFactoryInterface $requests = null,
        ?ResponseEmitterInterface $emitter = null,
        ?ExceptionHandlerInterface $exceptions = null
    ): Kernel {
        $exceptions ??= $this->exceptions;

        $container = $this->application->container();

        return new Kernel(
            $this->application,
            $requests ?? $container->make(
                RequestFactoryInterface::class
            ),
            $this->responses,
            $emitter ?? $this->createStub(
                ResponseEmitterInterface::class
            ),
            $this->pipeline,
            new RoutingRequestHandler(
                $this->router,
                $exceptions,
                $container->make(
                    DispatcherInterface::class
                ),
                $container
            ),
            $exceptions
        );
    }



    private function request(
        string $method = 'GET',
        string $path = '/'
    ): ServerRequestInterface {
        return new Psr17Factory()
            ->createServerRequest($method, $path);
    }

    private function registerHomeRoute(): void
    {
        $this->router->get(
            '/',
            fn (): ResponseInterface =>
            $this->responses->text('Home')
        );
    }

    public function testImplementsKernelContract(): void
    {
        self::assertInstanceOf(
            KernelInterface::class,
            $this->createKernel()
        );
    }

    public function testImplementsPsr15RequestHandler(): void
    {
        self::assertInstanceOf(
            RequestHandlerInterface::class,
            $this->createKernel()
        );
    }

    public function testBootsApplicationWhenHandlingRequest(): void
    {
        $this->registerHomeRoute();

        self::assertFalse(
            $this->application->isBooted()
        );

        $this->createKernel()->handle(
            $this->request()
        );

        self::assertTrue(
            $this->application->isBooted()
        );
    }

    public function testReturnsRouteResponse(): void
    {
        $this->registerHomeRoute();

        $response = $this->createKernel()->handle(
            $this->request()
        );

        self::assertSame(200, $response->getStatusCode());

        self::assertSame(
            'Home',
            (string) $response->getBody()
        );
    }

    public function testExecutesGlobalMiddleware(): void
    {
        $this->registerHomeRoute();

        $this->pipeline->pipe(
            new class () implements MiddlewareInterface {
                public function process(
                    ServerRequestInterface $request,
                    RequestHandlerInterface $handler
                ): ResponseInterface {
                    return $handler->handle($request)
                        ->withHeader(
                            'X-Middleware',
                            'executed'
                        );
                }
            }
        );

        $response = $this->createKernel()->handle(
            $this->request()
        );

        self::assertSame(
            'executed',
            $response->getHeaderLine('X-Middleware')
        );
    }

    public function testSupportsMiddlewareShortCircuiting(): void
    {
        $this->router->get(
            '/',
            static function (): ResponseInterface {
                self::fail(
                    'The route handler must not execute.'
                );
            }
        );

        $this->pipeline->pipe(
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

        $response = $this->createKernel()->handle(
            $this->request()
        );

        self::assertSame(403, $response->getStatusCode());
    }

    public function testReturnsNotFoundResponse(): void
    {
        $response = $this->createKernel()->handle(
            $this->request('GET', '/missing')
        );

        self::assertSame(404, $response->getStatusCode());
    }

    public function testReturnsMethodNotAllowedResponse(): void
    {
        $this->registerHomeRoute();

        $response = $this->createKernel()->handle(
            $this->request('POST')
        );

        self::assertSame(405, $response->getStatusCode());

        self::assertSame(
            'GET, HEAD',
            $response->getHeaderLine('Allow')
        );
    }

    public function testConvertsHandlerFailureIntoServerError(): void
    {
        $this->router->get(
            '/',
            static function (): ResponseInterface {
                throw new RuntimeException(
                    'Sensitive internal failure.'
                );
            }
        );

        $response = $this->createKernel()->handle(
            $this->request()
        );

        self::assertSame(500, $response->getStatusCode());

        self::assertSame(
            '500 Internal Server Error',
            (string) $response->getBody()
        );
    }

    public function testConvertsMiddlewareFailureIntoServerError(): void
    {
        $this->pipeline->pipe(
            new class () implements MiddlewareInterface {
                public function process(
                    ServerRequestInterface $request,
                    RequestHandlerInterface $handler
                ): ResponseInterface {
                    throw new RuntimeException(
                        'Middleware failure.'
                    );
                }
            }
        );

        $response = $this->createKernel()->handle(
            $this->request()
        );

        self::assertSame(500, $response->getStatusCode());
    }

    public function testKernelCanHandleMultipleRequests(): void
    {
        $this->router->get(
            '/users/{id}',
            /**
             * @param array<string, string> $parameters
             */
            fn (
                ServerRequestInterface $request,
                array $parameters
            ): ResponseInterface =>
            $this->responses->json($parameters)
        );

        $kernel = $this->createKernel();

        $first = $kernel->handle(
            $this->request('GET', '/users/1')
        );

        $second = $kernel->handle(
            $this->request('GET', '/users/2')
        );

        self::assertSame(
            '{"id":"1"}',
            (string) $first->getBody()
        );

        self::assertSame(
            '{"id":"2"}',
            (string) $second->getBody()
        );

        self::assertNotSame($first, $second);
    }

    public function testRunCapturesAndEmitsResponse(): void
    {
        $response = $this->responses->text('Home');

        $this->router->get(
            '/',
            static fn (): ResponseInterface => $response
        );

        $requests = $this->createMock(
            RequestFactoryInterface::class
        );

        $requests->expects(self::once())
            ->method('capture')
            ->willReturn($this->request());

        $emitter = $this->createMock(
            ResponseEmitterInterface::class
        );

        $emitter->expects(self::once())
            ->method('emit')
            ->with($response, false);

        $this->createKernel(
            $requests,
            $emitter
        )->run();
    }

    public function testRunSuppressesHeadResponseBody(): void
    {
        $response = $this->responses->text('Home');

        $this->router->get(
            '/',
            static fn (): ResponseInterface => $response
        );

        $requests = $this->createStub(
            RequestFactoryInterface::class
        );

        $requests->method('capture')
            ->willReturn($this->request('HEAD'));

        $emitter = $this->createMock(
            ResponseEmitterInterface::class
        );

        $emitter->expects(self::once())
            ->method('emit')
            ->with($response, true);

        $this->createKernel(
            $requests,
            $emitter
        )->run();
    }

    public function testRunHandlesRequestCaptureFailure(): void
    {
        $requests = $this->createStub(
            RequestFactoryInterface::class
        );

        $requests->method('capture')
            ->willThrowException(
                new RuntimeException('Capture failure.')
            );

        $emitter = $this->createMock(
            ResponseEmitterInterface::class
        );

        $emitter->expects(self::once())
            ->method('emit')
            ->with(
                self::callback(
                    static fn (
                        ResponseInterface $response
                    ): bool =>
                    $response->getStatusCode() === 500
                ),
                ($_SERVER['REQUEST_METHOD'] ?? null) === 'HEAD'
            );

        $this->createKernel(
            $requests,
            $emitter
        )->run();
    }

    public function testEmissionFailureIsNotRetried(): void
    {
        $this->registerHomeRoute();

        $requests = $this->createStub(
            RequestFactoryInterface::class
        );

        $requests->method('capture')
            ->willReturn($this->request());

        $emitter = $this->createMock(
            ResponseEmitterInterface::class
        );

        $emitter->expects(self::once())
            ->method('emit')
            ->willThrowException(
                new RuntimeException('Emission failure.')
            );

        $this->expectException(RuntimeException::class);

        $this->expectExceptionMessage('Emission failure.');

        $this->createKernel(
            $requests,
            $emitter
        )->run();
    }

    public function testExceptionMiddlewareReportsOnlyOnce(): void
    {
        $this->pipeline->pipe(
            new ExceptionHandlingMiddleware(
                $this->exceptions
            )
        );


        $exception = new RuntimeException(
            'Route failure.'
        );

        $this->router->get(
            '/',
            static function () use ($exception): ResponseInterface {
                throw $exception;
            }
        );

        $response = $this->createKernel()->handle(
            $this->request()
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

    public function testOuterMiddlewareReceivesErrorResponse(): void
    {
        $this->pipeline->pipe(
            new class () implements MiddlewareInterface {
                public function process(
                    ServerRequestInterface $request,
                    RequestHandlerInterface $handler
                ): ResponseInterface {
                    return $handler->handle($request)
                        ->withHeader(
                            'X-Outer-Middleware',
                            'executed'
                        );
                }
            }
        );

        $this->pipeline->pipe(
            new ExceptionHandlingMiddleware(
                $this->exceptions
            )
        );

        $this->router->get(
            '/',
            static function (): ResponseInterface {
                throw new RuntimeException(
                    'Route failure.'
                );
            }
        );

        $response = $this->createKernel()->handle(
            $this->request()
        );

        self::assertSame(
            500,
            $response->getStatusCode()
        );

        self::assertSame(
            'executed',
            $response->getHeaderLine(
                'X-Outer-Middleware'
            )
        );
    }

    public function testKernelFallsBackWhenExceptionHandlerFails(): void
    {
        $exceptions = $this->createStub(
            ExceptionHandlerInterface::class
        );

        $exceptions->method('handle')
            ->willThrowException(
                new RuntimeException(
                    'Exception handler failure.'
                )
            );

        $this->router->get(
            '/',
            static function (): ResponseInterface {
                throw new RuntimeException(
                    'Application failure.'
                );
            }
        );

        $response = $this->createKernel(
            null,
            null,
            $exceptions
        )->handle($this->request());

        self::assertSame(
            500,
            $response->getStatusCode()
        );

        self::assertSame(
            '500 Internal Server Error',
            (string) $response->getBody()
        );

        self::assertSame(
            'no-store',
            $response->getHeaderLine(
                'Cache-Control'
            )
        );
    }

    public function testKernelDispatchesControllerAction(): void
    {
        $this->router->get(
            '/users/{id}',
            [ExampleController::class, 'show']
        );

        $response = $this->createKernel()->handle(
            $this->request('GET', '/users/42')
        );

        self::assertSame(
            200,
            $response->getStatusCode()
        );

        self::assertSame(
            '{"id":42}',
            (string) $response->getBody()
        );

        self::assertSame(
            0,
            $this->reporter->count()
        );
    }

    public function testKernelHandlesInvalidControllerArgument(): void
    {
        $this->router->get(
            '/users/{id}',
            [ExampleController::class, 'show']
        );

        $response = $this->createKernel()->handle(
            $this->request('GET', '/users/invalid')
        );

        self::assertSame(
            400,
            $response->getStatusCode()
        );

        self::assertSame(
            '400 Bad Request',
            (string) $response->getBody()
        );

        self::assertSame(
            0,
            $this->reporter->count()
        );
    }

    public function testKernelPreservesControllerHttpException(): void
    {
        $this->router->get(
            '/restricted',
            [ExampleController::class, 'forbidden']
        );

        $response = $this->createKernel()->handle(
            $this->request('GET', '/restricted')
        );

        self::assertSame(
            403,
            $response->getStatusCode()
        );

        self::assertSame(
            0,
            $this->reporter->count()
        );
    }

    public function testExecutesRouteMiddleware(): void
    {
        $this->router->get(
            '/protected',
            static fn (): string => 'Protected',
            null,
            [],
            [new RouteHeaderMiddleware()]
        );

        $response = $this->createKernel()->handle(
            $this->request('GET', '/protected')
        );

        self::assertSame(
            200,
            $response->getStatusCode()
        );

        self::assertSame(
            'executed',
            $response->getHeaderLine(
                'X-Route-Middleware'
            )
        );
    }

    public function testExecutesGroupMiddlewareInOrder(): void
    {
        $this->router->group(
            [
                'middleware' => [
                    new RouteHeaderMiddleware('parent'),
                ],
            ],
            static function (
                RouterInterface $router
            ): void {
                $router->group(
                    [
                        'middleware' => [
                            new RouteHeaderMiddleware('child'),
                        ],
                    ],
                    static function (
                        RouterInterface $router
                    ): void {
                        $router->get(
                            '/users',
                            static fn (): string => 'Users',
                            null,
                            [],
                            [
                                new RouteHeaderMiddleware(
                                    'local'
                                ),
                            ]
                        );
                    }
                );
            }
        );

        $response = $this->createKernel()->handle(
            $this->request('GET', '/users')
        );

        self::assertSame(
            ['local', 'child', 'parent'],
            $response->getHeader(
                'X-Route-Middleware'
            )
        );
    }

    public function testRouteMiddlewareCanShortCircuit(): void
    {
        $this->router->get(
            '/restricted',
            static function (): never {
                throw new RuntimeException(
                    'Controller must not execute.'
                );
            },
            null,
            [],
            [
                new class () implements MiddlewareInterface {
                    public function process(
                        ServerRequestInterface $request,
                        RequestHandlerInterface $handler
                    ): ResponseInterface {
                        return new Psr17Factory()
                            ->createResponse(403);
                    }
                },
            ]
        );

        $response = $this->createKernel()->handle(
            $this->request('GET', '/restricted')
        );

        self::assertSame(
            403,
            $response->getStatusCode()
        );

        self::assertSame(
            0,
            $this->reporter->count()
        );
    }

    public function testRouteMiddlewareDoesNotLeakAcrossRequests(): void
    {
        $this->router->get(
            '/protected',
            static fn (): string => 'Protected',
            null,
            [],
            [new RouteHeaderMiddleware()]
        );

        $this->router->get(
            '/public',
            static fn (): string => 'Public'
        );

        $kernel = $this->createKernel();

        $first = $kernel->handle(
            $this->request('GET', '/protected')
        );

        $second = $kernel->handle(
            $this->request('GET', '/public')
        );

        $third = $kernel->handle(
            $this->request('GET', '/protected')
        );

        self::assertSame(
            ['executed'],
            $first->getHeader(
                'X-Route-Middleware'
            )
        );

        self::assertFalse(
            $second->hasHeader(
                'X-Route-Middleware'
            )
        );

        self::assertSame(
            ['executed'],
            $third->getHeader(
                'X-Route-Middleware'
            )
        );

        self::assertSame(
            [],
            $this->pipeline->middleware()
        );
    }

    public function testRouteMiddlewareReceivesMatchedRoute(): void
    {
        $this->router->get(
            '/users/{id}',
            static fn (): string => 'User',
            null,
            [],
            [
                new class () implements MiddlewareInterface {
                    public function process(
                        ServerRequestInterface $request,
                        RequestHandlerInterface $handler
                    ): ResponseInterface {
                        $match = $request->getAttribute(
                            RouteMatch::class
                        );

                        if (!$match instanceof RouteMatch) {
                            throw new RuntimeException(
                                'Matched route is missing.'
                            );
                        }

                        return $handler->handle($request)
                            ->withHeader(
                                'X-Route-Id',
                                $match->parameter('id') ?? ''
                            );
                    }
                },
            ]
        );

        $response = $this->createKernel()->handle(
            $this->request('GET', '/users/42')
        );

        self::assertSame(
            200,
            $response->getStatusCode()
        );

        self::assertSame(
            '42',
            $response->getHeaderLine(
                'X-Route-Id'
            )
        );
    }

    public function testResolvesRouteMiddlewareThroughContainer(): void
    {
        $this->application->container()->instance(
            RouteHeaderMiddleware::class,
            new RouteHeaderMiddleware('container')
        );

        $this->router->get(
            '/protected',
            static fn (): string => 'Protected',
            null,
            [],
            [RouteHeaderMiddleware::class]
        );

        $response = $this->createKernel()->handle(
            $this->request('GET', '/protected')
        );

        self::assertSame(
            'container',
            $response->getHeaderLine(
                'X-Route-Middleware'
            )
        );
    }
}
