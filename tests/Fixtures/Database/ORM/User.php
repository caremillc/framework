<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Database\ORM;

use Careminate\Database\ORM\AttributeCast;
use Careminate\Database\ORM\Model;
use Careminate\Database\ORM\ModelMetadata;

final class User extends Model
{
    public static function metadata(): ModelMetadata
    {
        return new ModelMetadata(
            table: 'users',
            fillable: [
                'name',
                'email',
                'active',
            ],
            casts: [
                'id' => AttributeCast::Integer,
                'name' => AttributeCast::String,
                'email' => AttributeCast::String,
                'active' => AttributeCast::Boolean,
            ],
            hidden: [
                'secret',
            ]
        );
    }
}
