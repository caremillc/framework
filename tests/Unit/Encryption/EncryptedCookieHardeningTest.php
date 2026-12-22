<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Encryption;

use Careminate\Encryption\Encrypter;
use Careminate\Encryption\EncryptionKey;
use Careminate\Encryption\Exception\DecryptionException;
use Careminate\Encryption\Http\EncryptedCookies;
use Careminate\Encryption\KeyRing;
use Careminate\Http\Cookie\CookieFactory;
use Careminate\Http\Cookie\CookieJar;
use Careminate\Http\Cookie\CookieOptions;
use Careminate\Http\Cookie\Exception\CookieException;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;

final class EncryptedCookieHardeningTest extends TestCase
{
    private Encrypter $encrypter;

    protected function setUp(): void
    {
        $this->encrypter = new Encrypter(new KeyRing(EncryptionKey::generate('active')));
    }

    private function cookies(int $now = 1000): EncryptedCookies
    {
        $clock = static fn (): int => $now;
        return new EncryptedCookies($this->encrypter, new CookieFactory($clock), new CookieJar(), $clock);
    }

    private function request(string $name, string $value): \Psr\Http\Message\ServerRequestInterface
    {
        return (new ServerRequest('GET', 'https://example.test/'))->withCookieParams([$name => $value]);
    }

    public function testLegacyFormatRemainsCompatible(): void
    {
        $payload = $this->encrypter->encrypt('dark', 'cookie:theme');
        self::assertSame('dark', $this->cookies()->get($this->request('theme', $payload), 'theme'));
    }

    public function testWrongCookieNameIsRejected(): void
    {
        $cookie = $this->cookies()->create('theme', 'dark');
        $this->expectException(DecryptionException::class);
        $this->cookies()->get($this->request('locale', $cookie->value), 'locale');
    }

    public function testOptionalReaderRejectsTamperedCookie(): void
    {
        self::assertNull($this->cookies()->getOrNull($this->request('theme', 'invalid'), 'theme'));
    }

    public function testOversizedCookieRejectedBeforeDecryption(): void
    {
        $this->expectException(DecryptionException::class);
        $this->cookies()->get($this->request('theme', str_repeat('x', 4097)), 'theme');
    }

    public function testInsecureOptionsRejected(): void
    {
        $this->expectException(CookieException::class);
        $this->cookies()->create('theme', 'dark', options: new CookieOptions(secure: false));
    }

    public function testScriptReadableOptionsRejected(): void
    {
        $this->expectException(CookieException::class);
        $this->cookies()->createExpiring('theme', 'dark', 30, new CookieOptions(httpOnly: false));
    }

    public function testAuthenticatedExpiryBoundary(): void
    {
        $cookie = $this->cookies()->createExpiring('__Host-theme', 'dark:blue', 30);
        $request = $this->request('__Host-theme', $cookie->value);
        self::assertSame('dark:blue', $this->cookies(1029)->getExpiring($request, '__Host-theme'));
        self::assertNull($this->cookies(1030)->getExpiring($request, '__Host-theme'));
        self::assertStringContainsString('Secure; HttpOnly; SameSite=Lax', $cookie->toHeader());
    }

    public function testExpiringReaderCannotDowngradeToLegacyPayload(): void
    {
        $cookie = $this->cookies()->create('theme', 'dark', 30);
        self::assertNull($this->cookies()->getExpiring($this->request('theme', $cookie->value), 'theme'));
    }
}
