<?php

declare(strict_types=1);

namespace Careminate\Database\Migration;

final readonly class MigrationRecord
{
    public function __construct(
        public string $name,
        public int $batch
    ) {
    }
}
