<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Security\Csrf;

use Careminate\Security\Csrf\CsrfTokenManager;
use Careminate\Session\Session;
use Careminate\Session\SessionManager;
use Careminate\Session\SessionOptions;
use Careminate\Tests\Fixtures\Session\MemoryStore;
use PHPUnit\Framework\TestCase;

final class CsrfTokenManagerTest extends TestCase
{
    private function session(): Session
    {
        return new SessionManager(new MemoryStore(), new SessionOptions())->start(1000);
    }

    public function testTokenFormatAndReuse(): void
    {
        $session = $this->session();
        $tokens = new CsrfTokenManager();
        $token = $tokens->token($session);
        self::assertMatchesRegularExpression('/\\A[0-9a-f]{64}\\z/', $token);
        self::assertSame($token, $tokens->token($session));
    }

    public function testVerificationDoesNotGenerateToken(): void
    {
        $session = $this->session();
        self::assertFalse(new CsrfTokenManager()->verify($session, str_repeat('a', 64)));
        self::assertNull($session->get('_careminate_csrf'));
    }

    public function testRejectsInvalidValues(): void
    {
        $session = $this->session();
        $tokens = new CsrfTokenManager();
        $token = $tokens->token($session);
        self::assertTrue($tokens->verify($session, $token));
        foreach ([null, [], 123, '', $token . ' ', str_repeat('z', 64)] as $candidate) {
            self::assertFalse($tokens->verify($session, $candidate));
        }
    }

    public function testRegeneration(): void
    {
        $session = $this->session();
        $tokens = new CsrfTokenManager();
        $old = $tokens->token($session);
        $new = $tokens->regenerate($session);
        self::assertNotSame($old, $new);
        self::assertFalse($tokens->verify($session, $old));
        self::assertTrue($tokens->verify($session, $new));
    }

    public function testInvalidation(): void
    {
        $session = $this->session();
        $tokens = new CsrfTokenManager();
        $old = $tokens->token($session);
        $session->invalidate();
        self::assertFalse($tokens->verify($session, $old));
    }

    public function testSeparateSessions(): void
    {
        $tokens = new CsrfTokenManager();
        $first = $this->session();
        $second = $this->session();
        $token = $tokens->token($first);
        $tokens->token($second);
        self::assertFalse($tokens->verify($second, $token));
    }

    public function testPersistence(): void
    {
        $manager = new SessionManager(new MemoryStore(), new SessionOptions());
        $tokens = new CsrfTokenManager();
        $session = $manager->start(1000);
        $token = $tokens->token($session);
        $session->save();
        $next = $manager->start(1001);
        self::assertTrue($tokens->verify($next, $token));
    }
}
