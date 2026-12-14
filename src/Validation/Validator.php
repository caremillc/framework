<?php

declare(strict_types=1);

namespace Careminate\Validation;

use Careminate\Validation\Contract\RuleInterface;
use Careminate\Validation\Contract\ValidatorInterface;

final class Validator implements ValidatorInterface
{
    /**
     * @param array<array-key, mixed> $input
     * @param array<string, non-empty-list<RuleInterface>> $rules
     * @param array<string, string> $messages
     */
    public function validate(array $input, array $rules, array $messages = []): ValidationResult
    {
        $errors = [];
        $data = [];
        $parents = [];
        foreach ($rules as $field => $fieldRules) {
            InputPath::assertValid($field);
            foreach (array_keys($rules) as $other) {
                if (str_starts_with($other, $field . '.')) {
                    $parents[$field] = true;
                    break;
                }
            }
        }
        foreach ($rules as $field => $fieldRules) {
            [$present, $value] = InputPath::read($input, $field);
            $required = in_array(PresenceRule::Required, $fieldRules, true);
            $nullable = in_array(PresenceRule::Nullable, $fieldRules, true);
            if (!$present && !$required) {
                continue;
            }
            if ($required && PresenceRule::Required->validate($value, $input) !== null) {
                $errors[$field] = [$messages[$field . '.required'] ?? 'This field is required.'];
                continue;
            }
            if ($value === null && !$nullable) {
                $errors[$field] = [$messages[$field . '.nullable'] ?? 'This field cannot be null.'];
                continue;
            }
            if ($value !== null) {
                foreach ($fieldRules as $rule) {
                    if ($rule instanceof PresenceRule) {
                        continue;
                    }
                    $message = $rule->validate($value, $input);
                    if ($message !== null) {
                        $errors[$field] = [$messages[$field . '.' . $rule->name()] ?? $message];
                        break;
                    }
                }
            }
            if (!isset($errors[$field]) && !isset($parents[$field])) {
                $data = InputPath::write($data, $field, $value);
            }
        }
        return new ValidationResult($data, new ErrorBag($errors));
    }

    /**
     * @param array<array-key, mixed> $input
     * @param array<string, non-empty-list<RuleInterface>> $rules
     * @param array<string, string> $messages
     * @return array<string, mixed>
     */
    public function validateOrFail(array $input, array $rules, array $messages = []): array
    {
        return $this->validate($input, $rules, $messages)->validated();
    }
}
