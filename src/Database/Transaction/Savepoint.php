<?php

declare(strict_types=1);

namespace Careminate\Database\Transaction;

use Careminate\Database\Transaction\Exception\TransactionException;

final readonly class Savepoint
{
    public string $name;

    public function __construct(
        public int $level
    ) {
        if ($level < 2) {
            throw new TransactionException(
                'Savepoints require a nested transaction.'
            );
        }

        $this->name = 'careminate_sp_' . $level;
    }

    public function createSql(): string
    {
        return 'SAVEPOINT ' . $this->name;
    }

    public function releaseSql(): string
    {
        return 'RELEASE SAVEPOINT ' . $this->name;
    }

    public function rollbackSql(): string
    {
        return 'ROLLBACK TO SAVEPOINT ' . $this->name;
    }
}
