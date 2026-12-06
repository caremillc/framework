<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Database;

use Careminate\Database\Connector\SqliteConnector;
use Careminate\Database\Contract\ConnectorInterface;
use PDO;

final class RecordingConnector implements ConnectorInterface
{
    public int $connections = 0;

    /**
     * @param array<array-key, mixed> $configuration
     */
    public function connect(
        array $configuration
    ): PDO {
        ++$this->connections;

        return new SqliteConnector()->connect([
            'database' => ':memory:',
        ]);
    }
}
