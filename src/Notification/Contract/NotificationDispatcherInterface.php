<?php

declare(strict_types=1);

namespace Careminate\Notification\Contract;

use Careminate\Notification\DeliveryResult;

interface NotificationDispatcherInterface
{
    /**
     * @param list<string> $channels
     *
     * @return array<string, DeliveryResult>
     */
    public function send(
        NotifiableInterface $recipient,
        NotificationInterface $notification,
        array $channels
    ): array;
}
