<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Http\Middleware;

use Careminate\Http\ResponseFactory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class ExampleMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly ResponseFactory $responses
    ) {
    }

    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler
    ): ResponseInterface {
        if ($request->getAttribute('blocked') === true) {
            return $this->responses->text(
                'Forbidden',
                403
            );
        }

        return $handler->handle(
            $request->withAttribute(
                'middleware.executed',
                true
            )
        )->withHeader(
            'X-Example-Middleware',
            'executed'
        );
    }
}
