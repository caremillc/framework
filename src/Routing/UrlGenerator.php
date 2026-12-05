<?php

declare(strict_types=1);

namespace Careminate\Routing;

use Careminate\Routing\Contract\RouterInterface;
use Careminate\Routing\Contract\UrlGeneratorInterface;
use Careminate\Routing\Exception\UrlGenerationException;

final class UrlGenerator implements UrlGeneratorInterface
{
    public function __construct(
        private readonly RouterInterface $router
    ) {
    }

    /**
     * @param array<string, string|int> $parameters
     * @param array<string, scalar|null> $query
     */
    public function route(
        string $name,
        array $parameters = [],
        array $query = []
    ): string {
        $route = $this->router->named($name);

        if ($route === null) {
            throw new UrlGenerationException(
                sprintf(
                    'Named route "%s" does not exist.',
                    $name
                )
            );
        }

        $expected = $route->parameterNames();

        foreach ($expected as $parameter) {
            if (!array_key_exists($parameter, $parameters)) {
                throw new UrlGenerationException(
                    sprintf(
                        'Missing route parameter "%s".',
                        $parameter
                    )
                );
            }
        }

        foreach ($parameters as $parameter => $value) {
            if (!in_array($parameter, $expected, true)) {
                throw new UrlGenerationException(
                    sprintf(
                        'Unexpected route parameter "%s".',
                        $parameter
                    )
                );
            }
        }

        $replacements = [];

        foreach ($parameters as $parameter => $value) {
            $value = (string) $value;

            if (
                $value === ''
                || in_array($value, ['.', '..'], true)
                || preg_match(
                    '~[\x00-\x1F\x7F/\\\\]~',
                    $value
                ) !== 0
            ) {
                throw new UrlGenerationException(
                    sprintf(
                        'Invalid route parameter "%s".',
                        $parameter
                    )
                );
            }

            $replacements['{' . $parameter . '}'] =
                rawurlencode($value);
        }

        $path = strtr(
            $route->path(),
            $replacements
        );

        if (
            str_starts_with($path, '//')
            || str_contains($path, '\\')
        ) {
            throw new UrlGenerationException(
                'Generated route path is not a safe relative URL.'
            );
        }

        if ($route->matchPath($path) === null) {
            throw new UrlGenerationException(
                sprintf(
                    'Generated URL does not satisfy route "%s".',
                    $name
                )
            );
        }

        $queryString = http_build_query(
            $query,
            '',
            '&',
            PHP_QUERY_RFC3986
        );

        return $queryString === ''
            ? $path
            : $path . '?' . $queryString;
    }
}
