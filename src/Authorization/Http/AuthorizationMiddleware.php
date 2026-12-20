<?php

declare(strict_types=1);

namespace Careminate\Authorization\Http;

use Careminate\Authentication\Contract\AuthenticatableInterface;
use Careminate\Authorization\Ability;
use Careminate\Authorization\Contract\GateInterface;
use Careminate\Http\ResponseFactory;
use Careminate\Session\Contract\SessionInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final readonly class AuthorizationMiddleware implements MiddlewareInterface
{
    public function __construct(
        private GateInterface $gate,
        private ResponseFactory $responses,
        private string $ability,
        private ?string $resourceAttribute = null,
        private ?bool $basicChallenge = null,
    ) {
        Ability::validate($ability);
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $identity = $request->getAttribute(AuthenticatableInterface::class);
        if (!$identity instanceof AuthenticatableInterface) {
            $response = $this->responses->json(['message' => 'Authentication required.'], 401)
                ->withHeader('Cache-Control', 'no-store');

            $challenge = $this->basicChallenge
                ?? !($request->getAttribute(SessionInterface::class) instanceof SessionInterface);

            return $challenge
                ? $response->withHeader('WWW-Authenticate', 'Basic realm="Careminate", charset="UTF-8"')
                : $response;
        }

        $resource = null;
        if ($this->resourceAttribute !== null) {
            $resource = $request->getAttribute($this->resourceAttribute);
            if (!is_object($resource)) {
                return $this->forbidden();
            }
        }

        if ($this->gate->denies($identity, $this->ability, $resource)) {
            return $this->forbidden();
        }

        return $handler->handle($request)->withHeader('Cache-Control', 'no-store');
    }

    private function forbidden(): ResponseInterface
    {
        return $this->responses->json(['message' => 'Access denied.'], 403)
            ->withHeader('Cache-Control', 'no-store');
    }
}
