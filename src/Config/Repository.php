<?php

declare(strict_types=1);

namespace Careminate\Config;

use Careminate\Config\Contract\RepositoryInterface;
use InvalidArgumentException;

final class Repository implements RepositoryInterface
{
    /**
     * @param array<string, mixed> $items
     */
    public function __construct(
        private array $items = []
    ) {
    }

    public function has(string $key): bool
    {
        $segments = $this->segments($key);

        $items = $this->items;

        foreach ($segments as $segment) {
            if (
                !is_array($items)
                || !array_key_exists($segment, $items)
            ) {
                return false;
            }

            $items = $items[$segment];
        }

        return true;
    }

    public function get(
        string $key,
        mixed $default = null
    ): mixed {
        $segments = $this->segments($key);

        $items = $this->items;

        foreach ($segments as $segment) {
            if (
                !is_array($items)
                || !array_key_exists($segment, $items)
            ) {
                return $default;
            }

            $items = $items[$segment];
        }

        return $items;
    }

    public function set(
        string $key,
        mixed $value
    ): void {
        $segments = $this->segments($key);

        $items = &$this->items;

        $last = array_pop($segments);

        foreach ($segments as $segment) {
            if (
                !array_key_exists($segment, $items)
                || !is_array($items[$segment])
            ) {
                $items[$segment] = [];
            }

            $items = &$items[$segment];
        }

        $items[$last] = $value;
    }

    public function forget(string $key): void
    {
        $segments = $this->segments($key);

        $items = &$this->items;

        $last = array_pop($segments);

        foreach ($segments as $segment) {
            if (
                !array_key_exists($segment, $items)
                || !is_array($items[$segment])
            ) {
                return;
            }

            $items = &$items[$segment];
        }

        unset($items[$last]);
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->items;
    }

    /**
     * @return non-empty-list<string>
     */
    private function segments(string $key): array
    {
        $segments = explode('.', $key);

        if (in_array('', $segments, true)) {
            throw new InvalidArgumentException(
                sprintf(
                    'Invalid configuration key "%s".',
                    $key
                )
            );
        }

        return $segments;
    }
}
