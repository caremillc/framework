<?php

declare(strict_types=1);

namespace Careminate\RateLimiting\Http;

use Careminate\Http\ResponseFactory;
use Careminate\RateLimiting\Contract\RateLimiterInterface;
use Careminate\RateLimiting\RateLimit;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final readonly class ThrottleMiddleware implements MiddlewareInterface
{
    public function __construct(private RateLimiterInterface $limiter, private ResponseFactory $responses, private ClientIdentifier $clients, private string $bucket, private RateLimit $limit)
    {
        if (preg_match('/\A[a-zA-Z0-9._-]{1,64}\z/', $bucket) !== 1) {
            throw new \InvalidArgumentException('Invalid throttle bucket.');
        }
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $result = $this->limiter->consume('http:' . $this->bucket . ':' . $this->clients->resolve($request), $this->limit);
        if (!$result->allowed) {
            return $this->responses->json(['message' => 'Too many requests.'], 429)
                ->withHeader('Retry-After', (string) $result->retryAfter)
                ->withHeader('Cache-Control', 'no-store');
        }
        return $handler->handle($request);
    }
}
