<?php

declare(strict_types=1);

namespace Careminate\Localization;

use Careminate\Localization\Contract\LocaleResolverInterface;
use Careminate\Localization\Exception\LocalizationException;
use Psr\Http\Message\ServerRequestInterface;

final readonly class LocaleResolver implements LocaleResolverInterface
{
    /** @var list<string> */
    private array $supported;
    private string $default;
    /** @param list<string> $supported */
    public function __construct(array $supported, string $default = 'en')
    {
        $this->supported = array_values(array_unique(array_map(static fn (string $s): string => (new Locale($s))->value, $supported)));
        $this->default = (new Locale($default))->value;
        if (!in_array($this->default, $this->supported, true)) {
            throw new LocalizationException('Unsupported default locale.');
        }
    }
    public function resolve(ServerRequestInterface $request): string
    {
        return $this->negotiate($request->getHeaderLine('Accept-Language'));
    }
    public function negotiate(string $header): string
    {
        if (strlen($header) > 4096) {
            return $this->default;
        }
        $ranges = [];
        foreach (array_slice(explode(',', $header), 0, 64) as $index => $part) {
            if (preg_match('/\A\s*(\*|[a-zA-Z]{2,3}(?:-[a-zA-Z]{2})?)\s*(?:;\s*q=(0(?:\.[0-9]{0,3})?|1(?:\.0{0,3})?))?\s*\z/i', $part, $m) !== 1) {
                continue;
            }
            $ranges[] = ['range' => strtolower($m[1]), 'q' => isset($m[2]) ? (float)$m[2] : 1.0, 'index' => $index];
        }
        usort($ranges, static fn (array $a, array $b): int => ($b['q'] <=> $a['q']) ?: ($a['index'] <=> $b['index']));
        $excluded = static function (string $candidate, string $source) use ($ranges): bool {
            foreach ($ranges as $entry) {
                if ($entry['q'] !== 0.0) {
                    continue;
                }
                $range = $entry['range'];
                if ($range === $candidate || ($range !== '*' && str_starts_with($candidate, $range . '-') && $source !== $candidate) || ($range === '*' && $source === '*')) {
                    return true;
                }
            }
            return false;
        };
        foreach ($ranges as $entry) {
            if ($entry['q'] <= 0) {
                continue;
            }
            $range = $entry['range'];
            $candidates = $range === '*' ? array_values(array_unique([$this->default, ...$this->supported])) : [$range, explode('-', $range, 2)[0]];
            foreach ($candidates as $candidate) {
                if (in_array($candidate, $this->supported, true) && !$excluded($candidate, $range)) {
                    return $candidate;
                }
            }
        }
        return $this->default;
    }
}
