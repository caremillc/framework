<?php

declare(strict_types=1);

namespace Careminate\Http\Middleware;

use Careminate\Container\Container;
use Careminate\Http\Middleware\Exception\MiddlewareResolutionException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Throwable;

/**
 * @internal
 */
final class MiddlewareDispatcher implements RequestHandlerInterface
{
    /**
     * @param list<MiddlewareInterface|class-string<MiddlewareInterface>> $middleware
     */
    public function __construct(
        private readonly Container $container,
        private readonly array $middleware,
        private readonly RequestHandlerInterface $terminal,
        private readonly int $position = 0
    ) {
    }

    public function handle(
        ServerRequestInterface $request
    ): ResponseInterface {
        if (!isset($this->middleware[$this->position])) {
            return $this->terminal->handle($request);
        }

        $middleware = $this->resolve(
            $this->middleware[$this->position]
        );

        $next = new self(
            $this->container,
            $this->middleware,
            $this->terminal,
            $this->position + 1
        );

        return $middleware->process(
            $request,
            $next
        );
    }

    /**
     * @param MiddlewareInterface|class-string<MiddlewareInterface> $middleware
     */
    private function resolve(
        MiddlewareInterface|string $middleware
    ): MiddlewareInterface {
        if ($middleware instanceof MiddlewareInterface) {
            return $middleware;
        }

        try {
            return $this->container->make($middleware);
        } catch (Throwable $exception) {
            throw new MiddlewareResolutionException(
                sprintf(
                    'Failed to resolve middleware "%s".',
                    $middleware
                ),
                0,
                $exception
            );
        }
    }
}
