<?php

declare(strict_types=1);

namespace Careminate\Database\ORM\Relationship;

use Careminate\Database\ORM\Model;
use Careminate\Database\ORM\Relationship\Exception\RelationshipException;
use Careminate\Database\Schema\Identifier;

final readonly class RelationDefinition
{
    /**
     * @param class-string<Model> $related
     */
    private function __construct(
        public RelationType $type,
        public string $related,
        public string $parentKey,
        public string $relatedKey,
        public ?string $pivotTable = null,
        public ?string $pivotParentKey = null,
        public ?string $pivotRelatedKey = null
    ) {
        Identifier::validate($parentKey);

        Identifier::validate($relatedKey);

        if ($pivotTable !== null) {
            Identifier::validate($pivotTable);
        }

        if ($pivotParentKey !== null) {
            Identifier::validate($pivotParentKey);
        }

        if ($pivotRelatedKey !== null) {
            Identifier::validate($pivotRelatedKey);
        }

        if (
            $pivotParentKey !== null
            && $pivotRelatedKey !== null
            && strtolower($pivotParentKey)
                === strtolower($pivotRelatedKey)
        ) {
            throw new RelationshipException(
                'Pivot key columns must be distinct.'
            );
        }
    }

    /**
     * @param class-string<Model> $related
     */
    public static function hasOne(
        string $related,
        string $foreignKey,
        string $localKey = 'id'
    ): self {
        return new self(
            RelationType::HasOne,
            $related,
            $localKey,
            $foreignKey
        );
    }

    /**
     * @param class-string<Model> $related
     */
    public static function hasMany(
        string $related,
        string $foreignKey,
        string $localKey = 'id'
    ): self {
        return new self(
            RelationType::HasMany,
            $related,
            $localKey,
            $foreignKey
        );
    }

    /**
     * @param class-string<Model> $related
     */
    public static function belongsTo(
        string $related,
        string $foreignKey,
        string $ownerKey = 'id'
    ): self {
        return new self(
            RelationType::BelongsTo,
            $related,
            $foreignKey,
            $ownerKey
        );
    }

    /**
     * @param class-string<Model> $related
     */
    public static function belongsToMany(
        string $related,
        string $pivotTable,
        string $foreignPivotKey,
        string $relatedPivotKey,
        string $parentKey = 'id',
        string $relatedKey = 'id'
    ): self {
        return new self(
            RelationType::BelongsToMany,
            $related,
            $parentKey,
            $relatedKey,
            $pivotTable,
            $foreignPivotKey,
            $relatedPivotKey
        );
    }

    /**
     * @return array{
     *     table: string,
     *     parent: string,
     *     related: string
     * }
     */
    public function pivot(): array
    {
        if (
            $this->pivotTable === null
            || $this->pivotParentKey === null
            || $this->pivotRelatedKey === null
        ) {
            throw new RelationshipException(
                'Relationship does not define a pivot table.'
            );
        }

        return [
            'table' => $this->pivotTable,
            'parent' => $this->pivotParentKey,
            'related' => $this->pivotRelatedKey,
        ];
    }
}
