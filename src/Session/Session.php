<?php

declare(strict_types=1);

namespace Careminate\Session;

use Careminate\Session\Contract\SessionInterface;
use Careminate\Session\Contract\SessionStoreInterface;
use Careminate\Session\Exception\SessionException;

final class Session implements SessionInterface
{
    /** @var array<string, mixed> */ private array $values = [];
    /** @var array<string, mixed> */ private array $incoming = [];
    /** @var array<string, mixed> */ private array $outgoing = [];
    private bool $open = true;
    private int $created;
    /** @param array<string, mixed> $data */
    public function __construct(private readonly SessionStoreInterface $store, array $data, private readonly int $now, SessionOptions $options)
    {
        $created = $data['created'] ?? null;
        $last = $data['last'] ?? null;
        $this->created = $now;
        if (is_int($created) && is_int($last) && $created <= $last && $last <= $now && $now - $last < $options->idleSeconds && $now - $created < $options->absoluteSeconds) {
            $this->created = $created;
            $this->values = self::stringKeys($data['values'] ?? null);
            $this->incoming = self::stringKeys($data['flash'] ?? null);
        } elseif ($data !== []) {
            $this->store->regenerate();
        }
    }
    /** @return array<string, mixed> */
    private static function stringKeys(mixed $data): array
    {
        $result = [];
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                if (is_string($key)) {
                    $result[$key] = $value;
                }
            }
        } return $result;
    }
    private function check(): void
    {
        if (!$this->open) {
            throw new SessionException('Session closed.');
        }
    }
    public function get(string $key, mixed $default = null): mixed
    {
        $this->check();
        foreach ([$this->outgoing, $this->values, $this->incoming] as $values) {
            if (array_key_exists($key, $values)) {
                return $values[$key];
            }
        }
        return $default;
    }
    public function put(string $key, mixed $value): void
    {
        $this->check();
        $this->forget($key);
        $this->values[$key] = $value;
    }
    public function forget(string $key): void
    {
        $this->check();
        unset($this->values[$key], $this->incoming[$key], $this->outgoing[$key]);
    }
    public function flash(string $key, mixed $value): void
    {
        $this->check();
        $this->forget($key);
        $this->outgoing[$key] = $value;
    }
    public function regenerate(): void
    {
        $this->check();
        $this->store->regenerate();
    }
    public function invalidate(): void
    {
        $this->regenerate();
        $this->values = $this->incoming = $this->outgoing = [];
        $this->created = $this->now;
    }
    public function save(): void
    {
        $this->check();
        $this->store->commit(['created' => $this->created, 'last' => $this->now, 'values' => $this->values, 'flash' => $this->outgoing]);
        $this->open = false;
    }
    public function abort(): void
    {
        if ($this->open) {
            $this->store->abort();
            $this->open = false;
        }
    }
}
