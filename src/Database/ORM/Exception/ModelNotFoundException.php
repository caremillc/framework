<?php

declare(strict_types=1);

namespace Careminate\Database\ORM\Exception;

final class ModelNotFoundException extends ModelException
{
    public function __construct(string $model)
    {
        parent::__construct(
            'Model record not found: ' . $model
        );
    }
}
