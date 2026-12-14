<?php

declare(strict_types=1);

namespace Careminate\Database\ORM;

use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\ORM\Contract\ModelInterface;
use Careminate\Database\ORM\Exception\MassAssignmentException;
use Careminate\Database\ORM\Exception\ModelException;
use Careminate\Database\ORM\Relationship\Exception\RelationshipException;
use Careminate\Database\ORM\Relationship\RelationBag;
use Careminate\Database\Schema\Identifier;
use SplObjectStorage;

/**
 * @phpstan-import-type Attributes from AttributeBag
 */
abstract class Model implements ModelInterface
{
    private AttributeBag $attributes;

    private ModelState $state = ModelState::New;

    private ?ConnectionInterface $connection = null;

    private RelationBag $relations;

    final public function __construct()
    {
        $this->attributes = new AttributeBag();

        $this->relations = new RelationBag();
    }

    abstract public static function metadata(): ModelMetadata;

    final public function state(): ModelState
    {
        return $this->state;
    }

    final public function exists(): bool
    {
        return $this->state === ModelState::Persisted;
    }

    final public function key(): string|int|null
    {
        $value = $this->getAttribute(
            static::metadata()->primaryKey
        );

        if (
            $value !== null
            && !is_int($value)
            && !is_string($value)
        ) {
            throw new ModelException(
                'Invalid model primary key.'
            );
        }

        return $value;
    }

    final public function hasAttribute(
        string $name
    ): bool {
        return $this->attributes->has($name);
    }

    final public function getAttribute(
        string $name
    ): string|int|float|bool|null {
        return $this->attributes->get($name);
    }

    /**
     * @return Attributes
     */
    final public function getAttributes(): array
    {
        return $this->attributes->all();
    }


    final public function setAttribute(
        string $name,
        mixed $value
    ): static {
        $this->assertMutable();

        Identifier::validate($name);

        $metadata = static::metadata();

        $value = AttributeCaster::cast(
            $value,
            $metadata->castFor($name)
        );

        if ($name === $metadata->primaryKey) {
            if (
                $value !== null
                && !is_string($value)
                && !is_int($value)
            ) {
                throw new ModelException(
                    'Invalid model primary key.'
                );
            }

            if (
                $this->exists()
                && $this->key() !== $value
            ) {
                throw new ModelException(
                    'Cannot change a persisted primary key.'
                );
            }
        }

        $this->attributes->set(
            $name,
            $value
        );

        $this->clearRelations();
        return $this;
    }


    /**
     * @param array<string, mixed> $attributes
     */
    final public function fill(
        array $attributes
    ): static {
        $this->assertMutable();

        $metadata = static::metadata();

        $prepared = [];

        foreach ($attributes as $name => $value) {
            if (!$metadata->isFillable($name)) {
                throw new MassAssignmentException(
                    'Attribute is not mass assignable: '
                        . $name
                );
            }

            $value = AttributeCaster::cast(
                $value,
                $metadata->castFor($name)
            );

            if ($name === $metadata->primaryKey) {
                if (
                    $value !== null
                    && !is_string($value)
                    && !is_int($value)
                ) {
                    throw new ModelException(
                        'Invalid model primary key.'
                    );
                }

                if (
                    $this->exists()
                    && $this->key() !== $value
                ) {
                    throw new ModelException(
                        'Cannot change a persisted primary key.'
                    );
                }
            }

            $prepared[$name] = $value;
        }

        foreach ($prepared as $name => $value) {
            $this->attributes->set(
                $name,
                $value
            );
        }

        $this->clearRelations();
        return $this;
    }



    /**
     * @return Attributes
     */
    final public function getOriginal(): array
    {
        return $this->attributes->original();
    }

    /**
     * @return Attributes
     */
    final public function getDirty(): array
    {
        return $this->attributes->dirty();
    }

    final public function isDirty(
        ?string $name = null
    ): bool {
        return $this->attributes->isDirty($name);
    }

    /**
     * @return array<string, mixed>
     */
    final public function toArray(): array
    {
        /** @var SplObjectStorage<Model, null> $visited */
        $visited = new SplObjectStorage();

        return $this->serializeModel($visited);
    }

    /**
     * @return array<string, mixed>
     */
    final public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * @param SplObjectStorage<Model, null> $visited
     *
     * @return array<string, mixed>
     */
    private function serializeModel(
        SplObjectStorage $visited,
        int $depth = 0
    ): array {
        $hidden = array_fill_keys(
            static::metadata()->hidden,
            true
        );

        $attributes = array_diff_key(
            $this->attributes->all(),
            $hidden
        );

        if (
            $visited->offsetExists($this)
            || $depth >= 16
        ) {
            return $attributes;
        }

        $visited->offsetSet($this, null);

        try {
            foreach (
                $this->relations->all() as $name => $relation
            ) {
                if (isset($hidden[$name])) {
                    continue;
                }

                if (is_array($relation)) {
                    $attributes[$name] = array_map(
                        static fn (Model $model): array =>
                        $model->serializeModel(
                            $visited,
                            $depth + 1
                        ),
                        $relation
                    );

                    continue;
                }

                $attributes[$name] =
                    $relation?->serializeModel(
                        $visited,
                        $depth + 1
                    );
            }
        } finally {
            $visited->offsetUnset($this);
        }

        return $attributes;
    }

