<?php

declare(strict_types=1);

namespace Careminate\Database\ORM;

use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\Contract\ConnectionManagerInterface;
use Careminate\Database\ORM\Event\Exception\ModelEventException;
use Careminate\Database\ORM\Event\ModelEvent;
use Careminate\Database\ORM\Event\ModelEventDispatcher;
use Careminate\Database\ORM\Event\ModelEventType;
use Careminate\Database\ORM\Exception\ModelException;
use Careminate\Database\ORM\Exception\ModelNotFoundException;
use Careminate\Database\ORM\Relationship\RelationLoader;
use Careminate\Database\ORM\Relationship\RelationManager;
use Careminate\Database\ORM\Scope\ScopeRegistry;
use Careminate\Database\ORM\SoftDelete\SoftDeleteManager;
use Throwable;

final class ModelManager
{
    private readonly RelationManager $relations;
    private readonly ScopeRegistry $scopes;

    private readonly SoftDeleteManager $softDeletes;
    public function __construct(
        private readonly ConnectionManagerInterface $database,
        private readonly ModelHydrator $hydrator,
        ?RelationManager $relations = null,
        ?ScopeRegistry $scopes = null,
        ?SoftDeleteManager $softDeletes = null
    ) {
        $this->relations = $relations
            ?? new RelationManager(
                new RelationLoader($hydrator)
            );
        $this->scopes = $scopes ?? new ScopeRegistry();

        $this->softDeletes =
            $softDeletes ?? new SoftDeleteManager();
    }

    public function relations(): RelationManager
    {
        return $this->relations;
    }
    /**
     * @template T of Model
     *
     * @param class-string<T> $model
     *
     * @return ModelQuery<T>
     */
    public function query(
        string $model,
        ?string $connection = null
    ): ModelQuery {
        $database = $this->database->connection(
            $connection ?? $model::metadata()->connection
        );

        $this->assertHealthy($database);

        return new ModelQuery(
            $model,
            $database,
            $this->hydrator,
            $this->relations,
            $this->scopes
        );
    }

    private function dispatchPostEvent(
        ModelEvent $event
    ): void {
        try {
            $this->events()->dispatch($event);
        } catch (Throwable $exception) {
            throw new ModelEventException(
                'Post-persistence observer failed. '
                    . 'The database operation may already be committed.',
                0,
                $exception
            );
        }
    }
    /**
     * @template T of Model
     *
     * @param class-string<T> $model
     * @param array<string, mixed> $attributes
     *
     * @return T
     */
    public function create(
        string $model,
        array $attributes,
        ?string $connection = null
    ): Model {
        $instance = new $model();

        $instance->fill($attributes);

        $this->save(
            $instance,
            $connection
        );

        return $instance;
    }

    public function save(
        Model $model,
        ?string $connection = null
    ): void {
        if ($model->state() === ModelState::Deleted) {
            throw new ModelException(
                'Cannot save a deleted model.'
            );
        }

        $database = $this->resolveConnection(
            $model,
            $connection
        );

        $this->assertHealthy($database);

        $this->events()->guard(
            $model,
            function () use ($model, $database): void {
                $events = $this->events();

                $events->dispatch(
                    ModelEvent::capture(
                        ModelEventType::Saving,
                        $model,
                        $database
                    )
                );

                if ($model->exists() && !$model->isDirty()) {
                    $this->dispatchPostEvent(
                        ModelEvent::capture(
                            ModelEventType::Saved,
                            $model,
                            $database
                        )
                    );

                    return;
                }

                $creating = !$model->exists();

                $events->dispatch(
                    ModelEvent::capture(
                        $creating
                            ? ModelEventType::Creating
                            : ModelEventType::Updating,
                        $model,
                        $database
                    )
                );

                $original = $model->getOriginal();

                $dirty = $model->getDirty();

                if ($creating) {
                    $this->insert($model, $database);
                } else {
                    $this->update($model, $database);
                }

                $this->dispatchPostEvent(
                    new ModelEvent(
                        $creating
                            ? ModelEventType::Created
                            : ModelEventType::Updated,
                        $model,
                        $database,
                        $original,
                        $dirty
                    )
                );

                $this->dispatchPostEvent(
                    new ModelEvent(
                        ModelEventType::Saved,
                        $model,
                        $database,
                        $original,
                        $dirty
                    )
                );
            }
        );
    }

