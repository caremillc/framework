<?php

declare(strict_types=1);

namespace Careminate\Localization\Http;

use Careminate\Localization\Contract\LocaleResolverInterface;
use Careminate\Localization\Locale;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final readonly class LocaleMiddleware implements MiddlewareInterface
{
    public function __construct(private LocaleResolverInterface $resolver)
    {
    }
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $locale = new Locale($this->resolver->resolve($request));
        $response = $handler->handle($request->withAttribute(Locale::class, $locale));
        if (!$response->hasHeader('Content-Language')) {
            $response = $response->withHeader('Content-Language', $locale->value);
        }
        foreach (explode(',', $response->getHeaderLine('Vary')) as $field) {
            if (in_array(strtolower(trim($field)), ['*','accept-language'], true)) {
                return $response;
            }
        }
        return $response->withAddedHeader('Vary', 'Accept-Language');
    }
}
