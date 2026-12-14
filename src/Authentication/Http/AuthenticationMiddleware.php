<?php

declare(strict_types=1);

namespace Careminate\Authentication\Http;

use Careminate\Authentication\AuthenticationManager;
use Careminate\Authentication\Contract\AuthenticatableInterface;
use Careminate\Http\ResponseFactory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final readonly class AuthenticationMiddleware implements MiddlewareInterface
{
    public function __construct(private AuthenticationManager $auth, private ResponseFactory $responses)
    {
    }
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (strtolower($request->getUri()->getScheme()) !== 'https') {
            return $this->responses->json(['message' => 'HTTPS required.'], 400)->withHeader('Cache-Control', 'no-store');
        }
        $headers = $request->getHeader('Authorization');
        if (count($headers) !== 1 || strlen($headers[0]) > 2048 || preg_match('/\ABasic ([A-Za-z0-9+\/=]+)\z/iD', $headers[0], $matches) !== 1) {
            return $this->unauthorized();
        }
        $decoded = base64_decode($matches[1], true);
        if ($decoded === false || !str_contains($decoded, ':')) {
            return $this->unauthorized();
        }
        [$login, $password] = explode(':', $decoded, 2);
        $identity = $this->auth->guard()->authenticate($login, $password);
        if ($identity === null) {
            return $this->unauthorized();
        }
        return $handler->handle($request->withoutHeader('Authorization')->withAttribute(AuthenticatableInterface::class, $identity))->withHeader('Cache-Control', 'no-store');
    }
    private function unauthorized(): ResponseInterface
    {
        return $this->responses->json(['message' => 'Authentication required.'], 401)->withHeader('WWW-Authenticate', 'Basic realm="Careminate", charset="UTF-8"')->withHeader('Cache-Control', 'no-store');
    }
}
