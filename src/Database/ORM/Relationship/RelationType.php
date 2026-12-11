<?php

declare(strict_types=1);

namespace Careminate\Database\ORM\Relationship;

enum RelationType: string
{
    case HasOne = 'has_one';

    case HasMany = 'has_many';

    case BelongsTo = 'belongs_to';

    case BelongsToMany = 'belongs_to_many';

    public function isMany(): bool
    {
        return match ($this) {
            self::HasMany,
            self::BelongsToMany => true,

            self::HasOne,
            self::BelongsTo => false,
        };
    }
}
