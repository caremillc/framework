<?php

declare(strict_types=1);

namespace Careminate\Database\ORM;

use Careminate\Database\ORM\Exception\ModelException;
use Careminate\Database\Schema\Identifier;

final readonly class ModelMetadata
{
    /**
     * @param list<string> $fillable
     * @param array<string, AttributeCast> $casts
     * @param list<string> $hidden
     */
    public function __construct(
        public string $table,
        public string $primaryKey = 'id',
        public ?string $connection = null,
        public bool $incrementing = true,
        public bool $timestamps = true,
        public array $fillable = [],
        public array $casts = [],
        public array $hidden = [],
        public string $createdAt = 'created_at',
        public string $updatedAt = 'updated_at',
        public bool $softDeletes = false,
        public string $deletedAt = 'deleted_at',
    ) {

        Identifier::validate($table);

        Identifier::validate($primaryKey);

        if ($this->softDeletes) {
            Identifier::validate($this->deletedAt);

            if (
                $this->deletedAt === $this->primaryKey
                || $this->deletedAt === $this->createdAt
                || $this->deletedAt === $this->updatedAt
            ) {
                throw new ModelException(
                    'Invalid soft-delete column.'
                );
            }

            if ($this->isFillable($this->deletedAt)) {
                throw new ModelException(
                    'Soft-delete column cannot be mass assigned.'
                );
            }
        }
        if (
            $connection !== null
            && preg_match(
                '/^[a-zA-Z0-9_-]+$/D',
                $connection
            ) !== 1
        ) {
            throw new ModelException(
                'Invalid model connection name.'
            );
        }

        foreach (
            [
                ...$fillable,
                ...array_keys($casts),
                ...$hidden,
            ] as $attribute
        ) {
            Identifier::validate($attribute);
        }

        if (
            count(array_unique($fillable))
            !== count($fillable)
        ) {
            throw new ModelException(
                'Duplicate fillable attribute.'
            );
        }

        if ($timestamps) {
            Identifier::validate($createdAt);

            Identifier::validate($updatedAt);

            if (
                count(array_unique(array_map(
                    strtolower(...),
                    [
                        $primaryKey,
                        $createdAt,
                        $updatedAt,
                    ]
                ))) !== 3
            ) {
                throw new ModelException(
                    'Conflicting model timestamp configuration.'
                );
            }
        }

        if (
            $incrementing
            && in_array($primaryKey, $fillable, true)
        ) {
            throw new ModelException(
                'Generated primary key cannot be fillable.'
            );
        }

        if (
            $timestamps
            && (
                in_array($createdAt, $fillable, true)
                || in_array($updatedAt, $fillable, true)
            )
        ) {
            throw new ModelException(
                'Managed timestamps cannot be fillable.'
            );
        }

        $keyCast = $casts[$primaryKey] ?? null;

        if (
            $keyCast !== null
            && !in_array(
                $keyCast,
                [
                    AttributeCast::Integer,
                    AttributeCast::String,
                ],
                true
            )
        ) {
            throw new ModelException(
                'Primary key requires an integer or string cast.'
            );
        }
    }

    public function isFillable(
        string $attribute
    ): bool {
        return in_array(
            $attribute,
            $this->fillable,
            true
        );
    }

    public function castFor(
        string $attribute
    ): ?AttributeCast {
        return $this->casts[$attribute] ?? null;
    }
}