    public function delete(Model $model): void
    {
        if (!$model->usesSoftDeletes()) {
            $this->forceDelete($model);

            return;
        }

        $this->events()->guard(
            $model,
            function () use ($model): void {
                $database = $this->persistedConnection($model);

                $this->events()->dispatch(
                    ModelEvent::capture(
                        ModelEventType::Deleting,
                        $model,
                        $database
                    )
                );

                $original = $model->getOriginal();

                $this->softDeletes->delete($model);

                $this->dispatchPostEvent(
                    new ModelEvent(
                        ModelEventType::Deleted,
                        $model,
                        $database,
                        $original,
                        []
                    )
                );
            }
        );
    }


    public function forceDelete(Model $model): void
    {
        $database = $this->persistedConnection($model);

        $this->events()->guard(
            $model,
            function () use ($model, $database): void {
                $this->events()->dispatch(
                    ModelEvent::capture(
                        ModelEventType::Deleting,
                        $model,
                        $database
                    )
                );

                $key = $this->requiredKey($model);

                $metadata = $model::metadata();

                $original = $model->getOriginal();

                $dirty = $model->getDirty();

                $database->transaction(
                    static function (
                        ConnectionInterface $connection
                    ) use ($metadata, $key, $model): void {
                        $affected = $connection
                            ->table($metadata->table)
                            ->where(
                                $metadata->primaryKey,
                                '=',
                                $key
                            )
                            ->delete();

                        if ($affected === 0) {
                            throw new ModelNotFoundException(
                                $model::class
                            );
                        }

                        if ($affected !== 1) {
                            throw new ModelException(
                                'Unexpected model deletion row count.'
                            );
                        }
                    }
                );

                $model->markDeleted();

                $this->dispatchPostEvent(
                    new ModelEvent(
                        ModelEventType::Deleted,
                        $model,
                        $database,
                        $original,
                        $dirty
                    )
                );
            }
        );
    }


    public function refresh(
        Model $model
    ): void {
        $database = $this->persistedConnection($model);

        $row = $this->findRow(
            $database,
            $model::metadata(),
            $this->requiredKey($model),
            $model::class
        );

        $model->synchronizePersistence(
            $row,
            $database
        );
    }

    public function restore(Model $model): void
    {
        $this->events()->guard(
            $model,
            function () use ($model): void {
                $database = $this->persistedConnection($model);

                $this->events()->dispatch(
                    ModelEvent::capture(
                        ModelEventType::Restoring,
                        $model,
                        $database
                    )
                );

                $original = $model->getOriginal();

                $this->softDeletes->restore($model);

                $this->dispatchPostEvent(
                    new ModelEvent(
                        ModelEventType::Restored,
                        $model,
                        $database,
                        $original,
                        []
                    )
                );
            }
        );
    }

    private function insert(
        Model $model,
        ConnectionInterface $database
    ): void {
        $metadata = $model::metadata();

        $attributes = $model->getAttributes();

        $key = $model->key();

        if ($metadata->incrementing) {
            if ($key !== null) {
                throw new ModelException(
                    'Generated primary key cannot be supplied.'
                );
            }

            unset($attributes[$metadata->primaryKey]);
        } elseif ($key === null || $key === '') {
            throw new ModelException(
                'Model requires an assigned primary key.'
            );
        }

        if ($metadata->timestamps) {
            $timestamp = gmdate('Y-m-d H:i:s');

            $attributes[$metadata->createdAt] = $timestamp;

            $attributes[$metadata->updatedAt] = $timestamp;
        }

        if ($attributes === []) {
            throw new ModelException(
                'Cannot insert an empty model.'
            );
        }

        $row = $database->transaction(
            function (
                ConnectionInterface $connection
            ) use (
                $model,
                $metadata,
                $attributes,
                $key
            ): array {
                $builder = $connection->table(
                    $metadata->table
                );

                if ($metadata->incrementing) {
                    $identifier = $builder->insertGetId(
                        $attributes
                    );
                } else {
                    if ($builder->insert($attributes) !== 1) {
                        throw new ModelException(
                            'Unexpected model insertion row count.'
                        );
                    }

                    $identifier = $key
                        ?? throw new ModelException(
                            'Assigned primary key is missing.'
                        );
                }

                $row = $this->findRow(
                    $connection,
                    $metadata,
                    $identifier,
                    $model::class
                );

                $validated = $this->hydrator->hydrate(
                    $model::class,
                    $row,
                    $connection,
                    dispatchRetrieved: false
                );

                return $validated->getAttributes();
            }
        );

        $model->synchronizePersistence(
            $row,
            $database
        );
    }

