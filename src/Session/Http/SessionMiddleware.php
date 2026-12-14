<?php

declare(strict_types=1);

namespace Careminate\Session\Http;

use Careminate\Session\Contract\SessionInterface;
use Careminate\Session\SessionManager;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final readonly class SessionMiddleware implements MiddlewareInterface
{
    public function __construct(private SessionManager $sessions)
    {
    }
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $session = $this->sessions->start();
        try {
            $response = $handler->handle($request->withAttribute(SessionInterface::class, $session));
            $session->save();
            return $response->withHeader('Cache-Control', 'no-store');
        } finally {
            $session->abort();
        }
    }
}
