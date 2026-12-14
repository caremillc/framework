<?php

declare(strict_types=1);

namespace Careminate\Validation;

use Careminate\Validation\Contract\RuleInterface;
use Closure;
use InvalidArgumentException;

final readonly class CallbackRule implements RuleInterface
{
    /** @param Closure(mixed, array<array-key, mixed>): ?string $callback */
    public function __construct(private string $ruleName, private Closure $callback)
    {
        if (preg_match('/\A[a-z][a-z0-9_]*\z/D', $ruleName) !== 1) {
            throw new InvalidArgumentException('Invalid rule name.');
        }
    }

    public function name(): string
    {
        return $this->ruleName;
    }

    /** @param array<array-key, mixed> $input */
    public function validate(mixed $value, array $input): ?string
    {
        return ($this->callback)($value, $input);
    }
}
