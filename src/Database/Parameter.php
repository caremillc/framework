<?php

declare(strict_types=1);

namespace Careminate\Database;

use InvalidArgumentException;
use PDO;

final readonly class Parameter
{
    public function __construct(
        public string|int|bool|null $value,
        public int $type
    ) {
        $valid = match ($type) {
            PDO::PARAM_NULL => $value === null,
            PDO::PARAM_BOOL => is_bool($value),
            PDO::PARAM_INT => is_int($value),
            PDO::PARAM_STR => is_string($value),
            PDO::PARAM_LOB => is_string($value),
            default => false,
        };

        if (!$valid) {
            throw new InvalidArgumentException(
                'Invalid database parameter value or type.'
            );
        }
    }

    public static function from(
        string|int|float|bool|null $value
    ): self {
        return match (true) {
            $value === null => new self(
                null,
                PDO::PARAM_NULL
            ),

            is_bool($value) => new self(
                $value,
                PDO::PARAM_BOOL
            ),

            is_int($value) => new self(
                $value,
                PDO::PARAM_INT
            ),

            is_float($value) => self::fromFloat(
                $value
            ),

            default => new self(
                $value,
                PDO::PARAM_STR
            ),
        };
    }

    public static function binary(
        string $value
    ): self {
        return new self(
            $value,
            PDO::PARAM_LOB
        );
    }

    private static function fromFloat(
        float $value
    ): self {
        if (!is_finite($value)) {
            throw new InvalidArgumentException(
                'Database float parameter must be finite.'
            );
        }

        return new self(
            (string) $value,
            PDO::PARAM_STR
        );
    }
}
