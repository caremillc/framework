<?php

declare(strict_types=1);

namespace Careminate\Validation\Contract;

interface RuleInterface
{
    public function name(): string;

    /** @param array<array-key, mixed> $input */
    public function validate(mixed $value, array $input): ?string;
}
