<?php

declare(strict_types=1);

namespace Careminate\Database\Query\Contract;

use Careminate\Database\Parameter;
use Careminate\Database\Query\CompiledQuery;
use Careminate\Database\Query\Conditions;
use Closure;

/**
 * @phpstan-type Binding string|int|float|bool|Parameter|null
 * @phpstan-type Record array<string, Binding>
 */
interface BuilderInterface
{
    /**
     * @param non-empty-list<string> $columns
     */
    public function select(
        array $columns = ['*']
    ): self;

    public function distinct(
        bool $enabled = true
    ): self;

    /**
     * @param Binding $value
     */
    public function where(
        string $column,
        string $operator,
        string|int|float|bool|Parameter|null $value
    ): self;

    /**
     * @param Binding $value
     */
    public function orWhere(
        string $column,
        string $operator,
        string|int|float|bool|Parameter|null $value
    ): self;

    /**
     * @param list<string|int|float|bool|Parameter> $values
     */
    public function whereIn(
        string $column,
        array $values
    ): self;

    /**
     * @param list<string|int|float|bool|Parameter> $values
     */
    public function whereNotIn(
        string $column,
        array $values
    ): self;

    public function whereNull(
        string $column
    ): self;

    public function whereNotNull(
        string $column
    ): self;

    public function whereBetween(
        string $column,
        string|int|float $minimum,
        string|int|float $maximum
    ): self;

    /**
     * @param Closure(Conditions): void $callback
     */
    public function whereGroup(
        Closure $callback
    ): self;

    /**
     * @param Closure(Conditions): void $callback
     */
    public function orWhereGroup(
        Closure $callback
    ): self;

    public function join(
        string $table,
        string $first,
        string $operator,
        string $second
    ): self;

    public function leftJoin(
        string $table,
        string $first,
        string $operator,
        string $second
    ): self;

    public function groupBy(
        string ...$columns
    ): self;

    /**
     * @param Binding $value
     */
    public function having(
        string $column,
        string $operator,
        string|int|float|bool|Parameter|null $value
    ): self;

    public function orderBy(
        string $column,
        string $direction = 'ASC'
    ): self;

    public function limit(int $limit): self;

    public function offset(int $offset): self;

    public function allowUnrestrictedMutation(
        bool $enabled = true
    ): self;

    public function compile(): CompiledQuery;

    public function toSql(): string;

    /**
     * @return list<Binding>
     */
    public function bindings(): array;

    /**
     * @return list<array<string, mixed>>
     */
    public function get(): array;

    /**
     * @return array<string, mixed>|null
     */
    public function first(): ?array;

    public function value(string $column): mixed;

    public function exists(): bool;

    public function count(
        string $column = '*'
    ): int;

    public function sum(string $column): mixed;

    public function avg(string $column): mixed;

    public function min(string $column): mixed;

    public function max(string $column): mixed;

    /**
     * @param Record $values
     */
    public function insert(array $values): int;

    /**
     * @param list<Record> $records
     */
    public function insertMany(array $records): int;

    /**
     * @param Record $values
     */
    public function insertGetId(array $values): string;

    /**
     * @param Record $values
     */
    public function update(array $values): int;

    public function delete(): int;
}
