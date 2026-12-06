<?php

declare(strict_types=1);

namespace Careminate\Database\Query;

use Careminate\Database\Parameter;
use Careminate\Database\Query\Contract\GrammarInterface;
use Careminate\Database\Query\Exception\QueryBuilderException;
use Closure;

final class Conditions
{
    /**
     * @var list<array{
     *     boolean: string,
     *     query: CompiledQuery
     * }>
     */
    private array $conditions = [];

    public function __construct(
        private readonly GrammarInterface $grammar
    ) {
    }

    public function where(
        string $column,
        string $operator,
        string|int|float|bool|Parameter|null $value,
        string $boolean = 'AND'
    ): self {
        $column = $this->grammar->column($column);

        $operator = $this->grammar->operator(
            $operator
        );

        if (
            $value === null
            || (
                $value instanceof Parameter
                && $value->value === null
            )
        ) {
            $sql = match ($operator) {
                '=' => $column . ' IS NULL',

                '!=', '<>' => $column . ' IS NOT NULL',

                default => throw new QueryBuilderException(
                    'Unsupported comparison with NULL.'
                ),
            };

            return $this->add(
                new CompiledQuery($sql),
                $boolean
            );
        }

        return $this->add(
            new CompiledQuery(
                $column . ' ' . $operator . ' ?',
                [$value]
            ),
            $boolean
        );
    }

    public function orWhere(
        string $column,
        string $operator,
        string|int|float|bool|Parameter|null $value
    ): self {
        return $this->where(
            $column,
            $operator,
            $value,
            'OR'
        );
    }

    /**
     * @param list<string|int|float|bool|Parameter> $values
     */
    public function whereIn(
        string $column,
        array $values,
        bool $not = false,
        string $boolean = 'AND'
    ): self {
        $column = $this->grammar->column($column);

        if ($values === []) {
            return $this->add(
                new CompiledQuery(
                    $not ? '1 = 1' : '1 = 0'
                ),
                $boolean
            );
        }

        foreach ($values as $value) {
            if (
                $value instanceof Parameter
                && $value->value === null
            ) {
                throw new QueryBuilderException(
                    'NULL membership values are not supported.'
                );
            }
        }

        $placeholders = implode(
            ', ',
            array_fill(0, count($values), '?')
        );

        return $this->add(
            new CompiledQuery(
                $column
                . ($not ? ' NOT IN (' : ' IN (')
                . $placeholders
                . ')',
                $values
            ),
            $boolean
        );
    }

    public function whereNull(
        string $column,
        bool $not = false,
        string $boolean = 'AND'
    ): self {
        return $this->add(
            new CompiledQuery(
                $this->grammar->column($column)
                . ($not ? ' IS NOT NULL' : ' IS NULL')
            ),
            $boolean
        );
    }

    public function whereBetween(
        string $column,
        string|int|float $minimum,
        string|int|float $maximum,
        bool $not = false,
        string $boolean = 'AND'
    ): self {
        return $this->add(
            new CompiledQuery(
                $this->grammar->column($column)
                . ($not ? ' NOT BETWEEN ' : ' BETWEEN ')
                . '? AND ?',
                [$minimum, $maximum]
            ),
            $boolean
        );
    }

    /**
     * @param Closure(Conditions): void $callback
     */
    public function whereGroup(
        Closure $callback,
        string $boolean = 'AND'
    ): self {
        $group = new self($this->grammar);

        $callback($group);

        if ($group->isEmpty()) {
            throw new QueryBuilderException(
                'Nested condition group cannot be empty.'
            );
        }

        $query = $group->compile();

        return $this->add(
            new CompiledQuery(
                '(' . $query->sql . ')',
                $query->bindings
            ),
            $boolean
        );
    }

    public function isEmpty(): bool
    {
        return $this->conditions === [];
    }

    public function compile(): CompiledQuery
    {
        $sql = [];
        $bindings = [];

        foreach ($this->conditions as $index => $condition) {
            $query = $condition['query'];

            $sql[] = (
                $index === 0
                    ? ''
                    : $condition['boolean'] . ' '
            ) . $query->sql;

            foreach ($query->bindings as $binding) {
                $bindings[] = $binding;
            }
        }

        return new CompiledQuery(
            implode(' ', $sql),
            $bindings
        );
    }

    private function add(
        CompiledQuery $query,
        string $boolean
    ): self {
        $boolean = strtoupper(trim($boolean));

        if (!in_array($boolean, ['AND', 'OR'], true)) {
            throw new QueryBuilderException(
                'Invalid query condition conjunction.'
            );
        }

        $this->conditions[] = [
            'boolean' => $boolean,
            'query' => $query,
        ];

        return $this;
    }
}
