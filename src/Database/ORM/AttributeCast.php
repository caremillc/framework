<?php

declare(strict_types=1);

namespace Careminate\Database\ORM;

enum AttributeCast: string
{
    case Integer = 'integer';

    case Float = 'float';

    case Boolean = 'boolean';

    case String = 'string';
}
