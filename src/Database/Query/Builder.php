<?php

declare(strict_types=1);

namespace Careminate\Database\Query;

use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\Parameter;
use Careminate\Database\Query\Contract\BuilderInterface;
use Careminate\Database\Query\Contract\GrammarInterface;
use Careminate\Database\Query\Exception\QueryBuilderException;
use Closure;

/**
 * @phpstan-import-type Binding from BuilderInterface
 * @phpstan-import-type Record from BuilderInterface
 */
final class Builder implements BuilderInterface
{
    private readonly string $table;

    private Conditions $conditions;

    private Conditions $havingConditions;

    /**
     * @var non-empty-list<string>
     */
    private array $columns = ['*'];

    /**
     * @var list<string>
     */
    private array $joins = [];

    /**
     * @var list<string>
     */
    private array $groups = [];

    /**
     * @var list<string>
     */
    private array $orders = [];

    private bool $distinct = false;

    private bool $unrestrictedMutation = false;

    private ?int $limit = null;

    private ?int $offset = null;

    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly GrammarInterface $grammar,
        string $table
    ) {
        $this->table = $grammar->table($table);

        $this->conditions = new Conditions($grammar);

        $this->havingConditions = new Conditions($grammar);
    }

    public function __clone(): void
    {
        $this->conditions = clone $this->conditions;

        $this->havingConditions =
            clone $this->havingConditions;
    }

    /**
     * @param non-empty-list<string> $columns
     */
    public function select(
        array $columns = ['*']
    ): self {
        $this->columns = array_map(
            fn (string $column): string =>
                $this->grammar->column($column, true),
            $columns
        );

        return $this;
    }

    public function distinct(
        bool $enabled = true
    ): self {
        $this->distinct = $enabled;

        return $this;
    }

    public function where(
        string $column,
        string $operator,
        string|int|float|bool|Parameter|null $value
    ): self {
        $this->conditions->where(
            $column,
            $operator,
            $value
        );

        return $this;
    }

    public function orWhere(
        string $column,
        string $operator,
        string|int|float|bool|Parameter|null $value
    ): self {
        $this->conditions->orWhere(
            $column,
            $operator,
            $value
        );

        return $this;
    }

    /**
     * @param list<string|int|float|bool|Parameter> $values
     */
    public function whereIn(
        string $column,
        array $values
    ): self {
        $this->conditions->whereIn(
            $column,
            $values
        );

        return $this;
    }

    /**
     * @param list<string|int|float|bool|Parameter> $values
     */
    public function whereNotIn(
        string $column,
        array $values
    ): self {
        $this->conditions->whereIn(
            $column,
            $values,
            true
        );

        return $this;
    }

    public function whereNull(string $column): self
    {
        $this->conditions->whereNull($column);

        return $this;
    }

    public function whereNotNull(
        string $column
    ): self {
        $this->conditions->whereNull(
            $column,
            true
        );

        return $this;
    }

    public function whereBetween(
        string $column,
        string|int|float $minimum,
        string|int|float $maximum
    ): self {
        $this->conditions->whereBetween(
            $column,
            $minimum,
            $maximum
        );

        return $this;
    }

    /**
     * @param Closure(Conditions): void $callback
     */
    public function whereGroup(
        Closure $callback
    ): self {
        $this->conditions->whereGroup($callback);

        return $this;
    }

    /**
     * @param Closure(Conditions): void $callback
     */
    public function orWhereGroup(
        Closure $callback
    ): self {
        $this->conditions->whereGroup(
            $callback,
            'OR'
        );

        return $this;
    }

    public function join(
        string $table,
        string $first,
        string $operator,
        string $second
    ): self {
        return $this->addJoin(
            'INNER',
            $table,
            $first,
            $operator,
            $second
        );
    }

    public function leftJoin(
        string $table,
        string $first,
        string $operator,
        string $second
    ): self {
        return $this->addJoin(
            'LEFT',
            $table,
            $first,
            $operator,
            $second
        );
    }

    private function addJoin(
        string $type,
        string $table,
        string $first,
        string $operator,
        string $second
    ): self {
        $this->joins[] = sprintf(
            '%s JOIN %s ON %s %s %s',
            $type,
            $this->grammar->table($table),
            $this->grammar->column($first),
            $this->grammar->operator($operator),
            $this->grammar->column($second)
        );

        return $this;
    }

    public function groupBy(
        string ...$columns
    ): self {
        foreach ($columns as $column) {
            $this->groups[] =
                $this->grammar->column($column);
        }

        return $this;
    }

    public function having(
        string $column,
        string $operator,
        string|int|float|bool|Parameter|null $value
    ): self {
        $this->havingConditions->where(
            $column,
            $operator,
            $value
        );

        return $this;
    }

    public function orderBy(
        string $column,
        string $direction = 'ASC'
    ): self {
        $this->orders[] =
            $this->grammar->column($column)
            . ' '
            . $this->grammar->direction($direction);

        return $this;
    }

    public function limit(int $limit): self
    {
        if ($limit < 0) {
            throw new QueryBuilderException(
                'Query limit cannot be negative.'
            );
        }

        $this->limit = $limit;

        return $this;
    }

    public function offset(int $offset): self
    {
        if ($offset < 0) {
            throw new QueryBuilderException(
                'Query offset cannot be negative.'
            );
        }

        $this->offset = $offset;

        return $this;
    }

    public function allowUnrestrictedMutation(
        bool $enabled = true
    ): self {
        $this->unrestrictedMutation = $enabled;

        return $this;
    }

    public function compile(): CompiledQuery
    {
        return $this->compileSelect(
            implode(', ', $this->columns)
        );
    }

    private function compileSelect(
        string $projection
    ): CompiledQuery {
        $sql = 'SELECT '
            . ($this->distinct ? 'DISTINCT ' : '')
            . $projection
            . ' FROM '
            . $this->table;

        if ($this->joins !== []) {
            $sql .= ' ' . implode(' ', $this->joins);
        }

        $where = $this->conditions->compile();

        if ($where->sql !== '') {
            $sql .= ' WHERE ' . $where->sql;
        }

        if ($this->groups !== []) {
            $sql .= ' GROUP BY '
                . implode(', ', $this->groups);
        }

        $having = $this->havingConditions->compile();

        if ($having->sql !== '') {
            if ($this->groups === []) {
                throw new QueryBuilderException(
                    'HAVING requires GROUP BY.'
                );
            }

            $sql .= ' HAVING ' . $having->sql;
        }

        if ($this->orders !== []) {
            $sql .= ' ORDER BY '
                . implode(', ', $this->orders);
        }

        $sql .= $this->grammar->limitOffset(
            $this->limit,
            $this->offset
        );

        return new CompiledQuery(
            $sql,
            [
                ...$where->bindings,
                ...$having->bindings,
            ]
        );
    }

    public function toSql(): string
    {
        return $this->compile()->sql;
    }

    /**
     * @return list<Binding>
     */
    public function bindings(): array
    {
        return $this->compile()->bindings;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function get(): array
    {
        $query = $this->compile();

        return $this->connection->select(
            $query->sql,
            $query->bindings
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function first(): ?array
    {
        $builder = clone $this;

        $builder->limit = min(
            $builder->limit ?? 1,
            1
        );

        $query = $builder->compile();

        return $this->connection->selectOne(
            $query->sql,
            $query->bindings
        );
    }

    public function value(string $column): mixed
    {
        $builder = clone $this;

        $builder->select([$column]);

        $builder->limit = min(
            $builder->limit ?? 1,
            1
        );

        $query = $builder->compile();

        return $this->connection->scalar(
            $query->sql,
            $query->bindings
        );
    }

    public function exists(): bool
    {
        $builder = clone $this;

        $builder->limit = min(
            $builder->limit ?? 1,
            1
        );

        $query = $builder->compile();

        return $this->connection->selectOne(
            $query->sql,
            $query->bindings
        ) !== null;
    }

    public function count(
        string $column = '*'
    ): int {
        $result = $this->aggregate(
            'COUNT',
            $column,
            true
        );

        if (
            !is_int($result)
            && !(
                is_string($result)
                && preg_match('/^[0-9]+$/D', $result) === 1
            )
        ) {
            throw new QueryBuilderException(
                'Invalid database count result.'
            );
        }

        $count = filter_var(
            $result,
            FILTER_VALIDATE_INT
        );

        if ($count === false || $count < 0) {
            throw new QueryBuilderException(
                'Database count exceeds the supported range.'
            );
        }

        return $count;
    }

    public function sum(string $column): mixed
    {
        return $this->aggregate('SUM', $column);
    }

    public function avg(string $column): mixed
    {
        return $this->aggregate('AVG', $column);
    }

    public function min(string $column): mixed
    {
        return $this->aggregate('MIN', $column);
    }

    public function max(string $column): mixed
    {
        return $this->aggregate('MAX', $column);
    }

    private function aggregate(
        string $function,
        string $column,
        bool $allowWildcard = false
    ): mixed {
        if (
            $this->groups !== []
            || !$this->havingConditions->isEmpty()
            || $this->limit !== null
            || $this->offset !== null
            || $this->distinct
        ) {
            throw new QueryBuilderException(
                'Aggregate query contains unsupported clauses.'
            );
        }

        $column = $column === '*' && $allowWildcard
            ? '*'
            : $this->grammar->column($column);

        $builder = clone $this;

        $builder->orders = [];

        $query = $builder->compileSelect(
            $function . '(' . $column . ')'
        );

        return $this->connection->scalar(
            $query->sql,
            $query->bindings
        );
    }

    /**
     * @param Record $values
     */
    public function insert(array $values): int
    {
        return $this->insertMany([$values]);
    }

    /**
     * @param list<Record> $records
     */
    public function insertMany(
        array $records
    ): int {
        $this->assertInsertState();

        if ($records === []) {
            throw new QueryBuilderException(
                'Cannot insert an empty record collection.'
            );
        }

        $columns = array_keys($records[0]);

        if ($columns === []) {
            throw new QueryBuilderException(
                'Cannot insert an empty database record.'
            );
        }

        $quoted = [];

        foreach ($columns as $column) {
            $quoted[] = $this->mutationColumn(
                $column
            );
        }

        $placeholder = '('
            . implode(
                ', ',
                array_fill(0, count($columns), '?')
            )
            . ')';

        $bindings = [];
        $rows = [];

        foreach ($records as $record) {
            if (
                count($record) !== count($columns)
                || array_diff($columns, array_keys($record)) !== []
            ) {
                throw new QueryBuilderException(
                    'Bulk insert records must contain identical columns.'
                );
            }

            foreach ($columns as $column) {
                $bindings[] = $record[$column];
            }

            $rows[] = $placeholder;
        }

        $sql = 'INSERT INTO '
            . $this->table
            . ' ('
            . implode(', ', $quoted)
            . ') VALUES '
            . implode(', ', $rows);

        return $this->connection->execute(
            $sql,
            $bindings
        );
    }

    /**
     * @param Record $values
     */
    public function insertGetId(
        array $values
    ): string {
        $this->insert($values);

        return $this->connection->lastInsertId();
    }

    /**
     * @param Record $values
     */
    public function update(
        array $values
    ): int {
        $this->assertMutationState();

        if ($values === []) {
            throw new QueryBuilderException(
                'Cannot update with an empty value collection.'
            );
        }

        $assignments = [];
        $bindings = [];

        foreach ($values as $column => $value) {
            $assignments[] =
                $this->mutationColumn($column) . ' = ?';

            $bindings[] = $value;
        }

        $where = $this->mutationConditions();

        $sql = 'UPDATE '
            . $this->table
            . ' SET '
            . implode(', ', $assignments);

        if ($where->sql !== '') {
            $sql .= ' WHERE ' . $where->sql;
        }

        return $this->connection->execute(
            $sql,
            [
                ...$bindings,
                ...$where->bindings,
            ]
        );
    }

    public function delete(): int
    {
        $this->assertMutationState();

        $where = $this->mutationConditions();

        $sql = 'DELETE FROM ' . $this->table;

        if ($where->sql !== '') {
            $sql .= ' WHERE ' . $where->sql;
        }

        return $this->connection->execute(
            $sql,
            $where->bindings
        );
    }

    private function mutationColumn(
        string $column
    ): string {
        if (str_contains($column, '.')) {
            throw new QueryBuilderException(
                'Mutation columns must be unqualified identifiers.'
            );
        }

        return $this->grammar->column($column);
    }

    private function assertInsertState(): void
    {
        $this->assertMutationState();

        if (!$this->conditions->isEmpty()) {
            throw new QueryBuilderException(
                'INSERT cannot contain WHERE conditions.'
            );
        }
    }

    private function assertMutationState(): void
    {
        if (
            $this->columns !== ['*']
            || $this->joins !== []
            || $this->groups !== []
            || $this->orders !== []
            || !$this->havingConditions->isEmpty()
            || $this->distinct
            || $this->limit !== null
            || $this->offset !== null
        ) {
            throw new QueryBuilderException(
                'Mutation query contains unsupported SELECT clauses.'
            );
        }
    }

    private function mutationConditions(): CompiledQuery
    {
        $query = $this->conditions->compile();

        if (!$this->unrestrictedMutation) {
            if (
                $query->sql === ''
                || str_contains($query->sql, '1 = 1')
            ) {
                throw new QueryBuilderException(
                    'Potentially unrestricted database mutation rejected.'
                );
            }
        }

        return $query;
    }
}
