<?php

declare(strict_types=1);

namespace Careminate\Environment;

use Careminate\Environment\Contract\RepositoryInterface;
use InvalidArgumentException;

final class Repository implements RepositoryInterface
{
    /**
     * @param array<string, string|null> $values
     */
    public function __construct(
        private readonly array $values = []
    ) {
    }

    public function has(string $key): bool
    {
        $this->validateKey($key);

        return isset($this->values[$key]);
    }

    public function get(
        string $key,
        ?string $default = null
    ): ?string {
        $this->validateKey($key);

        return $this->values[$key] ?? $default;
    }

    public function boolean(
        string $key,
        bool $default = false
    ): bool {
        $value = $this->get($key);

        if ($value === null) {
            return $default;
        }

        $result = filter_var(
            $value,
            FILTER_VALIDATE_BOOLEAN,
            FILTER_NULL_ON_FAILURE
        );

        if ($result === null) {
            throw new InvalidArgumentException(
                sprintf(
                    'Environment variable "%s" must contain a boolean value.',
                    $key
                )
            );
        }

        return $result;
    }

    public function integer(
        string $key,
        int $default = 0
    ): int {
        $value = $this->get($key);

        if ($value === null) {
            return $default;
        }

        $result = filter_var(
            $value,
            FILTER_VALIDATE_INT
        );

        if ($result === false) {
            throw new InvalidArgumentException(
                sprintf(
                    'Environment variable "%s" must contain an integer value.',
                    $key
                )
            );
        }

        return $result;
    }

    private function validateKey(string $key): void
    {
        if (preg_match(
            '/^[a-zA-Z_][a-zA-Z0-9_]*$/D',
            $key
        ) !== 1) {
            throw new InvalidArgumentException(
                'Invalid environment variable name.'
            );
        }
    }
}
