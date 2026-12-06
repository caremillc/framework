<?php

declare(strict_types=1);

namespace Careminate\Database\Migration\Contract;

use Careminate\Database\Contract\ConnectionInterface;

interface MigrationInterface
{
    public function up(
        ConnectionInterface $database
    ): void;

    public function down(
        ConnectionInterface $database
    ): void;
}