    /**
     * Framework persistence infrastructure.
     *
     * @internal
     */
    final public function persistenceConnection(): ?ConnectionInterface
    {
        return $this->connection;
    }

    /**
     * Framework persistence infrastructure.
     *
     * @internal
     *
     * @param array<string, mixed> $attributes
     */
    final public function synchronizePersistence(
        array $attributes,
        ConnectionInterface $connection
    ): void {
        $this->assertMutable();

        if (
            $this->connection !== null
            && $this->connection !== $connection
        ) {
            throw new ModelException(
                'Cannot change model persistence connection.'
            );
        }

        $metadata = static::metadata();

        $prepared = [];

        foreach ($attributes as $name => $value) {
            Identifier::validate($name);

            $prepared[$name] = AttributeCaster::cast(
                $value,
                $metadata->castFor($name)
            );
        }

        $key = $prepared[$metadata->primaryKey] ?? null;

        if (
            (!is_string($key) && !is_int($key))
            || $key === ''
        ) {
            throw new ModelException(
                'Persisted model requires a valid primary key.'
            );
        }

        if (
            $this->exists()
            && $this->key() !== $key
        ) {
            throw new ModelException(
                'Cannot synchronize a different model identity.'
            );
        }

        $this->attributes->replace($prepared);

        $this->clearRelations();

        $this->connection = $connection;

        $this->state = ModelState::Persisted;
    }

    /**
     * Framework persistence infrastructure.
     *
     * @internal
     */
    final public function markDeleted(): void
    {
        if (!$this->exists()) {
            throw new ModelException(
                'Only persisted models can be deleted.'
            );
        }

        $this->clearRelations();
        $this->state = ModelState::Deleted;
    }

    private function assertMutable(): void
    {
        if ($this->state === ModelState::Deleted) {
            throw new ModelException(
                'Deleted models cannot be modified.'
            );
        }
    }

    /**
     * Prevent cloned persisted models from acquiring
     * an ambiguous persistence identity.
     */
    private function __clone()
    {
    }

    /**
     * @return array<string, \Careminate\Database\ORM\Relationship\RelationDefinition>
     */
    public static function relationships(): array
    {
        return [];
    }

    final public function relationLoaded(
        string $name
    ): bool {
        return $this->relations->has($name);
    }

    /**
     * @return Model|list<Model>|null
     */
    final public function getRelation(
        string $name
    ): Model|array|null {
        return $this->relations->get($name);
    }

    final public function forgetRelation(
        string $name
    ): void {
        $this->relations->forget($name);
    }

    final public function clearRelations(): void
    {
        $this->relations->clear();
    }

    /**
     * Framework relationship infrastructure.
     *
     * @param Model|list<Model>|null $value
     */
    final public function setRelation(
        string $name,
        Model|array|null $value
    ): void {
        Identifier::validate($name);

        $definition = static::relationships()[$name]
            ?? throw new RelationshipException(
                'Undefined model relationship: ' . $name
            );

        if (
            $definition->type->isMany()
            !== is_array($value)
        ) {
            throw new RelationshipException(
                'Invalid relationship cardinality.'
            );
        }

        if ($this->hasAttribute($name)) {
            throw new RelationshipException(
                'Relationship conflicts with a model attribute.'
            );
        }

        $related = $definition->related;

        $models = is_array($value)
            ? $value
            : ($value === null ? [] : [$value]);

        $connection = $this->persistenceConnection();

        if (!$this->exists() || $connection === null) {
            throw new RelationshipException(
                'Relationship requires a persisted model.'
            );
        }

        foreach ($models as $model) {
            if (
                !$model instanceof $related
                || !$model->exists()
                || $model->persistenceConnection()
                !== $connection
            ) {
                throw new RelationshipException(
                    'Invalid related model or connection.'
                );
            }
        }

        $this->relations->set($name, $value);
    }

    final public function usesSoftDeletes(): bool
    {
        return static::metadata()->softDeletes;
    }

    final public function trashed(): bool
    {
        if (!$this->usesSoftDeletes() || !$this->exists()) {
            return false;
        }

        return $this->getAttribute(
            static::metadata()->deletedAt
        ) !== null;
    }
}
