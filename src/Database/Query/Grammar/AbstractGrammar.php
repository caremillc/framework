<?php

declare(strict_types=1);

namespace Careminate\Database\Query\Grammar;

use Careminate\Database\Query\Contract\GrammarInterface;
use Careminate\Database\Query\Exception\QueryBuilderException;

abstract class AbstractGrammar implements GrammarInterface
{
    abstract protected function quote(
        string $identifier
    ): string;

    abstract protected function unlimitedLimit(): string;

    public function table(string $table): string
    {
        return $this->identifier($table, false);
    }

    public function column(
        string $column,
        bool $allowWildcard = false
    ): string {
        return $this->identifier(
            $column,
            $allowWildcard
        );
    }

    public function operator(
        string $operator
    ): string {
        $operator = strtoupper(trim($operator));

        if (
            !in_array(
                $operator,
                [
                    '=',
                    '!=',
                    '<>',
                    '<',
                    '<=',
                    '>',
                    '>=',
                    'LIKE',
                    'NOT LIKE',
                ],
                true
            )
        ) {
            throw new QueryBuilderException(
                'Unsupported query comparison operator.'
            );
        }

        return $operator;
    }

    public function direction(
        string $direction
    ): string {
        $direction = strtoupper(trim($direction));

        if (!in_array($direction, ['ASC', 'DESC'], true)) {
            throw new QueryBuilderException(
                'Invalid query sort direction.'
            );
        }

        return $direction;
    }

    public function limitOffset(
        ?int $limit,
        ?int $offset
    ): string {
        if (
            ($limit !== null && $limit < 0)
            || ($offset !== null && $offset < 0)
        ) {
            throw new QueryBuilderException(
                'Query limit and offset cannot be negative.'
            );
        }

        if ($limit === null && $offset === null) {
            return '';
        }

        $sql = ' LIMIT '
            . (
                $limit === null
                    ? $this->unlimitedLimit()
                    : (string) $limit
            );

        if ($offset !== null) {
            $sql .= ' OFFSET ' . $offset;
        }

        return $sql;
    }

    private function identifier(
        string $identifier,
        bool $allowWildcard
    ): string {
        $segments = explode('.', $identifier);

        $last = count($segments) - 1;

        $quoted = [];

        foreach ($segments as $index => $segment) {
            if (
                $allowWildcard
                && $index === $last
                && $segment === '*'
            ) {
                $quoted[] = '*';

                continue;
            }

            if (
                preg_match(
                    '/^[a-zA-Z_][a-zA-Z0-9_]*$/D',
                    $segment
                ) !== 1
            ) {
                throw new QueryBuilderException(
                    'Invalid SQL identifier.'
                );
            }

            $quoted[] = $this->quote($segment);
        }

        return implode('.', $quoted);
    }
}
