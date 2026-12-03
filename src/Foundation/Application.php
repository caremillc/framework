<?php

declare(strict_types=1);

namespace Careminate\Foundation;

use InvalidArgumentException;

final class Application
{
    private readonly string $basePath;

    public function __construct(string $basePath)
    {
        $resolved = realpath($basePath);

        if ($resolved === false || !is_dir($resolved)) {
            throw new InvalidArgumentException(
                'The application base path must be an existing directory.'
            );
        }

        $this->basePath = $resolved;
    }

    public function basePath(): string
    {
        return $this->basePath;
    }
}
