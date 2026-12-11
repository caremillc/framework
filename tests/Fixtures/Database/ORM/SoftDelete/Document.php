<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Database\ORM\SoftDelete;

use Careminate\Database\ORM\AttributeCast;
use Careminate\Database\ORM\Model;
use Careminate\Database\ORM\ModelMetadata;

final class Document extends Model
{
    public static function metadata(): ModelMetadata
    {
        return new ModelMetadata(
            table: 'documents',
            timestamps: false,
            fillable: ['title'],
            casts: [
                'id' => AttributeCast::Integer,
                'title' => AttributeCast::String,
                'deleted_at' => AttributeCast::String,
            ],
            softDeletes: true
        );
    }
}
