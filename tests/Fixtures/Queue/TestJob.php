<?php

declare(strict_types=1);

namespace Careminate\Tests\Fixtures\Queue;

use Careminate\Queue\Contract\JobInterface;

final class TestJob implements JobInterface
{
    /** @var array<string, mixed> */
    public array $payload = [];
    /** @param array<string, mixed> $payload */
    public function handle(array $payload): void
    {
        $this->payload = $payload;
    }
}
