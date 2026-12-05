<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Http\Handler;

use Careminate\Config\Repository;
use Careminate\Container\Container;
use Careminate\Controller\ArgumentResolver;
use Careminate\Controller\ControllerDispatcher;
use Careminate\Controller\Exception\ControllerDispatchException;
use Careminate\Exception\ExceptionHandler;
use Careminate\Http\Handler\RoutingRequestHandler;
use Careminate\Http\ResponseFactory;
use Careminate\Routing\RouteCollection;
use Careminate\Routing\RouteMatch;
use Careminate\Routing\Router;
use Careminate\Tests\Fixtures\Exception\RecordingExceptionReporter;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;

final class RoutingRequestHandlerTest extends TestCase
{
    private Router $router;

    private ResponseFactory $responses;

    private Psr17Factory $factory;

    private RoutingRequestHandler $handler;

    protected function setUp(): void
    {
        $this->factory = new Psr17Factory();

        $this->router = new Router(
            new RouteCollection()
        );

        $this->responses = new ResponseFactory(
            $this->factory,
            $this->factory
        );

        $container = new Container();

        $container->instance(
            ResponseFactory::class,
            $this->responses
        );

        $this->handler = new RoutingRequestHandler(
            $this->router,
            new ExceptionHandler(
                $this->responses,
                new RecordingExceptionReporter(),
                new Repository()
            ),
            new ControllerDispatcher(
                $container,
                new ArgumentResolver($container),
                $this->responses
            ),
            $container
        );
    }

    private function request(
        string $method = 'GET',
        string $path = '/'
    ): ServerRequestInterface {
        return $this->factory->createServerRequest(
            $method,
            $path
        );
    }

    public function testImplementsRequestHandlerContract(): void
    {
        self::assertInstanceOf(
            RequestHandlerInterface::class,
            $this->handler
        );
    }

    public function testDispatchesStaticRoute(): void
    {
        $this->router->get(
            '/',
            fn (): ResponseInterface =>
            $this->responses->text('Home')
        );

        $response = $this->handler->handle(
            $this->request()
        );

        self::assertSame(200, $response->getStatusCode());

        self::assertSame(
            'Home',
            (string) $response->getBody()
        );
    }

    public function testPassesRouteParametersToHandler(): void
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

        $response = $this->handler->handle(
            $this->request('GET', '/users/42')
        );

        self::assertSame(
            '{"id":"42"}',
            (string) $response->getBody()
        );
    }

    public function testAddsRouteMatchRequestAttribute(): void
    {
        $route = $this->router->get(
            '/users/{id}',
            function (
                ServerRequestInterface $request
            ): ResponseInterface {
                $match = $request->getAttribute(
                    RouteMatch::class
                );

                self::assertInstanceOf(
                    RouteMatch::class,
                    $match
                );

                self::assertSame(
                    '42',
                    $match->parameter('id')
                );

                self::assertSame(
                    ['id' => '42'],
                    $request->getAttribute(
                        'route.parameters'
                    )
                );

                return $this->responses->text('Matched');
            },
            'users.show'
        );

        $request = $this->request('GET', '/users/42');

        $response = $this->handler->handle($request);

        self::assertSame('users.show', $route->name());

        self::assertNull(
            $request->getAttribute(RouteMatch::class)
        );

        self::assertSame(
            'Matched',
            (string) $response->getBody()
        );
    }

    public function testReturnsNotFoundResponse(): void
    {
        $response = $this->handler->handle(
            $this->request('GET', '/missing')
        );

        self::assertSame(404, $response->getStatusCode());

        self::assertSame(
            '404 Not Found',
            (string) $response->getBody()
        );
    }

    public function testReturnsMethodNotAllowedResponse(): void
    {
        $this->router->get(
            '/users',
            fn (): ResponseInterface =>
            $this->responses->text('Users')
        );

        $this->router->post(
            '/users',
            fn (): ResponseInterface =>
            $this->responses->create(201)
        );

        $response = $this->handler->handle(
            $this->request('DELETE', '/users')
        );

        self::assertSame(405, $response->getStatusCode());

        self::assertSame(
            'GET, HEAD, POST',
            $response->getHeaderLine('Allow')
        );
    }


    public function testRejectsUnknownController(): void
    {
        $this->router->get(
            '/',
            'NonexistentController'
        );

        $this->expectException(
            ControllerDispatchException::class
        );

        $this->expectExceptionMessage(
            'Controller "NonexistentController" does not exist.'
        );

        $this->handler->handle(
            $this->request()
        );
    }



    public function testRejectsInvalidHandlerResponse(): void
    {
        $this->router->get(
            '/',
            static fn (): int => 42
        );

        $this->expectException(
            ControllerDispatchException::class
        );

        $this->expectExceptionMessage(
            'Unsupported controller return type "int".'
        );

        $this->handler->handle(
            $this->request()
        );
    }

    public function testPropagatesHandlerExceptions(): void
    {
        $this->router->get(
            '/',
            static function (): ResponseInterface {
                throw new RuntimeException(
                    'Handler failure.'
                );
            }
        );

        $this->expectException(RuntimeException::class);

        $this->expectExceptionMessage('Handler failure.');

        $this->handler->handle($this->request());
    }

    public function testSupportsHeadRouteFallback(): void
    {
        $this->router->get(
            '/',
            fn (): ResponseInterface =>
            $this->responses->text('Home')
        );

        $response = $this->handler->handle(
            $this->request('HEAD')
        );

        self::assertSame(200, $response->getStatusCode());
    }
}
