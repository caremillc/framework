<?php

declare(strict_types=1);

namespace Careminate\Http\Middleware;

use Careminate\Http\ResponseFactory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final readonly class RequestSizeMiddleware implements MiddlewareInterface
{
    public function __construct(private RequestSizePolicy $policy, private ResponseFactory $responses)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $status = $this->policy->rejection(
            array_values($request->getHeader('Content-Length')),
            $request->getBody()->getSize(),
            $request->hasHeader('Transfer-Encoding')
        );
        if ($status === null) {
            return $handler->handle($request);
        }
        return $this->responses->json(['message' => match ($status) {
            400 => 'Invalid request framing.',
            411 => 'Request body length unavailable.',
            default => 'Request body too large.',
        }], $status)->withHeader('Cache-Control', 'no-store');
    }
}
