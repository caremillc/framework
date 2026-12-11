<?php

declare(strict_types=1);

namespace Careminate\Database\ORM;

use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\ORM\Collection\ModelCollection;
use Careminate\Database\ORM\Contract\ModelQueryInterface;
use Careminate\Database\ORM\Exception\ModelException;
use Careminate\Database\ORM\Exception\ModelNotFoundException;
use Careminate\Database\ORM\Pagination\PaginationException;
use Careminate\Database\ORM\Pagination\PaginationMetadata;
use Careminate\Database\ORM\Pagination\Paginator;
use Careminate\Database\ORM\Relationship\RelationLoader;
use Careminate\Database\ORM\Relationship\RelationManager;
use Careminate\Database\ORM\Scope\ScopeException;
use Careminate\Database\ORM\Scope\ScopeRegistry;
use Careminate\Database\ORM\SoftDelete\SoftDeleteException;
use Careminate\Database\ORM\SoftDelete\SoftDeleteMode;
use Careminate\Database\ORM\SoftDelete\SoftDeleteScope;
use Careminate\Database\Query\Contract\BuilderInterface;

/**
 * @template T of Model
 * @implements ModelQueryInterface<T>
 */
final class ModelQuery implements ModelQueryInterface
{
    private BuilderInterface $builder;
    private readonly ModelMetadata $metadata;
    private readonly RelationManager $relations;
    private bool $hasDisjunction = false;
    private bool $hasWindow = false;
    /** @var list<string> */
    private array $eagerRelations = [];
    private readonly ScopeRegistry $scopes;

    private SoftDeleteMode $softDeleteMode =
        SoftDeleteMode::WithoutTrashed;

    /** @var array<string, true> */
    private array $excludedScopes = [];

    /** @var list<string> */
    private array $localScopes = [];

    /** @param class-string<T> $model */
    public function __construct(
        private readonly string $model,
        private readonly ConnectionInterface $database,
        private readonly ModelHydrator $hydrator,
        ?RelationManager $relations = null,
        ?ScopeRegistry $scopes = null
    ) {
        $this->metadata = $model::metadata();
        $this->builder = $database->table($this->metadata->table);
        $this->relations = $relations ?? new RelationManager(new RelationLoader($hydrator));
        $this->scopes = $scopes ?? new ScopeRegistry();
    }

    /**
     * @return self<T>
     */
    public function where(string $column, string $operator, string|int|float|bool|null $value): self
    {
        $this->builder->where($column, $operator, $value);
        return $this;
    }

    /**
     * @return self<T>
     */
    public function orWhere(string $column, string $operator, string|int|float|bool|null $value): self
    {
        $this->builder->orWhere($column, $operator, $value);
        $this->hasDisjunction = true;
        return $this;
    }

    /**
     * @return self<T>
     */
    public function whereNull(string $column): self
    {
        $this->builder->whereNull($column);
        return $this;
    }

    /**
     * @param list<string|int|float|bool> $values
     * @return self<T>
     */
    public function whereIn(string $column, array $values): self
    {
        $this->builder->whereIn($column, $values);
        return $this;
    }

