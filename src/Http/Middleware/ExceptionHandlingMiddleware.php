<?php

declare(strict_types=1);

namespace Careminate\Http\Middleware;

use Careminate\Exception\Contract\ExceptionHandlerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Throwable;

final class ExceptionHandlingMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly ExceptionHandlerInterface $exceptions
    ) {
    }

    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler
    ): ResponseInterface {
        try {
            return $handler->handle($request);
        } catch (Throwable $exception) {
            return $this->exceptions->handle(
                $exception,
                $request
            );
        }
    }
}
