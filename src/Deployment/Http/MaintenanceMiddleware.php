<?php

declare(strict_types=1);

namespace Careminate\Deployment\Http;

use Careminate\Deployment\MaintenanceMode;
use Careminate\Http\ResponseFactory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final readonly class MaintenanceMiddleware
    implements MiddlewareInterface
{
    public function __construct(
        private MaintenanceMode $mode,
        private ResponseFactory $responses
    ) {
    }

    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler
    ): ResponseInterface {
        if (!$this->mode->active()) {
            return $handler->handle($request);
        }

        return $this->responses
            ->json(
                ['status' => 'maintenance'],
                503
            )
            ->withHeader(
                'Cache-Control',
                'no-store'
            )
            ->withHeader(
                'Retry-After',
                '60'
            );
    }
}
