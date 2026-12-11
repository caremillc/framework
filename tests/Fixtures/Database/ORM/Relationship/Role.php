<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Database\ORM\Relationship;

use Careminate\Database\ORM\AttributeCast;
use Careminate\Database\ORM\Model;
use Careminate\Database\ORM\ModelMetadata;
use Careminate\Database\ORM\Relationship\RelationDefinition;

final class Role extends Model
{
    public static function metadata(): ModelMetadata
    {
        return new ModelMetadata(
            table: 'roles',
            timestamps: false,
            fillable: ['name'],
            casts: [
                'id' => AttributeCast::Integer,
            ]
        );
    }

    /**
     * @return array<string, RelationDefinition>
     */
    public static function relationships(): array
    {
        return [
            'users' => RelationDefinition::belongsToMany(
                User::class,
                'role_user',
                'role_id',
                'user_id'
            ),
        ];
    }
}
