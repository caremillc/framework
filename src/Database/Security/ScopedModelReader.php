<?php

declare(strict_types=1);

namespace Careminate\Database\Security;

use Careminate\Authentication\Contract\AuthenticatableInterface;
use Careminate\Database\ORM\Model;
use Careminate\Database\ORM\ModelManager;

/**
 * Read-only owner-scoped entry point. Model, owner column, connection and
 * field maps must be trusted application configuration, never request data.
 *
 * @template T of Model
 */
final readonly class ScopedModelReader
{
    /** @param class-string<T> $model */
    public function __construct(
        private ModelManager $models,
        private string $model,
        private string $ownerColumn,
        private QueryFieldMap $fields,
        private ?string $connection = null,
    ) {
        QueryFieldMap::validateIdentifier($ownerColumn);
    }

    /** @return T|null */
    public function find(AuthenticatableInterface $identity, int|string $key): ?Model
    {
        $owner = self::owner($identity);
        $record = $this->models->query($this->model, $this->connection)
            ->where($this->ownerColumn, '=', $owner)
            ->find($key);

        // Do not let database coercion or collation widen the ownership check.
        return $record !== null && $record->getAttribute($this->ownerColumn) === $owner
            ? $record : null;
    }

    /**
     * Equality-only filters; no caller-supplied raw fragments or OR operators.
     * @param array<array-key, mixed> $filters
     * @return list<T>
     */
    public function list(
        AuthenticatableInterface $identity,
        #[\SensitiveParameter] array $filters,
        string $sort,
        string $direction = 'ASC',
        int $limit = 50,
    ): array {
        if (count($filters) > 8 || $limit < 1 || $limit > 100) {
            throw new DatabaseSecurityException('Invalid query limits.');
        }

        $column = $this->fields->sort($sort);
        $order = QueryFieldMap::direction($direction);
        $owner = self::owner($identity);
        $query = $this->models->query($this->model, $this->connection)
            ->where($this->ownerColumn, '=', $owner);

        foreach ($filters as $alias => $value) {
            if (!is_string($alias)) {
                throw new DatabaseSecurityException('Unsupported filter field.');
            }
            $field = $this->fields->filter($alias);
            if ($value === null) {
                $query->whereNull($field);
                continue;
            }
            if (!is_string($value) && !is_int($value) && !is_float($value) && !is_bool($value)) {
                throw new DatabaseSecurityException('Unsupported filter value.');
            }
            if ((is_string($value) && strlen($value) > 1024) || (is_float($value) && !is_finite($value))) {
                throw new DatabaseSecurityException('Invalid filter value.');
            }

            $query->where($field, '=', $value);
        }

        $result = [];
        foreach ($query->orderBy($column, $order)->limit($limit)->get() as $record) {
            if ($record->getAttribute($this->ownerColumn) === $owner) {
                $result[] = $record;
            }
        }
        return $result;
    }

    private static function owner(AuthenticatableInterface $identity): int|string
    {
        $owner = $identity->identifier();
        if ($owner === '') {
            throw new DatabaseSecurityException('Invalid owner identity.');
        }
        return $owner;
    }
}
