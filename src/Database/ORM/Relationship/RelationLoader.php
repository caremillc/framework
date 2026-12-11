<?php

declare(strict_types=1);

namespace Careminate\Database\ORM\Relationship;

use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\ORM\Model;
use Careminate\Database\ORM\ModelHydrator;
use Careminate\Database\ORM\Relationship\Exception\RelationshipException;

/**
 * @phpstan-import-type RelationValue from RelationBag
 */
final class RelationLoader
{
    private const int CHUNK_SIZE = 500;

    public function __construct(
        private readonly ModelHydrator $hydrator
    ) {
    }

    /**
     * @param list<Model> $parents
     *
     * @return list<RelationValue>
     */
    public function load(
        array $parents,
        RelationDefinition $definition
    ): array {
        if ($parents === []) {
            return [];
        }

        $connection = $this->connection(
            $parents
        );

        $related = $definition->related;

        $configured = $related::metadata()->connection;

        if (
            $configured !== null
            && $configured !== $connection->name()
        ) {
            throw new RelationshipException(
                'Cross-connection relationships are unsupported.'
            );
        }

        $keys = [];

        $parentKeys = [];

        foreach ($parents as $parent) {
            $key = $this->modelKey(
                $parent,
                $definition->parentKey
            );

            $parentKeys[] = $key;

            if ($key !== null) {
                $keys[$this->indexKey($key)] = $key;
            }
        }

        if ($keys === []) {
            return array_fill(
                0,
                count($parents),
                $definition->type->isMany() ? [] : null
            );
        }

        $groups = $definition->type
            === RelationType::BelongsToMany
                ? $this->loadPivot(
                    $connection,
                    $definition,
                    array_values($keys)
                )
                : $this->loadDirect(
                    $connection,
                    $definition,
                    array_values($keys)
                );

        $results = [];

        foreach ($parentKeys as $key) {
            $matches = $key === null
                ? []
                : ($groups[$this->indexKey($key)] ?? []);

            if ($definition->type->isMany()) {
                $results[] = $matches;

                continue;
            }

            if (count($matches) > 1) {
                throw new RelationshipException(
                    'Multiple records matched a singular relationship.'
                );
            }

            $results[] = $matches[0] ?? null;
        }

        return $results;
    }

    /**
     * @param list<Model> $parents
     */
    private function connection(
        array $parents
    ): ConnectionInterface {
        $connection = null;

        $class = null;

        foreach ($parents as $parent) {
            $current = $parent->persistenceConnection();

            if (!$parent->exists() || $current === null) {
                throw new RelationshipException(
                    'Relationship requires persisted models.'
                );
            }

            if ($connection === null) {
                $connection = $current;
                $class = $parent::class;
            }

            if (
                $current !== $connection
                || $parent::class !== $class
            ) {
                throw new RelationshipException(
                    'Relationship batch requires one model class '
                    . 'and one database connection.'
                );
            }

            if ($parent->isDirty()) {
                throw new RelationshipException(
                    'Save or refresh dirty models before loading relations.'
                );
            }
        }

        if ($connection === null) {
            throw new RelationshipException(
                'Relationship connection is missing.'
            );
        }

        if ($connection->transactions()->isFailed()) {
            throw new RelationshipException(
                'Cannot load relationships through a failed transaction.'
            );
        }

        return $connection;
    }

    /**
     * @param list<string|int> $keys
     *
     * @return array<string, list<Model>>
     */
    private function loadDirect(
        ConnectionInterface $connection,
        RelationDefinition $definition,
        array $keys
    ): array {
        $groups = [];

        foreach (
            $this->fetchRelated(
                $connection,
                $definition,
                $keys
            ) as $model
        ) {
            $key = $this->modelKey(
                $model,
                $definition->relatedKey
            );

            if ($key === null) {
                continue;
            }

            $groups[$this->indexKey($key)][] = $model;
        }

        return $groups;
    }

    /**
     * @param list<string|int> $keys
     *
     * @return array<string, list<Model>>
     */
    private function loadPivot(
        ConnectionInterface $connection,
        RelationDefinition $definition,
        array $keys
    ): array {
        $pivot = $definition->pivot();

        /** @var array<string, array<string, string|int>> $links */
        $links = [];

        $relatedKeys = [];

        foreach (
            array_chunk($keys, self::CHUNK_SIZE) as $chunk
        ) {
            $rows = $connection
                ->table($pivot['table'])
                ->select([
                    $pivot['parent'],
                    $pivot['related'],
                ])
                ->whereIn(
                    $pivot['parent'],
                    $chunk
                )
                ->get();

            foreach ($rows as $row) {
                $parent = $this->requiredKey(
                    $row[$pivot['parent']] ?? null
                );

                $related = $this->requiredKey(
                    $row[$pivot['related']] ?? null
                );

                $parentIndex = $this->indexKey(
                    $parent
                );

                $relatedIndex = $this->indexKey(
                    $related
                );

                $links[$parentIndex][$relatedIndex] =
                    $related;

                $relatedKeys[$relatedIndex] =
                    $related;
            }
        }

        $relatedModels = [];

        foreach (
            $this->fetchRelated(
                $connection,
                $definition,
                array_values($relatedKeys)
            ) as $model
        ) {
            $key = $this->requiredKey(
                $model->getAttribute(
                    $definition->relatedKey
                )
            );

            $index = $this->indexKey($key);

            if (isset($relatedModels[$index])) {
                throw new RelationshipException(
                    'Related pivot key is not unique.'
                );
            }

            $relatedModels[$index] = $model;
        }

        $groups = [];

        foreach ($links as $parent => $related) {
            foreach (array_keys($related) as $key) {
                if (!isset($relatedModels[$key])) {
                    continue;
                }

                $groups[$parent][] =
                    $relatedModels[$key];
            }
        }

        return $groups;
    }

    /**
     * @param list<string|int> $keys
     *
     * @return list<Model>
     */
    private function fetchRelated(
        ConnectionInterface $connection,
        RelationDefinition $definition,
        array $keys
    ): array {
        $related = $definition->related;

        $metadata = $related::metadata();

        $models = [];

        foreach (
            array_chunk($keys, self::CHUNK_SIZE) as $chunk
        ) {
            $rows = $connection
                ->table($metadata->table)
                ->whereIn(
                    $definition->relatedKey,
                    $chunk
                )
                ->orderBy($metadata->primaryKey)
                ->get();

            foreach (
                $this->hydrator->hydrateMany(
                    $related,
                    $rows,
                    $connection
                ) as $model
            ) {
                $models[] = $model;
            }
        }

        return $models;
    }

    private function modelKey(
        Model $model,
        string $attribute
    ): string|int|null {
        if (!$model->hasAttribute($attribute)) {
            throw new RelationshipException(
                'Relationship key attribute is missing.'
            );
        }

        $value = $model->getAttribute($attribute);

        return $value === null
            ? null
            : $this->requiredKey($value);
    }

    private function requiredKey(
        mixed $value
    ): string|int {
        if (
            (!is_string($value) && !is_int($value))
            || $value === ''
        ) {
            throw new RelationshipException(
                'Invalid relationship key value.'
            );
        }

        return $value;
    }

    private function indexKey(
        string|int $value
    ): string {
        return 'key:' . (string) $value;
    }
}
