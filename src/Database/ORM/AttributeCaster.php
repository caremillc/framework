<?php

declare(strict_types=1);

namespace Careminate\Database\ORM;

use Careminate\Database\ORM\Exception\ModelException;

final class AttributeCaster
{
    public static function cast(
        mixed $value,
        ?AttributeCast $cast = null
    ): string|int|float|bool|null {
        if ($value === null) {
            return null;
        }

        if ($cast === null) {
            if (
                !is_string($value)
                && !is_int($value)
                && !is_float($value)
                && !is_bool($value)
            ) {
                throw new ModelException(
                    'Unsupported model attribute type.'
                );
            }

            if (is_float($value) && !is_finite($value)) {
                throw new ModelException(
                    'Model attribute must be finite.'
                );
            }

            return $value;
        }

        return match ($cast) {
            AttributeCast::Integer =>
                self::integer($value),

            AttributeCast::Float =>
                self::floatingPoint($value),

            AttributeCast::Boolean =>
                self::boolean($value),

            AttributeCast::String =>
                self::string($value),
        };
    }

    private static function integer(
        mixed $value
    ): int {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value)) {
            $result = filter_var(
                $value,
                FILTER_VALIDATE_INT
            );

            if ($result !== false) {
                return $result;
            }
        }

        throw new ModelException(
            'Invalid integer model attribute.'
        );
    }

    private static function floatingPoint(
        mixed $value
    ): float {
        if (
            is_int($value)
            || is_float($value)
            || (
                is_string($value)
                && is_numeric($value)
            )
        ) {
            $result = (float) $value;

            if (is_finite($result)) {
                return $result;
            }
        }

        throw new ModelException(
            'Invalid floating-point model attribute.'
        );
    }

    private static function boolean(
        mixed $value
    ): bool {
        return match ($value) {
            true, 1, '1', 'true' => true,

            false, 0, '0', 'false' => false,

            default => throw new ModelException(
                'Invalid boolean model attribute.'
            ),
        };
    }

    private static function string(
        mixed $value
    ): string {
        if (is_string($value) || is_int($value)) {
            return (string) $value;
        }

        if (is_float($value) && is_finite($value)) {
            return (string) $value;
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        throw new ModelException(
            'Invalid string model attribute.'
        );
    }
}
