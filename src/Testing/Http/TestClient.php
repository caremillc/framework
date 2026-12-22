<?php

declare(strict_types=1);

namespace Careminate\Testing\Http;

use Careminate\Http\Contract\RequestFactoryInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final readonly class TestClient
{
    public function __construct(private RequestHandlerInterface $handler, private RequestFactoryInterface $requests)
    {
    }
    public function send(ServerRequestInterface $request): TestResponse
    {
        return new TestResponse($this->handler->handle($request));
    }
    /** @param array<string, string> $headers */
    public function request(string $method, string $uri, array $headers = []): TestResponse
    {
        $request = $this->requests->create($method, $uri);
        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }
        return $this->send($request);
    }
}
