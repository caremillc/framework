<?php

declare(strict_types=1);

namespace Careminate\Notification\Channel;

use Careminate\Notification\Contract\ChannelInterface;
use Careminate\Notification\Notification;
use Careminate\Notification\NotificationRepository;
use Careminate\Notification\Recipient;

final readonly class DatabaseChannel implements ChannelInterface
{
    public function __construct(private NotificationRepository $repository)
    {
    }
    public function send(Recipient $recipient, Notification $notification): void
    {
        $this->repository->store($recipient, $notification);
    }
}
