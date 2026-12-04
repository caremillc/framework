<?php

declare(strict_types=1);

namespace Careminate\Http\Contract;

use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UriInterface;

interface RequestFactoryInterface
{
    /**
     * Capture an incoming HTTP request.
     */
    public function capture(): ServerRequestInterface;

    /**
     * Create a server request programmatically.
     *
     * @param array<string, mixed> $serverParams
     */
    public function create(
        string $method,
        string|UriInterface $uri,
        array $serverParams = []
    ): ServerRequestInterface;
}
