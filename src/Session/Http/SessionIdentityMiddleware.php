<?php

declare(strict_types=1);

namespace Careminate\Session\Http;

use Careminate\Authentication\Contract\AuthenticatableInterface;
use Careminate\Session\Contract\SessionInterface;
use Careminate\Session\Exception\SessionException;
use Careminate\Session\SessionAuthentication;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final readonly class SessionIdentityMiddleware implements MiddlewareInterface
{
    public function __construct(private SessionAuthentication $auth)
    {
    }
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $session = $request->getAttribute(SessionInterface::class);
        if (!$session instanceof SessionInterface) {
            throw new SessionException('Session middleware required.');
        }
        return $handler->handle($request->withAttribute(AuthenticatableInterface::class, $this->auth->identity($session)));
    }
}
