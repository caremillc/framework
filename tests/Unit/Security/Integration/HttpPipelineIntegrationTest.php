<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Security\Integration;

use Careminate\Http\Middleware\RequestSizeMiddleware;
use Careminate\Http\Middleware\RequestSizePolicy;
use Careminate\Http\Middleware\SecurityHeadersMiddleware;
use Careminate\Http\ResponseFactory;
use Careminate\Security\Http\UnhandledExceptionMiddleware;
use Careminate\Security\Logging\SecurityEventLogger;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\NullLogger;

final class HttpPipelineIntegrationTest extends TestCase
{
    private function wrap(MiddlewareInterface $middleware, RequestHandlerInterface $next): RequestHandlerInterface
    {
        return new class ($middleware, $next) implements RequestHandlerInterface {
            public function __construct(private MiddlewareInterface $middleware, private RequestHandlerInterface $next)
            {
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return $this->middleware->process($request, $this->next);
            }
        };
    }

    private function stack(Psr17Factory $factory, RequestHandlerInterface $handler): RequestHandlerInterface
    {
        $responses = new ResponseFactory($factory, $factory);
        return $this->wrap(new SecurityHeadersMiddleware(), $this->wrap(
            new UnhandledExceptionMiddleware($responses, new SecurityEventLogger(new NullLogger())),
            $this->wrap(new RequestSizeMiddleware(new RequestSizePolicy(8), $responses), $handler),
        ));
    }

    public function testOversizedRequestKeepsSecurityHeadersAndShortCircuits(): void
    {
        $factory = new Psr17Factory();
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::never())->method('handle');
        $request = $factory->createServerRequest('POST', 'https://example.invalid/')
            ->withBody($factory->createStream('123456789'))->withHeader('Content-Length', '9');
        $response = $this->stack($factory, $handler)->handle($request);
        self::assertSame(413, $response->getStatusCode());
        self::assertSame('nosniff', $response->getHeaderLine('X-Content-Type-Options'));
        self::assertSame('no-store', $response->getHeaderLine('Cache-Control'));
    }

    public function testEscapingExceptionKeepsSecurityHeadersAndHidesSecret(): void
    {
        $factory = new Psr17Factory();
        $handler = $this->createStub(RequestHandlerInterface::class);
        $handler->method('handle')->willThrowException(new \RuntimeException('fixture-secret'));
        $request = $factory->createServerRequest('POST', 'https://example.invalid/')
            ->withBody($factory->createStream('ok'))->withHeader('Content-Length', '2');
        $response = $this->stack($factory, $handler)->handle($request);
        self::assertSame(500, $response->getStatusCode());
        self::assertSame('DENY', $response->getHeaderLine('X-Frame-Options'));
        self::assertSame('no-store', $response->getHeaderLine('Cache-Control'));
        self::assertStringNotContainsString('fixture-secret', (string) $response->getBody());
    }
}
