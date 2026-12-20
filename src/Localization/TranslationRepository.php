<?php

declare(strict_types=1);

namespace Careminate\Localization;

use Careminate\Localization\Contract\TranslationLoaderInterface;
use Careminate\Localization\Exception\LocalizationException;

final class TranslationRepository
{
    /** @var array<string,array<string,mixed>> */
    private array $groups = [];
    public function __construct(private readonly TranslationLoaderInterface $loader)
    {
    }
    public function find(string $locale, string $key): ?string
    {
        $locale = (new Locale($locale))->value;
        $parts = TranslationKey::split($key);
        $group = array_shift($parts);
        $cache = $locale . ':' . $group;
        if (!isset($this->groups[$cache])) {
            if (count($this->groups) >= 256) {
                $this->groups = [];
            }
            $this->groups[$cache] = $this->loader->load($locale, $group);
        }
        $value = $this->groups[$cache];
        foreach ($parts as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return null;
            }
            $value = $value[$part];
        }
        if (!is_string($value) || preg_match('//u', $value) !== 1) {
            throw new LocalizationException('Translation must be UTF-8 text.');
        }
        return $value;
    }
}
