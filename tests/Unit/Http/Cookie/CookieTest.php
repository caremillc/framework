<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Http\Cookie;

use Careminate\Http\Cookie\CookieFactory;
use Careminate\Http\Cookie\CookieOptions;
use Careminate\Http\Cookie\Exception\CookieException;
use Careminate\Http\Cookie\SameSite;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CookieTest extends TestCase
{
    public function testDefaults(): void
    {
        self::assertSame('locale=en; Path=/; Secure; HttpOnly; SameSite=Lax', (new CookieFactory())->create('locale', 'en')->toHeader());
    }

    public function testPersistent(): void
    {
        $cookie = (new CookieFactory(static fn (): int => 0))->create('locale', 'en', 60);
        self::assertStringContainsString('Max-Age=60; Expires=Thu, 01 Jan 1970 00:01:00 GMT', $cookie->toHeader());
    }

    public function testDeletion(): void
    {
        self::assertSame('locale=; Max-Age=0; Expires=Thu, 01 Jan 1970 00:00:00 GMT; Path=/app; Secure; HttpOnly; SameSite=Lax', (new CookieFactory())->expire('locale', new CookieOptions(path: '/app'))->toHeader());
    }

    public function testHostPrefix(): void
    {
        self::assertStringStartsWith('__Host-example=abc;', (new CookieFactory())->create('__Host-example', 'abc')->toHeader());
    }

    public function testHostDomainRejected(): void
    {
        $this->expectException(CookieException::class);
        (new CookieFactory())->create('__Host-example', 'abc', options: new CookieOptions(domain: 'example.com'));
    }

    public function testHostPathRejected(): void
    {
        $this->expectException(CookieException::class);
        (new CookieFactory())->create('__Host-example', 'abc', options: new CookieOptions(path: '/app'));
    }

    public function testSecurePrefixRejected(): void
    {
        $this->expectException(CookieException::class);
        (new CookieFactory())->create('__secure-example', 'abc', options: new CookieOptions(secure: false));
    }

    public function testSameSiteNoneRequiresSecure(): void
    {
        $this->expectException(CookieException::class);
        new CookieOptions(secure: false, sameSite: SameSite::None);
    }

    public function testInvalidPath(): void
    {
        $this->expectException(CookieException::class);
        new CookieOptions(path: '/; Domain=example.com');
    }

    public function testInvalidDomain(): void
    {
        $this->expectException(CookieException::class);
        new CookieOptions(domain: "example.com\r\n");
    }

    public function testInvalidLifetime(): void
    {
        $this->expectException(CookieException::class);
        (new CookieFactory())->create('locale', 'en', 0);
    }

    /** @return iterable<string, array{string, string}> */
    public static function invalidCookies(): iterable
    {
        yield 'empty name' => ['', 'abc'];
        yield 'name separator' => ['a=b', 'abc'];
        yield 'newline' => ['abc', "value\r\n"];
        yield 'semicolon' => ['abc', 'a;b'];
        yield 'space' => ['abc', 'a b'];
        yield 'oversized' => ['abc', str_repeat('x', 4096)];
    }

    #[DataProvider('invalidCookies')]
    public function testInvalidCookie(string $name, string $value): void
    {
        $this->expectException(CookieException::class);
        (new CookieFactory())->create($name, $value);
    }
}
