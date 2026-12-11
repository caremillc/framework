<?php

declare(strict_types=1);

namespace Careminate\Database\ORM\SoftDelete;

use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\ORM\Model;
use Careminate\Database\ORM\ModelState;

final class SoftDeleteManager
{
    public function delete(Model $model): void
    {
        $this->change($model, false);
    }

    public function restore(Model $model): void
    {
        $this->change($model, true);
    }

    private function change(
        Model $model,
        bool $restoring
    ): void {
        $metadata = $model::metadata();

        $connection = $model->persistenceConnection();

        $key = $model->key();

        if (
            !$metadata->softDeletes
            || $model->state() !== ModelState::Persisted
            || $connection === null
            || $key === null
        ) {
            throw new SoftDeleteException(
                'Operation requires a persisted '
                . 'soft-delete model.'
            );
        }

        if ($connection->transactions()->isFailed()) {
            throw new SoftDeleteException(
                'Transaction state is unhealthy.'
            );
        }

        if ($model->isDirty()) {
            throw new SoftDeleteException(
                'Save or discard pending model changes first.'
            );
        }

        if (!$model->hasAttribute($metadata->deletedAt)) {
            throw new SoftDeleteException(
                'Soft-delete column is missing.'
            );
        }

        if ($model->trashed() !== $restoring) {
            throw new SoftDeleteException(
                'Invalid soft-delete state transition.'
            );
        }

        $values = [
            $metadata->deletedAt => $restoring
                ? null
                : gmdate('Y-m-d H:i:s'),
        ];

        if ($metadata->timestamps) {
            $values[$metadata->updatedAt] =
                gmdate('Y-m-d H:i:s');
        }

        $row = $connection->transaction(
            static function (
                ConnectionInterface $database
            ) use (
                $metadata,
                $key,
                $values,
                $restoring
            ): array {
                $query = $database
                    ->table($metadata->table)
                    ->where(
                        $metadata->primaryKey,
                        '=',
                        $key
                    );

                if ($restoring) {
                    $query->whereNotNull(
                        $metadata->deletedAt
                    );
                } else {
                    $query->whereNull(
                        $metadata->deletedAt
                    );
                }

                if ($query->update($values) !== 1) {
                    throw new SoftDeleteException(
                        'Record state has changed '
                        . 'or record no longer exists.'
                    );
                }

                return $database
                    ->table($metadata->table)
                    ->where(
                        $metadata->primaryKey,
                        '=',
                        $key
                    )
                    ->first()
                    ?? throw new SoftDeleteException(
                        'Unable to reload modified record.'
                    );
            }
        );

        $model->synchronizePersistence(
            $row,
            $connection
        );
    }
}
