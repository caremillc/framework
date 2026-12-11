<?php

declare(strict_types=1);

namespace Careminate\Database\ORM\Event\Exception;

use Careminate\Database\ORM\Event\ModelEventType;

final class ModelEventCancelledException extends ModelEventException
{
    public function __construct(
        public readonly ModelEventType $event
    ) {
        parent::__construct(
            'Model operation cancelled during '
            . $event->value
            . ' event.'
        );
    }
}
