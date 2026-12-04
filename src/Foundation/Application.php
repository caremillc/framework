<?php

declare(strict_types=1);

namespace Careminate\Foundation;

use InvalidArgumentException;

final class Application
{
    # The base path of the application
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

    # Get the base path of the application
    public function basePath(): string
    {
        return $this->basePath;
    }
}
