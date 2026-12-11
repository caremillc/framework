<?php

declare(strict_types=1);

namespace Careminate\Database\ORM;

enum ModelState: string
{
    case New = 'new';

    case Persisted = 'persisted';

    case Deleted = 'deleted';
}
