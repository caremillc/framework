<?php

declare(strict_types=1);

namespace Careminate\Http\Handler;

use Careminate\Container\Container;
use Careminate\Controller\Contract\DispatcherInterface;
use Careminate\Exception\Contract\ExceptionHandlerInterface;
use Careminate\Http\Middleware\CallableRequestHandler;
use Careminate\Http\Middleware\MiddlewarePipeline;
use Careminate\Routing\Contract\RouterInterface;
use Careminate\Routing\Exception\MethodNotAllowedException;
use Careminate\Routing\Exception\RouteNotFoundException;
use Careminate\Routing\RouteMatch;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class RoutingRequestHandler implements RequestHandlerInterface
{
    public function __construct(
        private readonly RouterInterface $router,
        private readonly ExceptionHandlerInterface $exceptions,
        private readonly DispatcherInterface $dispatcher,
        private readonly Container $container
    ) {
    }

    public function handle(
        ServerRequestInterface $request
    ): ResponseInterface {
        try {
            $match = $this->router->match($request);
        } catch (
            RouteNotFoundException
            | MethodNotAllowedException $exception
        ) {
            return $this->exceptions->handle(
                $exception,
                $request
            );
        }

        $request = $request
            ->withAttribute(
                RouteMatch::class,
                $match
            )
            ->withAttribute(
                'route.parameters',
                $match->parameters()
            );

        $middleware = $match->route()->middleware();

        if ($middleware === []) {
            return $this->dispatcher->dispatch(
                $match,
                $request
            );
        }

        $pipeline = new MiddlewarePipeline(
            $this->container
        );

        foreach ($middleware as $entry) {
            $pipeline->pipe($entry);
        }

        $handler = new CallableRequestHandler(
            fn (
                ServerRequestInterface $request
            ): ResponseInterface =>
                $this->dispatcher->dispatch(
                    $match,
                    $request
                )
        );

        return $pipeline->process(
            $request,
            $handler
        );
    }
}
