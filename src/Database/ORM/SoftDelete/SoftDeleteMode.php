<?php

declare(strict_types=1);

namespace Careminate\Database\ORM\SoftDelete;

enum SoftDeleteMode
{
    case WithoutTrashed;

    case WithTrashed;

    case OnlyTrashed;
}
