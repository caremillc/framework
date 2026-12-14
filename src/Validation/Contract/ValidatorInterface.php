<?php

declare(strict_types=1);

namespace Careminate\Validation\Contract;

use Careminate\Validation\ValidationResult;

interface ValidatorInterface
{
    /**
     * @param array<array-key, mixed> $input
     * @param array<string, non-empty-list<RuleInterface>> $rules
     * @param array<string, string> $messages
     */
    public function validate(array $input, array $rules, array $messages = []): ValidationResult;

    /**
     * @param array<array-key, mixed> $input
     * @param array<string, non-empty-list<RuleInterface>> $rules
     * @param array<string, string> $messages
     * @return array<string, mixed>
     */
    public function validateOrFail(array $input, array $rules, array $messages = []): array;
}
