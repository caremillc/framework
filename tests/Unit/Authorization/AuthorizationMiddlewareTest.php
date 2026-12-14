<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Authorization;

use Careminate\Authentication\Contract\AuthenticatableInterface;
use Careminate\Authentication\Identity;
use Careminate\Authorization\Gate;
use Careminate\Authorization\Http\AuthorizationMiddleware;
use Careminate\Authorization\PolicyRegistry;
use Careminate\Http\ResponseFactory;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class AuthorizationMiddlewareTest extends TestCase
{
    private function responseFactory(): ResponseFactory
    {
        $factory = new Psr17Factory();
        return new ResponseFactory($factory, $factory);
    }
    private function request(): ServerRequestInterface
    {
        return new Psr17Factory()->createServerRequest('GET', 'https://example.test/');
    }
    public function testGuestRejected(): void
    {
        $middleware = new AuthorizationMiddleware(new Gate(new PolicyRegistry()), $this->responseFactory(), 'read');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::never())->method('handle');
        self::assertSame(401, $middleware->process($this->request(), $handler)->getStatusCode());
    }
    public function testForbidden(): void
    {
        $middleware = new AuthorizationMiddleware(new Gate(new PolicyRegistry()), $this->responseFactory(), 'read');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::never())->method('handle');
        self::assertSame(403, $middleware->process($this->request()->withAttribute(AuthenticatableInterface::class, new Identity(1)), $handler)->getStatusCode());
    }
    public function testAllowed(): void
    {
        $gate = new Gate(new PolicyRegistry());
        $gate->define('read', static fn (AuthenticatableInterface $identity, ?object $resource): bool => true);
        $middleware = new AuthorizationMiddleware($gate, $this->responseFactory(), 'read');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())->method('handle')->willReturn($this->responseFactory()->create());
        self::assertSame('no-store', $middleware->process($this->request()->withAttribute(AuthenticatableInterface::class, new Identity(1)), $handler)->getHeaderLine('Cache-Control'));
    }
    public function testMissingResourceDeniedEvenWithBroadPermission(): void
    {
        $gate = new Gate(new PolicyRegistry());
        $gate->define('read', static fn (AuthenticatableInterface $identity, ?object $resource): bool => true);
        $middleware = new AuthorizationMiddleware($gate, $this->responseFactory(), 'read', 'resource');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::never())->method('handle');
        self::assertSame(403, $middleware->process($this->request()->withAttribute(AuthenticatableInterface::class, new Identity(1)), $handler)->getStatusCode());
    }
}
