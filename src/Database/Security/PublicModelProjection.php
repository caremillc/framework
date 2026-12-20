<?php

declare(strict_types=1);

namespace Careminate\Database\Security;

use Careminate\Database\ORM\Model;

/** Flat public projection. Never fetch hidden values via getAttribute(). */
final readonly class PublicModelProjection
{
    /** @param list<string> $fields */
    public function __construct(private array $fields)
    {
        foreach ($fields as $field) {
            QueryFieldMap::validateIdentifier($field);
        }
    }

    /** @return array<string, string|int|float|bool|null> */
    public function project(Model $model): array
    {
        $serialized = $model->toArray();
        $result = [];
        foreach ($this->fields as $field) {
            if (!array_key_exists($field, $serialized)) {
                continue;
            }
            $value = $serialized[$field];
            if ((!is_scalar($value) && $value !== null) || (is_float($value) && !is_finite($value))) {
                throw new DatabaseSecurityException('Public projection requires scalar values.');
            }
            $result[$field] = $value;
        }
        return $result;
    }
}
