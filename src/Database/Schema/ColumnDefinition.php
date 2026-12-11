<?php

declare(strict_types=1);

namespace Careminate\Database\Schema;

use Careminate\Database\Schema\Exception\SchemaException;

final class ColumnDefinition
{
    private bool $nullable = false;

    private bool $unsigned = false;

    private bool $autoIncrement = false;

    private bool $primary = false;

    private bool $unique = false;

    private bool $hasDefault = false;

    private bool $currentTimestamp = false;

    private string|int|float|bool|null $default = null;

    public function __construct(
        public readonly string $name,
        public readonly ColumnType $type,
        public readonly ?int $length = null,
        public readonly ?int $precision = null,
        public readonly ?int $scale = null
    ) {
        Identifier::validate($name);
    }

    public function nullable(
        bool $enabled = true
    ): self {
        $this->nullable = $enabled;

        return $this;
    }

    public function unsigned(
        bool $enabled = true
    ): self {
        if (
            !in_array(
                $this->type,
                [
                    ColumnType::Integer,
                    ColumnType::BigInteger,
                    ColumnType::Decimal,
                ],
                true
            )
        ) {
            throw new SchemaException(
                'Column type does not support unsigned values.'
            );
        }

        $this->unsigned = $enabled;

        return $this;
    }

    public function autoIncrement(): self
    {
        if (
            !in_array(
                $this->type,
                [
                    ColumnType::Integer,
                    ColumnType::BigInteger,
                ],
                true
            )
        ) {
            throw new SchemaException(
                'Auto increment requires an integer column.'
            );
        }

        $this->autoIncrement = true;

        $this->primary = true;

        return $this;
    }

    public function primary(): self
    {
        $this->primary = true;

        return $this;
    }

    public function unique(): self
    {
        $this->unique = true;

        return $this;
    }

    public function default(
        string|int|float|bool|null $value
    ): self {
        if (
            is_float($value)
            && !is_finite($value)
        ) {
            throw new SchemaException(
                'Column default must be finite.'
            );
        }

        $this->default = $value;

        $this->hasDefault = true;

        $this->currentTimestamp = false;

        return $this;
    }

    public function useCurrent(): self
    {
        if (
            !in_array(
                $this->type,
                [
                    ColumnType::DateTime,
                    ColumnType::Timestamp,
                ],
                true
            )
        ) {
            throw new SchemaException(
                'Current timestamp requires a temporal column.'
            );
        }

        $this->currentTimestamp = true;

        $this->hasDefault = true;

        $this->default = null;

        return $this;
    }

    public function isNullable(): bool
    {
        return $this->nullable;
    }

    public function isUnsigned(): bool
    {
        return $this->unsigned;
    }

    public function isAutoIncrement(): bool
    {
        return $this->autoIncrement;
    }

    public function isPrimary(): bool
    {
        return $this->primary;
    }

    public function isUnique(): bool
    {
        return $this->unique;
    }

    public function hasDefault(): bool
    {
        return $this->hasDefault;
    }

    public function usesCurrentTimestamp(): bool
    {
        return $this->currentTimestamp;
    }

    public function defaultValue(): string|int|float|bool|null
    {
        return $this->default;
    }
}
