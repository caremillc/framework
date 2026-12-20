<?php

declare(strict_types=1);

namespace Careminate\Queue;

use Careminate\Queue\Exception\QueueException;

/** Symmetric bounded JSON validation at dispatch and execution. */
final class JobPayload
{
    private const MAX_BYTES = 65536;
    private const MAX_NODES = 4096;
    private const MAX_DEPTH = 24;

    /** @param array<array-key, mixed> $payload */
    public static function encode(#[\SensitiveParameter] array $payload): string
    {
        $validated = self::validateRoot($payload);
        try {
            $json = json_encode($validated, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION, 32);
        } catch (\JsonException) {
            throw new QueueException('Invalid job payload.');
        }
        if (strlen($json) > self::MAX_BYTES) {
            throw new QueueException('Job payload exceeds limit.');
        }
        return $json;
    }

    /** @return array<string, mixed> */
    public static function decode(#[\SensitiveParameter] string $json): array
    {
        if (strlen($json) > self::MAX_BYTES) {
            throw new QueueException('Job payload exceeds limit.');
        }
        try {
            $decoded = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new QueueException('Invalid job payload.');
        }
        if (!is_array($decoded)) {
            throw new QueueException('Invalid job payload.');
        }
        return self::validateRoot($decoded);
    }

    /**
     * @param array<array-key, mixed> $payload
     * @return array<string, mixed>
     */
    private static function validateRoot(#[\SensitiveParameter] array $payload): array
    {
        $result = [];
        $nodes = 0;
        $bytes = 0;
        foreach ($payload as $key => $value) {
            if (!is_string($key)) {
                throw new QueueException('Invalid job payload key.');
            }
            self::validateKey($key, $bytes);
            self::validate($value, 1, $nodes, $bytes);
            $result[$key] = $value;
        }
        return $result;
    }

    private static function validateKey(string $key, int &$bytes): void
    {
        if ($key === '' || strlen($key) > 128 || str_contains($key, "\0")) {
            throw new QueueException('Invalid job payload key.');
        }
        $bytes += strlen($key);
        if ($bytes > self::MAX_BYTES) {
            throw new QueueException('Job payload exceeds limit.');
        }
    }

    private static function validate(#[\SensitiveParameter] mixed $value, int $depth, int &$nodes, int &$bytes): void
    {
        if ($depth > self::MAX_DEPTH || ++$nodes > self::MAX_NODES) {
            throw new QueueException('Job payload structure exceeds limit.');
        }
        if (is_array($value)) {
            foreach ($value as $key => $item) {
                if (is_string($key)) {
                    self::validateKey($key, $bytes);
                }
                self::validate($item, $depth + 1, $nodes, $bytes);
            }
            return;
        }
        if (is_string($value)) {
            $bytes += strlen($value);
            if ($bytes > self::MAX_BYTES) {
                throw new QueueException('Job payload exceeds limit.');
            }
            return;
        }
        if ($value !== null && !is_bool($value) && !is_int($value) && !(is_float($value) && is_finite($value))) {
            throw new QueueException('Job payload must contain JSON values.');
        }
    }
}
