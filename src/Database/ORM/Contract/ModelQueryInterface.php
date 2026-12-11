<?php

declare(strict_types=1);

namespace Careminate\Database\ORM\Contract;

use Careminate\Database\ORM\Collection\ModelCollection;
use Careminate\Database\ORM\Model;
use Careminate\Database\ORM\Pagination\PaginationMetadata;
use Careminate\Database\ORM\Pagination\Paginator;

/** @template T of Model */
interface ModelQueryInterface
{
    /**
     * @return self<T>
     */
    public function where(string $column, string $operator, string|int|float|bool|null $value): self;

    /**
     * @return self<T>
     */
    public function orWhere(string $column, string $operator, string|int|float|bool|null $value): self;

    /**
     * @return self<T>
     */
    public function whereNull(string $column): self;

    /**
     * @param list<string|int|float|bool> $values
     * @return self<T>
     */
    public function whereIn(string $column, array $values): self;

    /**
     * @return self<T>
     */
    public function orderBy(string $column, string $direction = 'ASC'): self;

    /**
     * @return self<T>
     */
    public function limit(int $limit): self;

    /**
     * @return self<T>
     */
    public function offset(int $offset): self;

    /**
     * @param string|list<string> $relations
     * @return self<T>
     */
    public function with(string|array $relations): self;

    /**
     * @return list<T>
     */
    public function get(): array;

    /**
     * @return T|null
     */
    public function first(): ?Model;

    /**
     * @return T
     */
    public function firstOrFail(): Model;

    /**
     * @return T|null
     */
    public function find(string|int $key): ?Model;

    /**
     * @return T
     */
    public function findOrFail(string|int $key): Model;

    public function count(): int;

    public function exists(): bool;

    /**
     * @return ModelCollection<T>
     */
    public function collection(): ModelCollection;

    /**
     * @return Paginator<T>
     */
    public function paginate(int $perPage = PaginationMetadata::DEFAULT_PER_PAGE, int $page = 1): Paginator;

    /**
     * @return self<T>
     */
    public function scope(string $name): self;

    /**
     * @return self<T>
     */
    public function withoutGlobalScope(string $name): self;

    /**
     * @return self<T>
     */
    public function withTrashed(): self;

    /**
     * @return self<T>
     */
    public function onlyTrashed(): self;

    /**
     * @return self<T>
     */
    public function withoutTrashed(): self;
}
