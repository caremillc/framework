<?php

declare(strict_types=1);

namespace Careminate\Http\Handler;

use Careminate\Exception\Contract\ExceptionHandlerInterface;
use Careminate\Routing\Contract\RouterInterface;
use Careminate\Routing\Exception\MethodNotAllowedException;
use Careminate\Routing\Exception\RouteNotFoundException;
use Careminate\Routing\RouteMatch;
use Closure;
use LogicException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class RoutingRequestHandler implements RequestHandlerInterface
{
    public function __construct(
        private readonly RouterInterface $router,
        private readonly ExceptionHandlerInterface $exceptions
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
            ->withAttribute(RouteMatch::class, $match)
            ->withAttribute(
                'route.parameters',
                $match->parameters()
            );

        $handler = $match->route()->handler();

        if (!$handler instanceof Closure) {
            throw new LogicException(
                'Controller dispatch is not implemented.'
            );
        }

        $response = $handler(
            $request,
            $match->parameters()
        );

        if (!$response instanceof ResponseInterface) {
            throw new LogicException(
                'Route handlers must return a PSR-7 response.'
            );
        }

        return $response;
    }
}
