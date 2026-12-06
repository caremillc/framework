<?php

declare(strict_types=1);

namespace Careminate\Database\Connector;

use Careminate\Database\Contract\ConnectorInterface;
use Careminate\Database\Exception\ConnectionException;
use PDO;
use PDOException;
use SensitiveParameter;

final class MySqlConnector implements ConnectorInterface
{
    /**
     * @param array<array-key, mixed> $configuration
     */
    public function connect(
        #[SensitiveParameter]
        array $configuration
    ): PDO {
        $host = $configuration['host'] ?? '127.0.0.1';
        $port = $configuration['port'] ?? 3306;
        $database = $configuration['database'] ?? null;
        $username = $configuration['username'] ?? null;
        $password = $configuration['password'] ?? '';

        if (
            !is_string($host)
            || preg_match(
                '/^[a-zA-Z0-9_.:-]+$/D',
                $host
            ) !== 1
        ) {
            throw new ConnectionException(
                'Invalid database host configuration.'
            );
        }

        if (
            !is_int($port)
            || $port < 1
            || $port > 65535
        ) {
            throw new ConnectionException(
                'Invalid database port configuration.'
            );
        }

        if (
            !is_string($database)
            || preg_match(
                '/^[a-zA-Z0-9_-]+$/D',
                $database
            ) !== 1
        ) {
            throw new ConnectionException(
                'Invalid database name configuration.'
            );
        }

        if (
            !is_string($username)
            || trim($username) === ''
            || !is_string($password)
        ) {
            throw new ConnectionException(
                'Invalid database credential configuration.'
            );
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $host,
            $port,
            $database
        );

        try {
            return new PDO(
                $dsn,
                $username,
                $password,
                [
                    PDO::ATTR_ERRMODE =>
                        PDO::ERRMODE_EXCEPTION,

                    PDO::ATTR_DEFAULT_FETCH_MODE =>
                        PDO::FETCH_ASSOC,

                    PDO::ATTR_EMULATE_PREPARES =>
                        false,

                    PDO::ATTR_STRINGIFY_FETCHES =>
                        false,

                    PDO::ATTR_PERSISTENT =>
                        false,
                ]
            );
        } catch (PDOException $exception) {
            throw new ConnectionException(
                'Unable to establish MySQL connection.',
                0,
                $exception
            );
        }
    }
}
