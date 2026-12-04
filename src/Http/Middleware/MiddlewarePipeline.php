<?php

declare(strict_types=1);

namespace Careminate\Http\Middleware;

use Careminate\Container\Container;
use Careminate\Http\Middleware\Contract\PipelineInterface;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class MiddlewarePipeline implements
    PipelineInterface,
    MiddlewareInterface
{
    /**
     * @var list<MiddlewareInterface|class-string<MiddlewareInterface>>
     */
    private array $middleware = [];

    public function __construct(
        private readonly Container $container
    ) {
    }

    /**
     * @param MiddlewareInterface|class-string<MiddlewareInterface> $middleware
     */
    public function pipe(
        MiddlewareInterface|string $middleware
    ): void {
        if ($middleware === $this) {
            throw new InvalidArgumentException(
                'A middleware pipeline cannot contain itself.'
            );
        }

        $this->middleware[] = $middleware;
    }

    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler
    ): ResponseInterface {
        return new MiddlewareDispatcher(
            $this->container,
            $this->middleware,
            $handler
        )->handle($request);
    }

    /**
     * @return list<MiddlewareInterface|class-string<MiddlewareInterface>>
     */
    public function middleware(): array
    {
        return $this->middleware;
    }
}
