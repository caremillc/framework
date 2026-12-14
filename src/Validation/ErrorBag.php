<?php

declare(strict_types=1);

namespace Careminate\Validation;

use JsonSerializable;

final readonly class ErrorBag implements JsonSerializable
{
    /** @param array<string, non-empty-list<string>> $errors */
    public function __construct(private array $errors = [])
    {
    }

    /** @return array<string, non-empty-list<string>> */
    public function all(): array
    {
        return $this->errors;
    }

    public function has(string $field): bool
    {
        return isset($this->errors[$field]);
    }

    /** @return list<string> */
    public function get(string $field): array
    {
        return $this->errors[$field] ?? [];
    }

    public function first(string $field): ?string
    {
        return $this->errors[$field][0] ?? null;
    }

    public function isEmpty(): bool
    {
        return $this->errors === [];
    }

    /** @return array<string, non-empty-list<string>> */
    public function jsonSerialize(): array
    {
        return $this->errors;
    }
}
