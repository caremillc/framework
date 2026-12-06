<?php

declare(strict_types=1);

namespace Careminate\Filesystem;

use Careminate\Filesystem\Exception\InvalidPathException;

final class PathNormalizer
{
    public function normalize(
        string $path,
        bool $allowRoot = false
    ): string {
        $path = str_replace('\\', '/', $path);

        if ($path === '' && $allowRoot) {
            return '';
        }

        if (
            $path === ''
            || str_starts_with($path, '/')
            || preg_match(
                '/[\x00-\x1F\x7F:]/',
                $path
            ) !== 0
        ) {
            throw new InvalidPathException(
                'Invalid relative filesystem path.'
            );
        }

        $segments = explode('/', $path);

        foreach ($segments as $segment) {
            $this->validateSegment($segment);
        }

        return implode('/', $segments);
    }

    private function validateSegment(
        string $segment
    ): void {
        if (
            $segment === ''
            || $segment === '.'
            || $segment === '..'
            || strlen($segment) > 255
            || str_ends_with($segment, '.')
            || str_ends_with($segment, ' ')
            || preg_match(
                '/[<>"|?*]/',
                $segment
            ) !== 0
        ) {
            throw new InvalidPathException(
                'Invalid filesystem path segment.'
            );
        }

        if (
            preg_match(
                '/^(?:CON|PRN|AUX|NUL|COM[1-9¹²³]|LPT[1-9¹²³])(?:\.|$)/iu',
                $segment
            ) !== 0
        ) {
            throw new InvalidPathException(
                'Reserved filesystem path segment.'
            );
        }
    }
}
