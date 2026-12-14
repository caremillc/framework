<?php

declare(strict_types=1);

namespace Careminate\Validation;

use Careminate\Validation\Contract\RuleInterface;

enum PresenceRule: string implements RuleInterface
{
    case Required = 'required';
    case Nullable = 'nullable';

    public function name(): string
    {
        return $this->value;
    }

    /** @param array<array-key, mixed> $input */
    public function validate(mixed $value, array $input): ?string
    {
        if ($this === self::Nullable) {
            return null;
        }
        return $value === null || (is_string($value) && trim($value) === '') || $value === []
            ? 'This field is required.' : null;
    }
}
