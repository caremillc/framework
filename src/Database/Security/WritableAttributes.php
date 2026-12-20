<?php

declare(strict_types=1);

namespace Careminate\Database\Security;

use Careminate\Database\ORM\Model;

/** Endpoint-specific writable field allowlist, in addition to ORM fillable. */
final readonly class WritableAttributes
{
    /** @param list<string> $allowed */
    public function __construct(private array $allowed)
    {
        foreach ($allowed as $field) {
            QueryFieldMap::validateIdentifier($field);
        }
    }

    /**
     * Validate the whole input before calling fill(). The caller must still
     * validate field-specific business rules and authorize the operation.
     *
     * @param array<array-key, mixed> $input
     * @return array<string, string|int|float|bool|null>
     */
    public function validated(#[\SensitiveParameter] array $input): array
    {
        $values = [];
        foreach ($input as $field => $value) {
            if (!is_string($field) || !in_array($field, $this->allowed, true)) {
                throw new DatabaseSecurityException('Attribute is not writable.');
            }
            if (!is_scalar($value) && $value !== null) {
                throw new DatabaseSecurityException('Invalid writable attribute value.');
            }
            if (is_float($value) && !is_finite($value)) {
                throw new DatabaseSecurityException('Invalid writable attribute value.');
            }
            $values[$field] = $value;
        }
        return $values;
    }

    /** @param array<array-key, mixed> $input */
    public function apply(Model $model, #[\SensitiveParameter] array $input): void
    {
        $model->fill($this->validated($input));
    }
}
