<?php

declare(strict_types=1);

namespace Careminate\Http;

use Careminate\Http\Contract\RequestFactoryInterface;
use Nyholm\Psr7Server\ServerRequestCreator;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UriInterface;

final class RequestFactory implements RequestFactoryInterface
{
    public function __construct(
        private readonly ServerRequestFactoryInterface $factory,
        private readonly ServerRequestCreator $creator
    ) {
    }

    public function capture(): ServerRequestInterface
    {
        return $this->creator->fromGlobals();
    }

    /**
     * @param array<string, mixed> $serverParams
     */
    public function create(
        string $method,
        string|UriInterface $uri,
        array $serverParams = []
    ): ServerRequestInterface {
        return $this->factory->createServerRequest(
            $method,
            $uri,
            $serverParams
        );
    }
}
