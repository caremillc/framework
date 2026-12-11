<?php

declare(strict_types=1);

namespace Careminate\Database\ORM\Relationship;

use Careminate\Database\ORM\Model;
use Careminate\Database\ORM\Relationship\Exception\RelationshipException;
use Careminate\Database\Schema\Identifier;

/**
 * @phpstan-import-type RelationValue from RelationBag
 */
final class RelationManager
{
    public function __construct(
        private readonly RelationLoader $loader
    ) {
    }

    /**
     * @return RelationValue
     */
    public function load(
        Model $model,
        string $name
    ): Model|array|null {
        $this->loadMissing([$model], $name);

        return $model->getRelation($name);
    }

    /**
     * @return RelationValue
     */
    public function reload(
        Model $model,
        string $name
    ): Model|array|null {
        $model->forgetRelation($name);

        return $this->load($model, $name);
    }

    public function relation(
        Model $model,
        string $name
    ): Relationship {
        $this->definition($model, $name);

        return new Relationship(
            $this,
            $model,
            $name
        );
    }

    /**
     * @param list<Model> $models
     * @param string|list<string> $relations
     */
    public function eagerLoad(
        array $models,
        string|array $relations
    ): void {
        $tree = self::parsePaths($relations);

        $this->loadTree($models, $tree);
    }

    /**
     * @param string|list<string> $relations
     *
     * @return array<string, mixed>
     */
    public static function parsePaths(
        string|array $relations
    ): array {
        $paths = is_string($relations)
            ? [$relations]
            : $relations;

        $tree = [];

        foreach ($paths as $path) {
            $segments = explode('.', $path);

            if (count($segments) > 8) {
                throw new RelationshipException(
                    'Relationship nesting limit exceeded.'
                );
            }

            foreach ($segments as $segment) {
                Identifier::validate($segment);
            }

            $tree = self::addPath(
                $tree,
                $segments
            );
        }

        return $tree;
    }

    /**
     * @param array<string, mixed> $tree
     * @param list<string> $segments
     *
     * @return array<string, mixed>
     */
    private static function addPath(
        array $tree,
        array $segments
    ): array {
        $name = array_shift($segments);

        if ($name === null) {
            return $tree;
        }

        $children = $tree[$name] ?? [];

        if (!is_array($children)) {
            throw new RelationshipException(
                'Invalid relationship tree.'
            );
        }

        /** @var array<string, mixed> $children */
        $tree[$name] = self::addPath(
            $children,
            $segments
        );

        return $tree;
    }

    /**
     * @param list<Model> $models
     * @param array<string, mixed> $tree
     */
    private function loadTree(
        array $models,
        array $tree
    ): void {
        if ($models === []) {
            return;
        }

        foreach ($tree as $name => $children) {
            $this->loadMissing(
                $models,
                $name
            );

            $related = [];

            foreach ($models as $model) {
                $value = $model->getRelation($name);

                if ($value instanceof Model) {
                    $related[spl_object_id($value)] =
                        $value;
                } elseif (is_array($value)) {
                    foreach ($value as $item) {
                        $related[spl_object_id($item)] =
                            $item;
                    }
                }
            }

            if (!is_array($children)) {
                throw new RelationshipException(
                    'Invalid relationship tree.'
                );
            }

            /** @var array<string, mixed> $children */
            $this->loadTree(
                array_values($related),
                $children
            );
        }
    }


    /**
     * @param list<Model> $models
     */
    private function loadMissing(
        array $models,
        string $name
    ): void {
        $missing = [];

        $definition = null;

        $class = null;

        $connection = null;

        foreach ($models as $model) {
            $current = $model->persistenceConnection();

            if (
                !$model->exists()
                || $current === null
                || $model->isDirty()
            ) {
                throw new RelationshipException(
                    'Relationship requires a clean persisted model.'
                );
            }

            if ($current->transactions()->isFailed()) {
                throw new RelationshipException(
                    'Relationship requires a healthy transaction.'
                );
            }

            if ($class === null) {
                $class = $model::class;

                $connection = $current;

                $definition = $this->definition(
                    $model,
                    $name
                );
            }

            if (
                $model::class !== $class
                || $current !== $connection
            ) {
                throw new RelationshipException(
                    'Relationship batch contains incompatible models.'
                );
            }

            if (!$model->relationLoaded($name)) {
                $missing[] = $model;
            }
        }

        if ($missing === []) {
            return;
        }

        $values = $this->loader->load(
            $missing,
            $definition
        );

        foreach ($missing as $index => $model) {
            $model->setRelation(
                $name,
                $values[$index]
            );
        }
    }


    private function definition(
        Model $model,
        string $name
    ): RelationDefinition {
        Identifier::validate($name);

        if ($model->hasAttribute($name)) {
            throw new RelationshipException(
                'Relationship conflicts with a model attribute.'
            );
        }

        return $model::relationships()[$name]
            ?? throw new RelationshipException(
                'Undefined model relationship: ' . $name
            );
    }
}
