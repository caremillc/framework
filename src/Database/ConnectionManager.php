<?php

declare(strict_types=1);

namespace Careminate\Database;

use Careminate\Config\Contract\RepositoryInterface;
use Careminate\Database\Connector\MySqlConnector;
use Careminate\Database\Connector\SqliteConnector;
use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\Contract\ConnectionManagerInterface;
use Careminate\Database\Exception\ConnectionException;

final class ConnectionManager implements ConnectionManagerInterface
{
    /**
     * @var array<string, ConnectionInterface>
     */
    private array $connections = [];

    public function __construct(
        private readonly RepositoryInterface $config
    ) {
    }

    public function connection(
        ?string $name = null
    ): ConnectionInterface {
        $name ??= $this->defaultConnection();

        if (
            preg_match(
                '/^[a-zA-Z0-9_-]+$/D',
                $name
            ) !== 1
        ) {
            throw new ConnectionException(
                'Invalid database connection name.'
            );
        }

        return $this->connections[$name]
            ??= $this->createConnection($name);
    }

    public function disconnect(
        ?string $name = null
    ): void {
        $name ??= $this->defaultConnection();

        if (isset($this->connections[$name])) {
            $this->connections[$name]->disconnect();
        }
    }

    public function disconnectAll(): void
    {
        foreach ($this->connections as $connection) {
            $connection->disconnect();
        }
    }

    private function defaultConnection(): string
    {
        $name = $this->config->get(
            'database.default',
            'sqlite'
        );

        if (!is_string($name)) {
            throw new ConnectionException(
                'Default database connection must be a string.'
            );
        }

        return $name;
    }

    private function createConnection(
        string $name
    ): ConnectionInterface {
        $configuration = $this->config->get(
            'database.connections.' . $name
        );

        if (!is_array($configuration)) {
            throw new ConnectionException(
                sprintf(
                    'Database connection "%s" is not configured.',
                    $name
                )
            );
        }

        $driver = $configuration['driver'] ?? null;

        $connector = match ($driver) {
            'mysql' => new MySqlConnector(),
            'sqlite' => new SqliteConnector(),

            default => throw new ConnectionException(
                'Unsupported database connection driver.'
            ),
        };

        return new Connection(
            $name,
            $driver,
            $connector,
            $configuration
        );
    }
}
