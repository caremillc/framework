<?php

declare(strict_types=1);

namespace Careminate\Queue;

use Careminate\Queue\Contract\QueueStoreInterface;
use Psr\Log\LoggerInterface;

final readonly class Worker
{
    public function __construct(
        private QueueStoreInterface $store,
        private JobRunner $runner,
        private ?LoggerInterface $logger = null,
    ) {
    }

    /** Count-based batch cap, not a wall-clock execution timeout. */
    public function runBatch(int $limit = 100): int
    {
        if ($limit < 1 || $limit > 100) {
            throw new \InvalidArgumentException('Invalid queue batch limit.');
        }
        $count = 0;
        while ($count < $limit && $this->runOne()) {
            $count++;
        }
        return $count;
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
            // No raw payload, job exception, reservation token or stack trace.
            try {
                $this->logger?->warning('Queue job execution failed.');
            } catch (\Throwable) {
                // A failed log sink must not prevent release of the reservation.
            }
            $this->store->release($job, time());
            return true;
        }
        $this->store->complete($job);
        return true;
    }
}
