<?php

declare(strict_types=1);

namespace Careminate\Database\Migration;

use Careminate\Database\Migration\Exception\MigrationException;
use Closure;

final class MigrationLock
{
    private readonly string $directory;

    public function __construct(
        string $directory
    ) {
        $resolved = realpath($directory);

        if (
            $resolved === false
            || !is_dir($resolved)
        ) {
            throw new MigrationException(
                'Migration lock directory does not exist.'
            );
        }

        $this->directory = $resolved;
    }

    /**
     * @template T
     *
     * @param Closure(): T $operation
     *
     * @return T
     */
    public function synchronized(
        Closure $operation
    ): mixed {
        $path = $this->directory
            . DIRECTORY_SEPARATOR
            . 'careminate-migrations.lock';

        if (is_link($path)) {
            throw new MigrationException(
                'Invalid migration lock file.'
            );
        }

        $stream = @fopen($path, 'c+b');

        if ($stream === false) {
            throw new MigrationException(
                'Unable to open migration lock.'
            );
        }

        try {
            if (
                !@flock(
                    $stream,
                    LOCK_EX | LOCK_NB
                )
            ) {
                throw new MigrationException(
                    'Another migration operation is running.'
                );
            }

            try {
                return $operation();
            } finally {
                flock($stream, LOCK_UN);
            }
        } finally {
            fclose($stream);
        }
    }
}
