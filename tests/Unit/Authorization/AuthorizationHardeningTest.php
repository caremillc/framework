<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Authorization;

use Careminate\Authentication\Contract\AuthenticatableInterface;
use Careminate\Authentication\Identity;
use Careminate\Authorization\Contract\PolicyInterface;
use Careminate\Authorization\Gate;
use Careminate\Authorization\Http\AuthorizationMiddleware;
use Careminate\Authorization\PolicyRegistry;
use Careminate\Http\ResponseFactory;
use Careminate\Session\Contract\SessionInterface;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\RequestHandlerInterface;

final class AuthorizationHardeningTest extends TestCase
{
    public function testSessionGuestDoesNotReceiveBasicChallenge(): void
    {
        $factory = new Psr17Factory();
        $middleware = new AuthorizationMiddleware(new Gate(new PolicyRegistry()), new ResponseFactory($factory, $factory), 'read');
        $request = $factory->createServerRequest('GET', 'https://example.test/')
            ->withAttribute(SessionInterface::class, $this->createStub(SessionInterface::class));
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::never())->method('handle');

        $response = $middleware->process($request, $handler);
        self::assertSame(401, $response->getStatusCode());
        self::assertFalse($response->hasHeader('WWW-Authenticate'));
        self::assertSame('no-store', $response->getHeaderLine('Cache-Control'));
    }

    public function testStatelessGuestRetainsBasicChallenge(): void
    {
        $factory = new Psr17Factory();
        $middleware = new AuthorizationMiddleware(new Gate(new PolicyRegistry()), new ResponseFactory($factory, $factory), 'read');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::never())->method('handle');

        $response = $middleware->process($factory->createServerRequest('GET', 'https://example.test/'), $handler);
        self::assertSame(401, $response->getStatusCode());
        self::assertSame('Basic realm="Careminate", charset="UTF-8"', $response->getHeaderLine('WWW-Authenticate'));
    }

    public function testResourcePolicyDenialCannotBeOverriddenByBroadAbility(): void
    {
        $registry = new PolicyRegistry();
        $registry->register(\stdClass::class, new class () implements PolicyInterface {
            public function allows(AuthenticatableInterface $identity, string $ability, object $resource): bool
            {
                return $ability === 'read' && $identity->identifier() === 42;
            }
        });
        $gate = new Gate($registry);
        $gate->define('read', static fn (AuthenticatableInterface $identity, ?object $resource): bool => true);
        $resource = new \stdClass();

        self::assertTrue($gate->allows(new Identity(42), 'read', $resource));
        self::assertFalse($gate->allows(new Identity(43), 'read', $resource));
    }
}
