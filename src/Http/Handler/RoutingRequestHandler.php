<?php

declare(strict_types=1);

namespace Careminate\Http\Handler;

use Careminate\Http\ResponseFactory;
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
        private readonly ResponseFactory $responses
    ) {
    }

    public function handle(
        ServerRequestInterface $request
    ): ResponseInterface {
        try {
            $match = $this->router->match($request);
        } catch (RouteNotFoundException) {
            return $this->responses->text(
                '404 Not Found',
                404
            );
        } catch (MethodNotAllowedException $exception) {
            return $this->responses->text(
                '405 Method Not Allowed',
                405
            )->withHeader(
                'Allow',
                implode(
                    ', ',
                    $exception->allowedMethods()
                )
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
