<?php

declare(strict_types=1);

namespace Careminate\Validation;

use Careminate\Validation\Exception\ValidationException;

final readonly class ValidationResult
{
    /** @param array<string, mixed> $data */
    public function __construct(private array $data, private ErrorBag $errors)
    {
    }

    public function errors(): ErrorBag
    {
        return $this->errors;
    }
    public function passes(): bool
    {
        return $this->errors->isEmpty();
    }
    public function fails(): bool
    {
        return !$this->passes();
    }

    /** @return array<string, mixed> */
    public function validated(): array
    {
        if ($this->fails()) {
            throw new ValidationException($this->errors);
        }
        return $this->data;
    }
}
