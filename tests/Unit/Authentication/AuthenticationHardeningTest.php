<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Authentication;

use Careminate\Authentication\AuthenticationManager;
use Careminate\Authentication\Contract\GuardInterface;
use Careminate\Authentication\Contract\UserProviderInterface;
use Careminate\Authentication\CredentialGuard;
use Careminate\Authentication\Hashing\PasswordHasher;
use Careminate\Authentication\Http\AuthenticationMiddleware;
use Careminate\Authentication\Identity;
use Careminate\Http\ResponseFactory;
use Careminate\RateLimiting\AuthenticationThrottle;
use Careminate\RateLimiting\RateLimiter;
use Careminate\RateLimiting\Store\ArrayStore;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class AuthenticationHardeningTest extends TestCase
{
    private function middleware(GuardInterface $guard): AuthenticationMiddleware
    {
        $manager = new AuthenticationManager();
        $manager->register('default', $guard);
        $factory = new Psr17Factory();

        return new AuthenticationMiddleware(
            $manager,
            new ResponseFactory($factory, $factory),
            new AuthenticationThrottle(new RateLimiter(new ArrayStore(), static fn (): int => 1000)),
        );
    }

    private function request(string $scheme = 'https', string $login = 'Example@example.test'): ServerRequestInterface
    {
        return new Psr17Factory()
            ->createServerRequest('GET', $scheme . '://example.test/', ['REMOTE_ADDR' => '192.0.2.1'])
            ->withHeader('Authorization', 'Basic ' . base64_encode($login . ':example password'));
    }

    public function testRejectsNulLoginWithoutLookup(): void
    {
        $provider = $this->createMock(UserProviderInterface::class);
        $provider->expects(self::never())->method('retrieveByLogin');
        $guard = new CredentialGuard($provider, new PasswordHasher());

        self::assertNull($guard->authenticate("example\0@example.test", 'example password'));
    }

    public function testLegacyBcryptCannotAcceptTruncatedPassword(): void
    {
        $password = str_repeat('a', 72);
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $hasher = new PasswordHasher();

        self::assertTrue($hasher->verify($password, $hash));
        self::assertFalse($hasher->verify($password . 'suffix', $hash));
        self::assertTrue($hasher->needsRehash($hash));
    }

    public function testBasicAuthenticationThrottlesCanonicalAccount(): void
    {
        $guard = $this->createMock(GuardInterface::class);
        $guard->expects(self::exactly(5))->method('authenticate')
            ->with('example@example.test', 'example password')->willReturn(null);
        $middleware = $this->middleware($guard);
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::never())->method('handle');

        for ($i = 0; $i < 5; $i++) {
            self::assertSame(401, $middleware->process($this->request(), $handler)->getStatusCode());
        }

        $response = $middleware->process($this->request(login: 'EXAMPLE@EXAMPLE.TEST'), $handler);
        self::assertSame(429, $response->getStatusCode());
        self::assertSame('300', $response->getHeaderLine('Retry-After'));
        self::assertSame('no-store', $response->getHeaderLine('Cache-Control'));
    }

    public function testBasicAuthenticationRejectsInsecureTransport(): void
    {
        $guard = $this->createMock(GuardInterface::class);
        $guard->expects(self::never())->method('authenticate');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::never())->method('handle');

        self::assertSame(400, $this->middleware($guard)->process($this->request('http'), $handler)->getStatusCode());
    }

    public function testSuccessfulBasicAuthenticationRemovesCredentials(): void
    {
        $identity = new Identity(7);
        $guard = $this->createStub(GuardInterface::class);
        $guard->method('authenticate')->willReturn($identity);
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())->method('handle')
            ->with(self::callback(static function (ServerRequestInterface $request) use ($identity): bool {
                return !$request->hasHeader('Authorization')
                    && $request->getAttribute(\Careminate\Authentication\Contract\AuthenticatableInterface::class) === $identity;
            }))
            ->willReturn(new Psr17Factory()->createResponse(200));

        $response = $this->middleware($guard)->process($this->request(), $handler);
        self::assertSame(200, $response->getStatusCode());
        self::assertSame('no-store', $response->getHeaderLine('Cache-Control'));
    }
}
