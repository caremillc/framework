<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Session;

use Careminate\Authentication\Contract\GuardInterface;
use Careminate\Authentication\Identity;
use Careminate\RateLimiting\AuthenticationThrottle;
use Careminate\RateLimiting\Exception\RateLimitExceededException;
use Careminate\RateLimiting\RateLimiter;
use Careminate\RateLimiting\Store\ArrayStore;
use Careminate\Security\Csrf\CsrfTokenManager;
use Careminate\Session\Contract\IdentityResolverInterface;
use Careminate\Session\SessionAuthentication;
use Careminate\Session\SessionManager;
use Careminate\Session\SessionOptions;
use Careminate\Tests\Fixtures\Session\MemoryStore;
use PHPUnit\Framework\TestCase;

final class SessionAuthenticationHardeningTest extends TestCase
{
    private MemoryStore $store;
    private SessionManager $sessions;

    protected function setUp(): void
    {
        $this->store = new MemoryStore();
        $this->sessions = new SessionManager($this->store, new SessionOptions(idleSeconds: 10, absoluteSeconds: 30));
    }

    public function testLoginAndLogoutRotateSessionAndDiscardCsrfToken(): void
    {
        $identity = new Identity(42);
        $resolver = $this->createStub(IdentityResolverInterface::class);
        $resolver->method('resolve')->willReturn($identity);
        $guard = $this->createStub(GuardInterface::class);
        $guard->method('authenticate')->willReturn($identity);

        $auth = new SessionAuthentication($resolver);
        $tokens = new CsrfTokenManager();
        $session = $this->sessions->start(100);
        $session->put('prelogin', 'discard');
        $oldToken = $tokens->token($session);

        self::assertTrue($auth->login($session, $guard, 'example@example.test', 'password'));
        self::assertSame(1, $this->store->rotations);
        self::assertNull($session->get('prelogin'));
        self::assertFalse($tokens->verify($session, $oldToken));
        self::assertSame(42, $auth->identity($session)?->identifier());
        $newToken = $tokens->token($session);
        self::assertNotSame($oldToken, $newToken);

        $auth->logout($session);
        self::assertSame(2, $this->store->rotations);
        self::assertFalse($tokens->verify($session, $newToken));
        self::assertNull($auth->identity($session));
    }

    public function testDisabledAccountCannotEstablishSession(): void
    {
        $guard = $this->createStub(GuardInterface::class);
        $guard->method('authenticate')->willReturn(new Identity(42));
        $resolver = $this->createStub(IdentityResolverInterface::class);
        $resolver->method('resolve')->willReturn(null);
        $auth = new SessionAuthentication($resolver);
        $session = $this->sessions->start(100);

        self::assertFalse($auth->login($session, $guard, 'example@example.test', 'password'));
        self::assertSame(0, $this->store->rotations);
        self::assertNull($auth->identity($session));
    }

    public function testRevokedIdentityInvalidatesExistingSession(): void
    {
        $resolver = $this->createStub(IdentityResolverInterface::class);
        $resolver->method('resolve')->willReturn(null);
        $session = $this->sessions->start(100);
        $session->put('_careminate_identity', 42);
        $session->put('private', 'discard');

        self::assertNull(new SessionAuthentication($resolver)->identity($session));
        self::assertNull($session->get('private'));
        self::assertSame(1, $this->store->rotations);
    }

    public function testMalformedIdentityInvalidatesSessionWithoutResolver(): void
    {
        $resolver = $this->createMock(IdentityResolverInterface::class);
        $resolver->expects(self::never())->method('resolve');
        $session = $this->sessions->start(100);
        $session->put('_careminate_identity', ['invalid']);

        self::assertNull(new SessionAuthentication($resolver)->identity($session));
        self::assertSame(1, $this->store->rotations);
    }

    public function testExpiredSessionCannotResolveIdentity(): void
    {
        $resolver = $this->createMock(IdentityResolverInterface::class);
        $resolver->expects(self::never())->method('resolve');
        $session = $this->sessions->start(100);
        $session->put('_careminate_identity', 42);
        $session->save();

        self::assertNull(new SessionAuthentication($resolver)->identity($this->sessions->start(110)));
        self::assertSame(1, $this->store->rotations);
    }

    public function testThrottledLoginStopsBeforeCredentialVerification(): void
    {
        $guard = $this->createMock(GuardInterface::class);
        $guard->expects(self::exactly(5))->method('authenticate')->willReturn(null);
        $resolver = $this->createMock(IdentityResolverInterface::class);
        $resolver->expects(self::never())->method('resolve');
        $auth = new SessionAuthentication($resolver);
        $throttle = new AuthenticationThrottle(new RateLimiter(new ArrayStore(), static fn (): int => 1000));
        $session = $this->sessions->start(100);

        for ($i = 0; $i < 5; $i++) {
            self::assertFalse($auth->loginThrottled($session, $guard, $throttle, 'client', 'example@example.test', 'wrong'));
        }

        self::assertSame(0, $this->store->rotations);
        $this->expectException(RateLimitExceededException::class);
        $auth->loginThrottled($session, $guard, $throttle, 'client', 'EXAMPLE@example.test', 'wrong');
    }

    public function testResolverIdentifierTypeMustMatchExactly(): void
    {
        $resolver = $this->createStub(IdentityResolverInterface::class);
        $resolver->method('resolve')->willReturn(new Identity('42'));
        $session = $this->sessions->start(100);
        $session->put('_careminate_identity', 42);

        self::assertNull(new SessionAuthentication($resolver)->identity($session));
        self::assertSame(1, $this->store->rotations);
    }
}
