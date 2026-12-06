<?php

declare(strict_types=1);

namespace Careminate\Database\Connector;

use Careminate\Database\Contract\ConnectorInterface;
use Careminate\Database\Exception\ConnectionException;
use PDO;
use PDOException;

final class SqliteConnector implements ConnectorInterface
{
    /**
     * @param array<array-key, mixed> $configuration
     */
    public function connect(
        array $configuration
    ): PDO {
        $database = $configuration['database'] ?? null;

        if (
            !is_string($database)
            || trim($database) === ''
            || str_contains($database, "\0")
        ) {
            throw new ConnectionException(
                'Invalid SQLite database configuration.'
            );
        }

        if (
            $database !== ':memory:'
            && !$this->isAbsolutePath($database)
        ) {
            throw new ConnectionException(
                'SQLite database path must be absolute.'
            );
        }

        if (
            $database !== ':memory:'
            && !is_dir(dirname($database))
        ) {
            throw new ConnectionException(
                'SQLite database directory does not exist.'
            );
        }

        try {
            $pdo = new PDO(
                'sqlite:' . $database,
                null,
                null,
                [
                    PDO::ATTR_ERRMODE =>
                        PDO::ERRMODE_EXCEPTION,

                    PDO::ATTR_DEFAULT_FETCH_MODE =>
                        PDO::FETCH_ASSOC,

                    PDO::ATTR_STRINGIFY_FETCHES =>
                        false,

                    PDO::ATTR_PERSISTENT =>
                        false,
                ]
            );

            $pdo->exec('PRAGMA foreign_keys = ON');

            $pdo->exec('PRAGMA busy_timeout = 5000');

            return $pdo;
        } catch (PDOException $exception) {
            throw new ConnectionException(
                'Unable to establish SQLite connection.',
                0,
                $exception
            );
        }
    }

    private function isAbsolutePath(
        string $path
    ): bool {
        $path = str_replace('\\', '/', $path);

        if (PHP_OS_FAMILY === 'Windows') {
            return preg_match(
                '~^[a-zA-Z]:/~D',
                $path
            ) === 1;
        }

        return str_starts_with($path, '/');
    }
}
