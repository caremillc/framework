<?php

declare(strict_types=1);

namespace Careminate\Localization\Loader;

use Careminate\Localization\Contract\TranslationLoaderInterface;
use Careminate\Localization\Exception\LocalizationException;
use Careminate\Localization\Locale;
use Careminate\Localization\TranslationKey;

final readonly class FileLoader implements TranslationLoaderInterface
{
    private string $root;
    public function __construct(string $root)
    {
        $path = realpath($root);
        if ($path === false || !is_dir($path)) {
            throw new LocalizationException('Invalid language directory.');
        }
        $this->root = $path;
    }
    public function load(string $locale, string $group): array
    {
        $locale = (new Locale($locale))->value;
        TranslationKey::segment($group);
        $path = realpath($this->root . DIRECTORY_SEPARATOR . $locale . DIRECTORY_SEPARATOR . $group . '.php');
        if ($path === false) {
            return [];
        }
        $prefix = rtrim($this->root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (!str_starts_with(DIRECTORY_SEPARATOR === '\\' ? strtolower($path) : $path, DIRECTORY_SEPARATOR === '\\' ? strtolower($prefix) : $prefix) || !is_file($path)) {
            throw new LocalizationException('Invalid translation file.');
        }
        $data = (static fn (string $file): mixed => require $file)($path);
        if (!is_array($data)) {
            throw new LocalizationException('Invalid translation group.');
        }
        $result = [];
        foreach ($data as $key => $value) {
            if (!is_string($key)) {
                throw new LocalizationException('Invalid translation key.');
            }
            $result[$key] = $value;
        }
        return $result;
    }
}
