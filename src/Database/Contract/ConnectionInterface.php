<?php

declare(strict_types=1);

namespace Careminate\Database\Contract;

use Careminate\Database\Parameter;
use Careminate\Database\Query\Contract\BuilderInterface;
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

    public function table(
        string $table
    ): BuilderInterface;

}
