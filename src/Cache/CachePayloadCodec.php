<?php

declare(strict_types=1);

namespace Careminate\Cache;

use Careminate\Cache\Exception\CacheException;
use stdClass;

/** Data-only cache wire format. Never invokes PHP object serialization hooks. */
final class CachePayloadCodec
{
    private const PREFIX = 'c1:';
    private const MAX_BYTES = 1048576;
    private const MAX_NODES = 10000;
    private const MAX_DEPTH = 16;

    public static function encode(#[\SensitiveParameter] mixed $value): string
    {
        $nodes = 0;
        $bytes = 0;
        $encoded = self::encodeNode($value, 0, $nodes, $bytes);
        try {
            $payload = self::PREFIX . json_encode($encoded, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION, 64);
        } catch (\JsonException) {
            throw new CacheException('Invalid cache value.');
        }
        if (strlen($payload) > self::MAX_BYTES) {
            throw new CacheException('Cache payload exceeds limit.');
        }
        return $payload;
    }

    public static function decode(#[\SensitiveParameter] string $payload): mixed
    {
        if (strlen($payload) > self::MAX_BYTES || !str_starts_with($payload, self::PREFIX)) {
            throw new CacheException('Unsupported cache payload.');
        }
        try {
            $node = json_decode(substr($payload, strlen(self::PREFIX)), true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new CacheException('Invalid cache payload.');
        }
        $nodes = 0;
        return self::decodeNode($node, 0, $nodes);
    }

    private static function budget(int $depth, int &$nodes): void
    {
        if ($depth > self::MAX_DEPTH || ++$nodes > self::MAX_NODES) {
            throw new CacheException('Cache value exceeds structure limit.');
        }
    }

    /** @return list<mixed> */
    private static function encodeNode(#[\SensitiveParameter] mixed $value, int $depth, int &$nodes, int &$bytes): array
    {
        self::budget($depth, $nodes);
        if ($value === null) {
            return ['n'];
        }
        if (is_bool($value)) {
            return ['b', $value];
        }
        if (is_int($value)) {
            return ['i', $value];
        }
        if (is_float($value) && is_finite($value)) {
            return ['f', $value];
        }
        if (is_string($value)) {
            $bytes += strlen($value);
            if ($bytes > self::MAX_BYTES) {
                throw new CacheException('Cache value exceeds size limit.');
            }
            return ['s', base64_encode($value)];
        }

        if (is_array($value)) {
            $object = false;
            $source = $value;
        } elseif ($value instanceof stdClass && $value::class === stdClass::class) {
            $object = true;
            $source = get_object_vars($value);
        } else {
            throw new CacheException('Unsupported cache value type.');
        }
        $entries = [];
        foreach ($source as $key => $item) {
            if ($object && str_contains((string) $key, "\0")) {
                throw new CacheException('Invalid cache entry key.');
            }
            $entries[] = [
                self::encodeNode($object ? (string) $key : $key, $depth + 1, $nodes, $bytes),
                self::encodeNode($item, $depth + 1, $nodes, $bytes),
            ];
        }
        return [$object ? 'o' : 'a', $entries];
    }

    private static function decodeNode(#[\SensitiveParameter] mixed $node, int $depth, int &$nodes): mixed
    {
        self::budget($depth, $nodes);
        if (!is_array($node) || !array_is_list($node) || !is_string($node[0] ?? null)) {
            throw new CacheException('Invalid cache payload.');
        }
        if ($node === ['n']) {
            return null;
        }
        if (count($node) !== 2) {
            throw new CacheException('Invalid cache payload.');
        }
        [$tag, $value] = $node;
        if ($tag === 'b' && is_bool($value)
            || $tag === 'i' && is_int($value)
            || $tag === 'f' && is_float($value) && is_finite($value)) {
            return $value;
        }
        if ($tag === 's' && is_string($value)) {
            $decoded = base64_decode($value, true);
            if ($decoded !== false && base64_encode($decoded) === $value) {
                return $decoded;
            }
        }
        if (($tag === 'a' || $tag === 'o') && is_array($value) && array_is_list($value)) {
            $result = [];
            foreach ($value as $entry) {
                if (!is_array($entry) || !array_is_list($entry) || count($entry) !== 2) {
                    throw new CacheException('Invalid cache entry.');
                }
                $key = self::decodeNode($entry[0], $depth + 1, $nodes);
                if ((!is_int($key) && !is_string($key)) || ($tag === 'o' && !is_string($key))
                    || (is_string($key) && $tag === 'o' && str_contains($key, "\0"))
                    || array_key_exists($key, $result)) {
                    throw new CacheException('Invalid cache entry key.');
                }
                $result[$key] = self::decodeNode($entry[1], $depth + 1, $nodes);
            }
            return $tag === 'o' ? (object) $result : $result;
        }
        throw new CacheException('Invalid cache payload.');
    }
}
