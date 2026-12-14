<?php

declare(strict_types=1);

namespace Careminate\Validation;

use InvalidArgumentException;

final class InputPath
{
    public static function assertValid(string $path): void
    {
        if (preg_match('/\A[A-Za-z_][A-Za-z0-9_]*(?:\.(?:[A-Za-z_][A-Za-z0-9_]*|0|[1-9][0-9]*)){0,31}\z/D', $path) !== 1) {
            throw new InvalidArgumentException('Invalid validation field path.');
        }
    }

    /**
     * @param array<array-key, mixed> $input
     * @return array{bool, mixed}
     */
    public static function read(array $input, string $path): array
    {
        self::assertValid($path);
        $value = $input;
        foreach (explode('.', $path) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return [false, null];
            }
            $value = $value[$segment];
        }
        return [true, $value];
    }

    /**
     * @param array<array-key, mixed> $data
     * @param non-empty-list<string> $segments
     * @return array<array-key, mixed>
     */
    private static function insert(array $data, array $segments, mixed $value): array
    {
        $key = $segments[0];
        $segments = array_slice($segments, 1);
        if ($segments === []) {
            $data[$key] = $value;
            return $data;
        }
        $child = $data[$key] ?? [];
        $data[$key] = self::insert(is_array($child) ? $child : [], $segments, $value);
        return $data;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public static function write(array $data, string $path, mixed $value): array
    {
        self::assertValid($path);
        $segments = explode('.', $path);
        $key = $segments[0];
        $segments = array_slice($segments, 1);
        if ($segments === []) {
            $data[$key] = $value;
        } else {
            $child = $data[$key] ?? [];
            $data[$key] = self::insert(is_array($child) ? $child : [], $segments, $value);
        }
        return $data;
    }
}
