<?php

declare(strict_types=1);

namespace Careminate\Database\Transaction\Contract;

use Careminate\Database\Contract\ConnectionInterface;
use Closure;

interface TransactionManagerInterface
{
    public function begin(): void;

    public function commit(): void;

    public function rollBack(): void;

    public function level(): int;

    public function isActive(): bool;

    public function isFailed(): bool;

    public function recover(): void;

    /**
     * @template T
     *
     * @param Closure(ConnectionInterface): T $callback
     *
     * @return T
     */
    public function transaction(
        Closure $callback
    ): mixed;
}
