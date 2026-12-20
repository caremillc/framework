<?php

declare(strict_types=1);

namespace Careminate\Localization;

use Careminate\Localization\Exception\LocalizationException;

final class TranslationKey
{
    public static function segment(string $value): void
    {
        if (preg_match('/\A[a-zA-Z0-9_-]{1,64}\z/', $value) !== 1) {
            throw new LocalizationException('Invalid translation segment.');
        }
    }
    /** @return non-empty-list<string> */
    public static function split(string $key): array
    {
        $parts = explode('.', $key);
        if (strlen($key) > 512 || count($parts) < 2 || count($parts) > 16) {
            throw new LocalizationException('Invalid translation key.');
        }
        foreach ($parts as $part) {
            self::segment($part);
        }
        return $parts;
    }
}
