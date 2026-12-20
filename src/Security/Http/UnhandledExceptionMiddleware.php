<?php

declare(strict_types=1);

namespace Careminate\Security\Http;

use Careminate\Http\ResponseFactory;
use Careminate\Security\Logging\SecurityEvent;
use Careminate\Security\Logging\SecurityEventLogger;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final readonly class UnhandledExceptionMiddleware implements MiddlewareInterface
{
    public function __construct(
        private ResponseFactory $responses,
        private SecurityEventLogger $logger,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        try {
            return $handler->handle($request);
        } catch (\Throwable) {
            try {
                $this->logger->record(SecurityEvent::UnhandledException, ['status_code' => 500]);
            } catch (\Throwable) {
                // A failing log sink must not expose the original exception.
                // Monitor log availability separately.
            }
            return $this->responses->json(['message' => 'Internal server error.'], 500)
                ->withHeader('Cache-Control', 'no-store');
        }
    }
}
