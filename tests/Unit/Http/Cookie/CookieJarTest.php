<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Http\Cookie;

use Careminate\Http\Cookie\CookieFactory;
use Careminate\Http\Cookie\CookieJar;
use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;

final class CookieJarTest extends TestCase
{
    public function testRead(): void
    {
        $request = (new ServerRequest('GET', '/'))->withCookieParams(['locale' => 'en', 'empty' => '', 'invalid' => ['x']]);
        $jar = new CookieJar();
        self::assertSame('en', $jar->get($request, 'locale'));
        self::assertSame('', $jar->get($request, 'empty', 'fallback'));
        self::assertSame('fallback', $jar->get($request, 'missing', 'fallback'));
        self::assertNull($jar->get($request, 'invalid'));
    }

    public function testSeparateHeaders(): void
    {
        $original = new Response(200, ['Set-Cookie' => 'existing=1']);
        $factory = new CookieFactory();
        $first = $factory->create('a', '1');
        $second = $factory->create('b', '2');
        $updated = (new CookieJar())->attach($original, $first, $second);
        self::assertSame(['existing=1'], $original->getHeader('Set-Cookie'));
        self::assertSame(['existing=1', $first->toHeader(), $second->toHeader()], $updated->getHeader('Set-Cookie'));
    }
}
