<?php

declare(strict_types=1);

namespace Careminate\Queue;

use Careminate\Queue\Contract\QueueStoreInterface;

final readonly class Worker
{
    public function __construct(private QueueStoreInterface $store, private JobRunner $runner)
    {
    }
    public function runOne(): bool
    {
        $job = $this->store->reserve(time());
        if ($job === null) {
            return false;
        }
        try {
            $this->runner->run($job);
        } catch (\Throwable) {
            $this->store->release($job, time());
            return true;
        }
        $this->store->complete($job);
        return true;
    }
}
