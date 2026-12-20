<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Database\Security;

use Careminate\Database\ORM\AttributeCast;
use Careminate\Database\ORM\Model;
use Careminate\Database\ORM\ModelMetadata;

final class SecurityRecord extends Model
{
    public static function metadata(): ModelMetadata
    {
        return new ModelMetadata(
            table: 'security_records',
            fillable: ['title'],
            casts: [
                'id' => AttributeCast::Integer,
                'owner_id' => AttributeCast::Integer,
                'title' => AttributeCast::String,
                'secret' => AttributeCast::String,
            ],
            hidden: ['secret'],
        );
    }
}
