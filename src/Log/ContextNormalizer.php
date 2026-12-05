<?php

declare(strict_types=1);

namespace Careminate\Log;

use Throwable;

final class ContextNormalizer
{
    private const int MAX_DEPTH = 5;

    private const int MAX_ITEMS = 100;

    private const int MAX_STRING_BYTES = 8192;

    /**
     * @var list<string>
     */
    private const array SENSITIVE_KEYS = [
        'password',
        'passwd',
        'passphrase',
        'secret',
        'clientsecret',
        'apikey',
        'accesstoken',
        'refreshtoken',
        'token',
        'authorization',
        'proxyauthorization',
        'cookie',
        'setcookie',
        'privatekey',
        'creditcard',
        'cardnumber',
        'cvv',
        'cvc',
        'sessionid',
    ];

    /**
     * @param array<array-key, mixed> $context
     * @return array<array-key, mixed>
     */
    public function normalize(array $context): array
    {
        return $this->normalizeArray($context, 0);
    }

    /**
     * @param array<array-key, mixed> $values
     * @return array<array-key, mixed>
     */
    private function normalizeArray(
        array $values,
        int $depth
    ): array {
        if ($depth >= self::MAX_DEPTH) {
            return ['[MAX_DEPTH]'];
        }

        $normalized = [];
        $count = 0;

        foreach ($values as $key => $value) {
            if ($count >= self::MAX_ITEMS) {
                $normalized[] = '[TRUNCATED]';

                break;
            }

            ++$count;

            $normalized[$key] = $this->isSensitive($key)
                ? '[REDACTED]'
                : $this->normalizeValue(
                    $value,
                    $depth + 1
                );
        }

        return $normalized;
    }

    private function normalizeValue(
        mixed $value,
        int $depth
    ): mixed {
        if ($value === null || is_bool($value)) {
            return $value;
        }

        if (is_int($value)) {
            return $value;
        }

        if (is_float($value)) {
            return is_finite($value)
                ? $value
                : '[NON_FINITE_FLOAT]';
        }

        if (is_string($value)) {
            return $this->truncate($value);
        }

        if (is_array($value)) {
            return $this->normalizeArray(
                $value,
                $depth
            );
        }

        if ($value instanceof Throwable) {
            return [
                'class' => $value::class,
                'code' => $value->getCode(),
            ];
        }

        if (is_object($value)) {
            return [
                'class' => $value::class,
            ];
        }

        if (is_resource($value)) {
            return sprintf(
                '[RESOURCE:%s]',
                get_resource_type($value)
            );
        }

        return sprintf(
            '[%s]',
            get_debug_type($value)
        );
    }

    private function isSensitive(
        int|string $key
    ): bool {
        if (!is_string($key)) {
            return false;
        }

        $key = str_replace(
            ['_', '-', '.', ' '],
            '',
            strtolower($key)
        );

        return in_array(
            $key,
            self::SENSITIVE_KEYS,
            true
        );
    }

    private function truncate(string $value): string
    {
        if (strlen($value) <= self::MAX_STRING_BYTES) {
            return $value;
        }

        return substr(
            $value,
            0,
            self::MAX_STRING_BYTES
        ) . '[TRUNCATED]';
    }
}
