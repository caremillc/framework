<?php

declare(strict_types=1);

namespace Careminate\Localization;

use Careminate\Localization\Contract\TranslatorInterface;
use Careminate\Localization\Exception\LocalizationException;

final readonly class Translator implements TranslatorInterface
{
    private Locale $default;
    private Locale $fallback;
    public function __construct(private TranslationRepository $repository, string $default = 'en', string $fallback = 'en')
    {
        $this->default = new Locale($default);
        $this->fallback = new Locale($fallback);
    }
    /** @return array{string,string}|null */
    private function find(string $key, ?string $locale): ?array
    {
        $requested = $locale === null ? $this->default : new Locale($locale);
        foreach (array_unique([$requested->value, $requested->language(), $this->fallback->value, $this->fallback->language()]) as $candidate) {
            $text = $this->repository->find($candidate, $key);
            if ($text !== null) {
                return [$candidate, $text];
            }
        }
        return null;
    }
    public function has(string $key, ?string $locale = null): bool
    {
        return $this->find($key, $locale) !== null;
    }
    public function translate(string $key, array $parameters = [], ?string $locale = null): string
    {
        $match = $this->find($key, $locale);
        if ($match === null) {
            return $key;
        }
        [$language, $pattern] = $match;
        foreach ($parameters as $name => $value) {
            TranslationKey::segment($name);
            if (is_float($value) && !is_finite($value)) {
                throw new LocalizationException('Invalid translation parameter.');
            }
        }
        if ($pattern === '') {
            return '';
        }
        $result = \MessageFormatter::formatMessage($language, $pattern, $parameters);
        if ($result === false) {
            throw new LocalizationException('Translation formatting failed.');
        }
        return $result;
    }
}
