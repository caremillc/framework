<?php

declare(strict_types=1);

namespace Careminate\Localization\Contract;

interface TranslatorInterface
{
    /** @param array<string, string|int|float> $parameters */
    public function translate(string $key, array $parameters = [], ?string $locale = null): string;
    public function has(string $key, ?string $locale = null): bool;
}
