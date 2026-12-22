<?php

declare(strict_types=1);

namespace Careminate\Notification\Queue;

use Careminate\Notification\Notification;
use Careminate\Notification\NotificationManager;
use Careminate\Notification\Recipient;
use Careminate\Queue\Contract\QueueInterface;

final readonly class QueuedNotifier
{
    public function __construct(private QueueInterface $queue, private NotificationManager $manager)
    {
    }
    /**
     * @param list<string> $channels
     *
     * @return array<string, string>
     */
    public function dispatch(Recipient $recipient, Notification $notification, array $channels, int $delay = 0): array
    {
        $result = [];
        foreach ($this->manager->resolve($channels) as $name => $channel) {
            $result[$name] = $this->queue->dispatch('notification.send', ['recipient' => $recipient->identifier(),'id' => $notification->identifier(),'subject' => $notification->subject(),'body' => $notification->body(),'channel' => $name], $delay);
        }
        return $result;
    }
}
