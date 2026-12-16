<?php

declare(strict_types=1);

namespace Careminate\Http\Cookie;

use Careminate\Http\Cookie\Contract\CookieJarInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class CookieJar implements CookieJarInterface
{
    public function get(ServerRequestInterface $request, string $name, ?string $default = null): ?string
    {
        Cookie::validateName($name);
        $value = $request->getCookieParams()[$name] ?? null;
        return is_string($value) ? $value : $default;
    }

    public function attach(ResponseInterface $response, Cookie ...$cookies): ResponseInterface
    {
        foreach ($cookies as $cookie) {
            $response = $response->withAddedHeader('Set-Cookie', $cookie->toHeader());
        }
        return $response;
    }
}
