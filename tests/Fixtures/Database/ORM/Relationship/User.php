<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Database\ORM\Relationship;

use Careminate\Database\ORM\AttributeCast;
use Careminate\Database\ORM\Model;
use Careminate\Database\ORM\ModelMetadata;
use Careminate\Database\ORM\Relationship\RelationDefinition;

final class User extends Model
{
    public static function metadata(): ModelMetadata
    {
        return new ModelMetadata(
            table: 'users',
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
            'profile' => RelationDefinition::hasOne(
                Profile::class,
                'user_id'
            ),

            'posts' => RelationDefinition::hasMany(
                Post::class,
                'user_id'
            ),

            'roles' => RelationDefinition::belongsToMany(
                Role::class,
                'role_user',
                'user_id',
                'role_id'
            ),
        ];
    }
}
