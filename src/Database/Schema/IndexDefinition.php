<?php

declare(strict_types=1);

namespace Careminate\Database\Schema;

use Careminate\Database\Schema\Exception\SchemaException;

final readonly class IndexDefinition
{
    /**
     * @param non-empty-list<string> $columns
     */
    public function __construct(
        public string $name,
        public array $columns,
        public bool $unique = false
    ) {
        Identifier::validate($name);

        foreach ($columns as $column) {
            Identifier::validate($column);
        }

        $normalized = array_map(
            strtolower(...),
            $columns
        );

        if (
            count(array_unique($normalized))
            !== count($columns)
        ) {
            throw new SchemaException(
                'Duplicate index column.'
            );
        }
    }
}