    private function update(
        Model $model,
        ConnectionInterface $database
    ): void {
        $metadata = $model::metadata();

        $key = $this->requiredKey($model);

        $dirty = $model->getDirty();

        unset($dirty[$metadata->primaryKey]);

        if ($metadata->timestamps) {
            if (
                array_key_exists(
                    $metadata->createdAt,
                    $dirty
                )
                || array_key_exists(
                    $metadata->updatedAt,
                    $dirty
                )
            ) {
                throw new ModelException(
                    'Managed timestamps cannot be changed manually.'
                );
            }
        }

        if ($dirty === []) {
            return;
        }

        if ($metadata->timestamps) {
            $dirty[$metadata->updatedAt] =
                gmdate('Y-m-d H:i:s');
        }

        $row = $database->transaction(
            function (
                ConnectionInterface $connection
            ) use (
                $metadata,
                $key,
                $dirty,
                $model
            ): array {
                $affected = $connection
                    ->table($metadata->table)
                    ->where(
                        $metadata->primaryKey,
                        '=',
                        $key
                    )
                    ->update($dirty);

                if ($affected > 1) {
                    throw new ModelException(
                        'Unexpected model update row count.'
                    );
                }

                // MySQL may report zero affected rows
                // when the supplied values already match.

                $row = $this->findRow(
                    $connection,
                    $metadata,
                    $key,
                    $model::class
                );

                $validated = $this->hydrator->hydrate(
                    $model::class,
                    $row,
                    $connection,
                    dispatchRetrieved: false
                );
                if ($validated->key() !== $key) {
                    throw new ModelException(
                        'Model identity changed during update.'
                    );
                }

                return $validated->getAttributes();
            }
        );

        $model->synchronizePersistence(
            $row,
            $database
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function findRow(
        ConnectionInterface $database,
        ModelMetadata $metadata,
        string|int $key,
        string $model
    ): array {
        return $database
            ->table($metadata->table)
            ->where(
                $metadata->primaryKey,
                '=',
                $key
            )
            ->first()
            ?? throw new ModelNotFoundException($model);
    }

    private function requiredKey(
        Model $model
    ): string|int {
        $key = $model->key();

        if ($key === null || $key === '') {
            throw new ModelException(
                'Model primary key is missing.'
            );
        }

        return $key;
    }

    private function persistedConnection(
        Model $model
    ): ConnectionInterface {
        if (!$model->exists()) {
            throw new ModelException(
                'Operation requires a persisted model.'
            );
        }

        $connection = $model->persistenceConnection()
            ?? throw new ModelException(
                'Model persistence connection is missing.'
            );

        $this->assertHealthy($connection);

        return $connection;
    }

    private function resolveConnection(
        Model $model,
        ?string $name
    ): ConnectionInterface {
        $original = $model->persistenceConnection();

        if ($original !== null) {
            if (
                $name !== null
                && $this->database->connection($name)
                !== $original
            ) {
                throw new ModelException(
                    'Cannot save model through another connection.'
                );
            }

            return $original;
        }

        return $this->database->connection(
            $name ?? $model::metadata()->connection
        );
    }

    private function assertHealthy(
        ConnectionInterface $database
    ): void {
        if ($database->transactions()->isFailed()) {
            throw new ModelException(
                'Model operation requires a healthy '
                    . 'database transaction state.'
            );
        }
    }

    public function events(): ModelEventDispatcher
    {
        return $this->hydrator->events();
    }
    public function scopes(): ScopeRegistry
    {
        return $this->scopes;
    }
    public function softDeletes(): SoftDeleteManager
    {
        return $this->softDeletes;
    }
}
