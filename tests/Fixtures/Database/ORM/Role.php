<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Database\ORM;

use Careminate\Database\ORM\AttributeCast;
use Careminate\Database\ORM\Model;
use Careminate\Database\ORM\ModelMetadata;

final class Role extends Model
{
    public static function metadata(): ModelMetadata
    {
        return new ModelMetadata(
            table: 'roles',
            primaryKey: 'code',
            incrementing: false,
            timestamps: false,
            fillable: [
                'code',
                'name',
            ],
            casts: [
                'code' => AttributeCast::String,
                'name' => AttributeCast::String,
            ]
        );
    }
}
