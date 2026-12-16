<?php

declare(strict_types=1);

namespace Careminate\Http\Cookie\Contract;

use Careminate\Http\Cookie\Cookie;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

interface CookieJarInterface
{
    public function get(ServerRequestInterface $request, string $name, ?string $default = null): ?string;
    public function attach(ResponseInterface $response, Cookie ...$cookies): ResponseInterface;
}
