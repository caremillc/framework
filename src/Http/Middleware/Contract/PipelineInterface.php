<?php

declare(strict_types=1);

namespace Careminate\Http\Middleware\Contract;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

interface PipelineInterface
{
    /**
     * @param MiddlewareInterface|class-string<MiddlewareInterface> $middleware
     */
    public function pipe(
        MiddlewareInterface|string $middleware
    ): void;

    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler
    ): ResponseInterface;

    /**
     * @return list<MiddlewareInterface|class-string<MiddlewareInterface>>
     */
    public function middleware(): array;
}
