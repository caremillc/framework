<?php

declare(strict_types=1);

namespace Careminate\Queue;

use Careminate\Queue\Exception\QueueException;

final readonly class JobEnvelope
{
    public function __construct(public string $id, public string $name, public string $json, public int $attempts, public RetryPolicy $policy, public string $token = '')
    {
    }
    /** @return array<string, mixed> */
    public function payload(): array
    {
        $data = json_decode($this->json, true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new QueueException('Invalid job payload.');
        }
        $result = [];
        foreach ($data as $key => $value) {
            if (!is_string($key)) {
                throw new QueueException('Invalid job payload key.');
            }
            $result[$key] = $value;
        }
        return $result;
    }
}
