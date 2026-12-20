<?php

declare(strict_types=1);

namespace Careminate\Localization;

use Careminate\Localization\Exception\LocalizationException;

final readonly class Locale
{
    public string $value;
    public function __construct(string $value)
    {
        $value = str_replace('_', '-', $value);
        if (preg_match('/\A[a-zA-Z]{2,3}(?:-[a-zA-Z]{2})?\z/', $value) !== 1) {
            throw new LocalizationException('Invalid locale.');
        }
        $this->value = strtolower($value);
    }
    public function language(): string
    {
        return explode('-', $this->value, 2)[0];
    }
    public function direction(): string
    {
        return in_array($this->language(), ['ar','fa','he','ur'], true) ? 'rtl' : 'ltr';
    }
    public function __toString(): string
    {
        return $this->value;
    }
}
