<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Session;

use Careminate\Session\Contract\SessionStoreInterface;

final class MemoryStore implements SessionStoreInterface
{
    /** @var array<string, mixed> */ public array $data = [];
    public int $rotations = 0;
    public function start(): array
    {
        return $this->data;
    }
    public function regenerate(): void
    {
        $this->rotations++;
        $this->data = [];
    }
    public function commit(array $data): void
    {
        $this->data = $data;
    }
    public function abort(): void
    {
    }
}
