<?php

declare(strict_types=1);

namespace Careminate\Database\Contract;

use Careminate\Database\Parameter;
use Careminate\Database\Query\Contract\BuilderInterface;
use Careminate\Database\Schema\Contract\SchemaBuilderInterface;
use Careminate\Database\Transaction\Contract\TransactionManagerInterface;
use Closure;
use PDO;

interface ConnectionInterface
{
    public function name(): string;

    public function driver(): string;

    public function pdo(): PDO;

    public function isConnected(): bool;

    public function disconnect(): void;

    /**
     * @param array<array-key, string|int|float|bool|Parameter|null> $bindings
     * @return list<array<string, mixed>>
     */
    public function select(
        string $sql,
        array $bindings = []
    ): array;

    /**
     * @param array<array-key, string|int|float|bool|Parameter|null> $bindings
     * @return array<string, mixed>|null
     */
    public function selectOne(
        string $sql,
        array $bindings = []
    ): ?array;

    /**
     * @param array<array-key, string|int|float|bool|Parameter|null> $bindings
     */
    public function scalar(
        string $sql,
        array $bindings = []
    ): mixed;

    /**
     * @param array<array-key, string|int|float|bool|Parameter|null> $bindings
     */
    public function execute(
        string $sql,
        array $bindings = []
    ): int;

    public function lastInsertId(): string;

    public function schema(): SchemaBuilderInterface;

    public function table(string $table): BuilderInterface;


    public function transactions(): TransactionManagerInterface;

    public function beginTransaction(): void;

    public function commit(): void;

    public function rollBack(): void;

    public function transactionLevel(): int;

    public function inTransaction(): bool;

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
