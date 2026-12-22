<?php

declare(strict_types=1);

namespace Careminate\Notification;

use Careminate\Notification\Contract\NotifiableInterface;
use Careminate\Notification\Contract\NotificationDispatcherInterface;
use Careminate\Notification\Contract\NotificationInterface;

final readonly class NotificationDispatcher implements NotificationDispatcherInterface
{
    public function __construct(private NotificationManager $manager)
    {
    }
    /**
     * @param list<string> $channels
     *
     * @return array<string, DeliveryResult>
     */
    public function send(NotifiableInterface $recipient, NotificationInterface $notification, array $channels): array
    {
        $recipient = new Recipient($recipient->identifier(), $recipient->email());
        $notification = new Notification($notification->subject(), $notification->body(), $notification->identifier());
        $result = [];
        foreach ($this->manager->resolve($channels) as $name => $channel) {
            try {
                $channel->send($recipient, $notification);
                $result[$name] = new DeliveryResult(true);
            } catch (\Throwable) {
                $result[$name] = new DeliveryResult(false);
            }
        }
        return $result;
    }
}