    /**
     * @return self<T>
     */
    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $this->builder->orderBy($column, $direction);
        return $this;
    }

    /**
     * @return self<T>
     */
    public function limit(int $limit): self
    {
        $this->builder->limit($limit);
        $this->hasWindow = true;
        return $this;
    }

    /**
     * @return self<T>
     */
    public function offset(int $offset): self
    {
        $this->builder->offset($offset);
        $this->hasWindow = true;
        return $this;
    }

    /**
     * @param string|list<string> $relations
     * @return self<T>
     */
    public function with(string|array $relations): self
    {
        RelationManager::parsePaths($relations);
        $paths = is_string($relations) ? [$relations] : $relations;
        $this->eagerRelations = array_values(array_unique([...$this->eagerRelations, ...$paths]));
        return $this;
    }

    /**
     * @return list<T>
     */
    public function get(): array
    {
        $this->assertHealthy();
        $models = $this->hydrator->hydrateMany($this->model, $this->scopedBuilder()->get(), $this->database);
        if ($this->eagerRelations !== []) {
            $this->relations->eagerLoad($models, $this->eagerRelations);
        }
        return $models;
    }

    /**
     * @return T|null
     */
    public function first(): ?Model
    {
        $this->assertHealthy();
        $row = $this->scopedBuilder()->first();
        if ($row === null) {
            return null;
        }
        $model = $this->hydrator->hydrate($this->model, $row, $this->database);
        if ($this->eagerRelations !== []) {
            $this->relations->eagerLoad([$model], $this->eagerRelations);
        }
        return $model;
    }

    /**
     * @return T
     */
    public function firstOrFail(): Model
    {
        return $this->first() ?? throw new ModelNotFoundException($this->model);
    }

    /**
     * @return T|null
     */
    public function find(string|int $key): ?Model
    {
        if ($this->hasDisjunction) {
            throw new ModelException('Cannot find by key on a query with ungrouped OR conditions.');
        }
        $query = clone $this;
        return $query->where($this->metadata->primaryKey, '=', $key)->first();
    }

    /**
     * @return T
     */
    public function findOrFail(string|int $key): Model
    {
        return $this->find($key) ?? throw new ModelNotFoundException($this->model);
    }



    public function count(): int
    {
        $this->assertHealthy();

        return $this->scopedBuilder()->count();
    }
    public function exists(): bool
    {
        $this->assertHealthy();

        return $this->scopedBuilder()->exists();
    }

    /**
     * @return ModelCollection<T>
     */
    public function collection(): ModelCollection
    {
        return new ModelCollection($this->get());
    }

    /**
     * @return Paginator<T>
     */
    public function paginate(int $perPage = PaginationMetadata::DEFAULT_PER_PAGE, int $page = 1): Paginator
    {
        $this->assertHealthy();
        if ($this->hasWindow) {
            throw new PaginationException('Cannot paginate a query with an existing limit or offset.');
        }
        $offset = PaginationMetadata::calculateOffset($perPage, $page);
        $total = $this->count();
        $metadata = new PaginationMetadata($total, $perPage, $page);
        /** @var list<T> $items */
        $items = [];
        if ($total > 0 && !$metadata->isOutOfRange()) {
            $query = clone $this;
            $items = $query->orderBy($this->metadata->primaryKey)->limit($perPage)->offset($offset)->get();
        }
        return new Paginator(new ModelCollection($items), $metadata);
    }

    public function __clone(): void
    {
        $this->builder = clone $this->builder;
    }

    private function assertHealthy(): void
    {
        if ($this->database->transactions()->isFailed()) {
            throw new ModelException('Cannot query models through a failed transaction.');
        }
    }

    /**
     * @return self<T>
     */
    public function scope(string $name): self
    {
        $this->scopes->local($this->model, $name);

        if (!in_array($name, $this->localScopes, true)) {
            $this->localScopes[] = $name;
        }

        return $this;
    }

    /**
     * @return self<T>
     */
    public function withoutGlobalScope(string $name): self
    {
        if (!isset($this->scopes->globals($this->model)[$name])) {
            throw new ScopeException(
                'Unknown global scope: ' . $name
            );
        }

        $this->excludedScopes[$name] = true;

        return $this;
    }

    /**
     * @return self<T>
     */
    public function withTrashed(): self
    {
        $this->assertSoftDeletes();

        $this->softDeleteMode =
            SoftDeleteMode::WithTrashed;

        return $this;
    }

    /**
     * @return self<T>
     */
    public function onlyTrashed(): self
    {
        $this->assertSoftDeletes();

        $this->softDeleteMode =
            SoftDeleteMode::OnlyTrashed;

        return $this;
    }

    /**
     * @return self<T>
     */
    public function withoutTrashed(): self
    {
        $this->assertSoftDeletes();

        $this->softDeleteMode =
            SoftDeleteMode::WithoutTrashed;

        return $this;
    }

    private function assertSoftDeletes(): void
    {
        if (!$this->metadata->softDeletes) {
            throw new SoftDeleteException(
                'Model does not support soft deletion.'
            );
        }
    }
    private function scopedBuilder(): BuilderInterface
    {
        $builder = clone $this->builder;

        $globals = array_diff_key(
            $this->scopes->globals($this->model),
            $this->excludedScopes
        );

        $hasSoftDeleteConstraint =
            $this->metadata->softDeletes
            && $this->softDeleteMode
            !== SoftDeleteMode::WithTrashed;

        if (
            $this->hasDisjunction
            && (
                $globals !== []
                || $this->localScopes !== []
                || $hasSoftDeleteConstraint
            )
        ) {
            throw new ScopeException(
                'Ungrouped OR conditions cannot be combined '
                    . 'with scoped queries.'
            );
        }

        foreach ($this->localScopes as $name) {
            $this->scopes
                ->local($this->model, $name)
                ->apply($builder, $this->metadata);
        }

        foreach ($globals as $scope) {
            $scope->apply(
                $builder,
                $this->metadata
            );
        }

        new SoftDeleteScope($this->softDeleteMode)
            ->apply($builder, $this->metadata);

        return $builder;
    }
}
