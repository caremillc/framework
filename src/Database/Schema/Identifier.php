<?php

declare(strict_types=1);

namespace Careminate\Database\Schema;

use Careminate\Database\Schema\Exception\SchemaException;

final class Identifier
{
    public static function validate(
        string $identifier
    ): string {
        if (
            strlen($identifier) > 64
            || preg_match(
                '/^[a-zA-Z_][a-zA-Z0-9_]*$/D',
                $identifier
            ) !== 1
        ) {
            throw new SchemaException(
                'Invalid schema identifier.'
            );
        }

        return $identifier;
    }

    /**
     * @param non-empty-list<string> $columns
     */
    public static function generated(
        string $table,
        array $columns,
        string $suffix
    ): string {
        $name = strtolower(
            $table
            . '_'
            . implode('_', $columns)
            . '_'
            . $suffix
        );

        if (strlen($name) > 64) {
            $name = substr($name, 0, 47)
                . '_'
                . substr(
                    hash('sha256', $name),
                    0,
                    16
                );
        }

        return self::validate($name);
    }
}
