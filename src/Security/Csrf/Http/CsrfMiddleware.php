<?php

declare(strict_types=1);

namespace Careminate\Security\Csrf\Http;

use Careminate\Http\ResponseFactory;
use Careminate\Security\Csrf\Contract\CsrfTokenManagerInterface;
use Careminate\Session\Contract\SessionInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final readonly class CsrfMiddleware implements MiddlewareInterface
{
    public function __construct(
        private CsrfTokenManagerInterface $tokens,
        private ResponseFactory $responses
    ) {
    }

    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler
    ): ResponseInterface {
        $session = $request->getAttribute(
            SessionInterface::class
        );

        if (!$session instanceof SessionInterface) {
            return $this->reject();
        }

        if (
            in_array(
                $request->getMethod(),
                ['GET', 'HEAD', 'OPTIONS'],
                true
            )
        ) {
            return $handler->handle($request)
                ->withHeader('Cache-Control', 'no-store');
        }

        $headers = $request->getHeader('X-CSRF-Token');

        $body = $request->getParsedBody();

        $hasField = is_array($body)
            && array_key_exists('_token', $body);

        $field = $hasField
            ? $body['_token']
            : null;

        if (count($headers) > 1 || is_object($body)) {
            return $this->reject();
        }

        if ($hasField && !is_string($field)) {
            return $this->reject();
        }

        $header = $headers[0] ?? null;

        if (
            $header !== null
            && $hasField
            && $header !== $field
        ) {
            return $this->reject();
        }

        if (
            !$this->tokens->verify(
                $session,
                $header ?? $field
            )
        ) {
            return $this->reject();
        }

        return $handler->handle($request)
            ->withHeader('Cache-Control', 'no-store');
    }

    private function reject(): ResponseInterface
    {
        return $this->responses->json(
            ['message' => 'Invalid CSRF token.'],
            403
        )->withHeader('Cache-Control', 'no-store');
    }
}
