<?php

declare(strict_types=1);

namespace Careminate\Database\Schema;

enum ColumnType: string
{
    case Integer = 'integer';

    case BigInteger = 'big_integer';

    case String = 'string';

    case Text = 'text';

    case Boolean = 'boolean';

    case Decimal = 'decimal';

    case Date = 'date';

    case DateTime = 'datetime';

    case Timestamp = 'timestamp';

    case Binary = 'binary';
}
