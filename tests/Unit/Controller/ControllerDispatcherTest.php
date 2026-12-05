<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Controller;

use Careminate\Container\Container;
use Careminate\Controller\ArgumentResolver;
use Careminate\Controller\Contract\DispatcherInterface;
use Careminate\Controller\ControllerDispatcher;
use Careminate\Controller\Exception\ControllerDispatchException;
use Careminate\Http\Exception\HttpException;
use Careminate\Http\ResponseFactory;
use Careminate\Routing\Route;
use Careminate\Routing\RouteMatch;
use Careminate\Tests\Fixtures\Controller\ExampleController;
use Closure;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

final class ControllerDispatcherTest extends TestCase
{
    private ControllerDispatcher $dispatcher;

    private ResponseFactory $responses;

    private Psr17Factory $factory;

    protected function setUp(): void
    {
        $container = new Container();

        $this->factory = new Psr17Factory();

        $this->responses = new ResponseFactory(
            $this->factory,
            $this->factory
        );

        $container->instance(
            ResponseFactory::class,
            $this->responses
        );

        $this->dispatcher = new ControllerDispatcher(
            $container,
            new ArgumentResolver($container),
            $this->responses
        );
    }

    /**
     * @param Closure|string|array{0: string, 1: string} $handler
     * @param array<string, string> $parameters
     */
    private function dispatch(
        Closure|string|array $handler,
        array $parameters = []
    ): ResponseInterface {
        $route = new Route(
            ['GET'],
            '/',
            $handler
        );

        return $this->dispatcher->dispatch(
            new RouteMatch($route, $parameters),
            $this->factory->createServerRequest('GET', '/')
        );
    }

    public function testImplementsDispatcherContract(): void
    {
        self::assertInstanceOf(
            DispatcherInterface::class,
            $this->dispatcher
        );
    }

    public function testPreservesResponseInstance(): void
    {
        $response = $this->responses->text('Home');

        self::assertSame(
            $response,
            $this->dispatch(
                static fn (): ResponseInterface => $response
            )
        );
    }

    public function testNormalizesStringResponse(): void
    {
        $response = $this->dispatch(
            static fn (): string => 'Hello'
        );

        self::assertSame(
            200,
            $response->getStatusCode()
        );

        self::assertSame(
            'Hello',
            (string) $response->getBody()
        );

        self::assertSame(
            'text/plain; charset=UTF-8',
            $response->getHeaderLine('Content-Type')
        );
    }

    public function testNormalizesArrayResponse(): void
    {
        $response = $this->dispatch(
            static fn (): array => ['status' => 'ok']
        );

        self::assertSame(
            '{"status":"ok"}',
            (string) $response->getBody()
        );

        self::assertSame(
            'application/json',
            $response->getHeaderLine('Content-Type')
        );
    }

    public function testNormalizesNullResponse(): void
    {
        $response = $this->dispatch(
            static fn (): null => null
        );

        self::assertSame(
            204,
            $response->getStatusCode()
        );

        self::assertSame(
            '',
            (string) $response->getBody()
        );
    }

    public function testDispatchesInvokableController(): void
    {
        $response = $this->dispatch(
            ExampleController::class
        );

        self::assertSame(
            'Invokable controller',
            (string) $response->getBody()
        );
    }

    public function testDispatchesControllerAction(): void
    {
        $response = $this->dispatch(
            [ExampleController::class, 'show'],
            ['id' => '42']
        );

        self::assertSame(
            '{"id":42}',
            (string) $response->getBody()
        );
    }

    public function testInjectsRequestIntoController(): void
    {
        $response = $this->dispatch(
            [ExampleController::class, 'request']
        );

        self::assertSame(
            'GET',
            (string) $response->getBody()
        );
    }

    public function testInjectsControllerActionDependency(): void
    {
        $response = $this->dispatch(
            [ExampleController::class, 'injected']
        );

        self::assertSame(
            'Action dependency injected',
            (string) $response->getBody()
        );
    }

    public function testNormalizesControllerArray(): void
    {
        $response = $this->dispatch(
            [ExampleController::class, 'data']
        );

        self::assertSame(
            '{"status":"ok"}',
            (string) $response->getBody()
        );
    }

    public function testNormalizesVoidControllerAction(): void
    {
        $response = $this->dispatch(
            [ExampleController::class, 'emptyResponse']
        );

        self::assertSame(
            204,
            $response->getStatusCode()
        );
    }

    public function testRejectsUnknownController(): void
    {
        $this->expectException(
            ControllerDispatchException::class
        );

        $this->dispatch(
            'NonexistentController'
        );
    }

    public function testRejectsUnknownControllerMethod(): void
    {
        $this->expectException(
            ControllerDispatchException::class
        );

        $this->dispatch(
            [ExampleController::class, 'missing']
        );
    }

    public function testRejectsProtectedControllerMethod(): void
    {
        $this->expectException(
            ControllerDispatchException::class
        );

        $this->dispatch(
            [ExampleController::class, 'hidden']
        );
    }

    public function testRejectsStaticControllerMethod(): void
    {
        $this->expectException(
            ControllerDispatchException::class
        );

        $this->dispatch(
            [ExampleController::class, 'staticAction']
        );
    }

    public function testRejectsConstructorDispatch(): void
    {
        $this->expectException(
            ControllerDispatchException::class
        );

        $this->dispatch(
            [ExampleController::class, '__construct']
        );
    }

    public function testRejectsUnsupportedReturnType(): void
    {
        $this->expectException(
            ControllerDispatchException::class
        );

        $this->dispatch(
            [ExampleController::class, 'unsupported']
        );
    }

    public function testPreservesHttpException(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(403);

        $this->dispatch(
            [ExampleController::class, 'forbidden']
        );
    }

    public function testPreservesActionException(): void
    {
        $this->expectException(RuntimeException::class);

        $this->expectExceptionMessage(
            'Controller failure.'
        );

        $this->dispatch(
            static function (): never {
                throw new RuntimeException(
                    'Controller failure.'
                );
            }
        );
    }
}
