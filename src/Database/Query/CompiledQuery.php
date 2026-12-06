<?php

declare(strict_types=1);

namespace Careminate\Database\Query;

use Careminate\Database\Parameter;

final readonly class CompiledQuery
{
    /**
     * @param list<string|int|float|bool|Parameter|null> $bindings
     */
    public function __construct(
        public string $sql,
        public array $bindings = []
    ) {
    }
}
