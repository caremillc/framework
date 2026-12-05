<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Routing;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class RouteHeaderMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly string $value = 'executed'
    ) {
    }

    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler
    ): ResponseInterface {
        return $handler->handle($request)
            ->withAddedHeader(
                'X-Route-Middleware',
                $this->value
            );
    }
}
