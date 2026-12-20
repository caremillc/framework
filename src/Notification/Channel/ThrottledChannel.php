<?php

declare(strict_types=1);

namespace Careminate\Notification\Channel;

use Careminate\Notification\Contract\ChannelInterface;
use Careminate\Notification\Exception\NotificationException;
use Careminate\Notification\Notification;
use Careminate\Notification\Recipient;
use Careminate\Security\Communication\DeliveryThrottle;

final readonly class ThrottledChannel implements ChannelInterface
{
    public function __construct(
        private ChannelInterface $channel,
        private DeliveryThrottle $throttle,
    ) {
    }

    public function send(Recipient $recipient, #[\SensitiveParameter] Notification $notification): void
    {
        if (!$this->throttle->allow('notification', $recipient->identifier())) {
            throw new NotificationException('Notification delivery limit exceeded or unavailable.');
        }

        try {
            $this->channel->send($recipient, $notification);
        } catch (\Throwable) {
            throw new NotificationException('Notification delivery failed.');
        }
    }
}
