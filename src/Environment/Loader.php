<?php

declare(strict_types=1);

namespace Careminate\Environment;

use Dotenv\Dotenv;
use InvalidArgumentException;

final class Loader
{
    /**
     * @param array<string, string>|null $system
     */
    public function load(
        string $directory,
        ?array $system = null,
        string $filename = '.env'
    ): Repository {
        if (!is_dir($directory)) {
            throw new InvalidArgumentException(
                'The environment directory does not exist.'
            );
        }

        $system ??= getenv();

        $values = Dotenv::createArrayBacked(
            $directory,
            $filename
        )->safeLoad();

        return new Repository(
            array_replace(
                $values,
                $system
            )
        );
    }
}
