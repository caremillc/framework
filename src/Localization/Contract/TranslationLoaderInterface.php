<?php

declare(strict_types=1);

namespace Careminate\Localization\Contract;

interface TranslationLoaderInterface
{
    /** @return array<string, mixed> */
    public function load(string $locale, string $group): array;
}
