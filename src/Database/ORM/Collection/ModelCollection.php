<?php

declare(strict_types=1);

namespace Careminate\Database\ORM\Collection;

use ArrayIterator;
use Careminate\Database\ORM\Collection\Contract\CollectionInterface;
use Careminate\Database\ORM\Model;
use Careminate\Database\ORM\Relationship\RelationManager;
use Careminate\Database\Schema\Identifier;
use Closure;

/**
 * @template T of Model
 * @implements CollectionInterface<T>
 */
final class ModelCollection implements CollectionInterface
{
    /** @param list<T> $models */
    public function __construct(private readonly array $models)
    {
    }

    /**
     * @return list<T>
     */
    public function all(): array
    {
        return $this->models;
    }

    /**
     * @return int<0, max>
     */
    public function count(): int
    {
        return count($this->models);
    }

    public function isEmpty(): bool
    {
        return $this->models === [];
    }

    public function isNotEmpty(): bool
    {
        return $this->models !== [];
    }

    /**
     * @return T|null
     */
    public function get(int $index): ?Model
    {
        return $this->models[$index] ?? null;
    }

    /**
     * @return T|null
     */
    public function first(): ?Model
    {
        return $this->models[0] ?? null;
    }

    /**
     * @return T|null
     */
    public function last(): ?Model
    {
        $index = array_key_last($this->models);
        return $index === null ? null : $this->models[$index];
    }

    /**
     * @param Closure(T): bool $predicate
     * @return self<T>
     */
    public function filter(Closure $predicate): self
    {
        return new self(array_values(array_filter($this->models, $predicate)));
    }

    /**
     * @template R
     * @param Closure(T): R $callback
     * @return list<R>
     */
    public function map(Closure $callback): array
    {
        return array_map($callback, $this->models);
    }

    /**
     * @template R
     * @param Closure(R, T): R $callback
     * @param R $initial
     * @return R
     */
    public function reduce(Closure $callback, mixed $initial): mixed
    {
        $result = $initial;
        foreach ($this->models as $model) {
            $result = $callback($result, $model);
        }
        return $result;
    }

    /**
     * @param Closure(T): void $callback
     */
    public function each(Closure $callback): void
    {
        foreach ($this->models as $model) {
            $callback($model);
        }
    }

    /**
     * @return list<string|int|float|bool|null>
     */
    public function pluck(string $attribute): array
    {
        Identifier::validate($attribute);
        $values = [];
        foreach ($this->models as $model) {
            if (!$model->hasAttribute($attribute)) {
                throw new CollectionException('Collection attribute is missing: ' . $attribute);
            }
            $values[] = $model->getAttribute($attribute);
        }
        return $values;
    }

    /**
     * @return list<string|int|null>
     */
    public function keys(): array
    {
        return $this->map(static fn (Model $model): string|int|null => $model->key());
    }

    /**
     * @return self<T>
     */
    public function slice(int $offset, ?int $length = null): self
    {
        if ($offset < 0 || ($length !== null && $length < 0)) {
            throw new CollectionException('Collection slice values cannot be negative.');
        }
        return new self(array_slice($this->models, $offset, $length));
    }

    /**
     * @param Closure(T, T): int $comparator
     * @return self<T>
     */
    public function sort(Closure $comparator): self
    {
        $models = $this->models;
        usort($models, $comparator);
        return new self($models);
    }

    /**
     * @return self<T>
     */
    public function unique(): self
    {
        $seen = [];
        $models = [];
        foreach ($this->models as $model) {
            $identity = $this->identity($model);
            if (isset($seen[$identity])) {
                continue;
            }
            $seen[$identity] = true;
            $models[] = $model;
        }
        return new self($models);
    }

    /**
     * @param string|list<string> $relations
     * @return self<T>
     */
    public function load(RelationManager $manager, string|array $relations): self
    {
        $manager->eagerLoad($this->models, $relations);
        return $this;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function toArray(): array
    {
        return $this->map(static fn (Model $model): array => $model->toArray());
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /** @return ArrayIterator<int, T> */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->models);
    }

    private function identity(Model $model): string
    {
        $connection = $model->persistenceConnection();
        $key = $model->key();

        if (!$model->exists() || $connection === null || $key === null) {
            return 'object:' . spl_object_id($model);
        }

        return 'record:' . spl_object_id($connection) . ':' . $model::class
            . ':' . get_debug_type($key) . ':' . (string) $key;
    }
}
