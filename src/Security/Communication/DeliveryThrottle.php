<?php

declare(strict_types=1);

namespace Careminate\Security\Communication;

use Careminate\RateLimiting\Contract\RateLimiterInterface;
use Careminate\RateLimiting\RateLimit;

/** Counts attempts, not successful deliveries. No recipient data is stored as a key. */
final readonly class DeliveryThrottle
{
    public function __construct(
        private RateLimiterInterface $limiter,
        private RateLimit $global = new RateLimit(100, 60),
        private RateLimit $recipient = new RateLimit(10, 60),
    ) {
    }

    public function allow(string $scope, string $recipient): bool
    {
        try {
            if (!$this->limiter->consume('communication:'.$scope.':global', $this->global)->allowed) {
                return false;
            }

            return $this->limiter->consume(
                'communication:'.$scope.':recipient:'.hash('sha256', $recipient),
                $this->recipient,
            )->allowed;
        } catch (\Throwable) {
            return false;
        }
    }
}
