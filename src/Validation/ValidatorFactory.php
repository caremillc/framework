<?php

declare(strict_types=1);

namespace Careminate\Validation;

use Careminate\Validation\Contract\RuleInterface;
use Careminate\Validation\Contract\ValidatorInterface;

final class ValidatorFactory implements ValidatorInterface
{
    public function make(): Validator
    {
        return new Validator();
    }

    /**
     * @param array<array-key, mixed> $input
     * @param array<string, non-empty-list<RuleInterface>> $rules
     * @param array<string, string> $messages
     */
    public function validate(array $input, array $rules, array $messages = []): ValidationResult
    {
        return $this->make()->validate($input, $rules, $messages);
    }

    /**
     * @param array<array-key, mixed> $input
     * @param array<string, non-empty-list<RuleInterface>> $rules
     * @param array<string, string> $messages
     * @return array<string, mixed>
     */
    public function validateOrFail(array $input, array $rules, array $messages = []): array
    {
        return $this->make()->validateOrFail($input, $rules, $messages);
    }
}
