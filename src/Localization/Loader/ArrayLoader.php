<?php

declare(strict_types=1);

namespace Careminate\Localization\Loader;

use Careminate\Localization\Contract\TranslationLoaderInterface;
use Careminate\Localization\Locale;
use Careminate\Localization\TranslationKey;

final readonly class ArrayLoader implements TranslationLoaderInterface
{
    /** @param array<string, array<string, array<string,mixed>>> $translations */
    public function __construct(private array $translations)
    {
    }
    public function load(string $locale, string $group): array
    {
        TranslationKey::segment($group);
        return $this->translations[(new Locale($locale))->value][$group] ?? [];
    }
}
