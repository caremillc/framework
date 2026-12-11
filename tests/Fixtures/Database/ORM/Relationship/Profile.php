<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Database\ORM\Relationship;

use Careminate\Database\ORM\AttributeCast;
use Careminate\Database\ORM\Model;
use Careminate\Database\ORM\ModelMetadata;
use Careminate\Database\ORM\Relationship\RelationDefinition;

final class Profile extends Model
{
    public static function metadata(): ModelMetadata
    {
        return new ModelMetadata(
            table: 'profiles',
            timestamps: false,
            fillable: ['user_id', 'name'],
            casts: [
                'id' => AttributeCast::Integer,
                'user_id' => AttributeCast::Integer,
            ]
        );
    }

    /**
     * @return array<string, RelationDefinition>
     */
    public static function relationships(): array
    {
        return [
            'user' => RelationDefinition::belongsTo(
                User::class,
                'user_id'
            ),
        ];
    }
}
