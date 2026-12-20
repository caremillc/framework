<?php

declare(strict_types=1);

namespace Careminate\Notification\Channel;

use Careminate\Notification\Contract\ChannelInterface;
use Careminate\Notification\Exception\NotificationException;
use Careminate\Notification\Notification;
use Careminate\Notification\Recipient;

final class ArrayChannel implements ChannelInterface
{
    /** @var list<array{recipient:Recipient,notification:Notification}> */
    private array $messages = [];
    public function send(Recipient $recipient, Notification $notification): void
    {
        if (count($this->messages) >= 100) {
            throw new NotificationException('Test channel capacity exceeded.');
        }
        $this->messages[] = ['recipient' => $recipient,'notification' => $notification];
    }
    /** @return list<array{recipient:Recipient,notification:Notification}> */
    public function messages(): array
    {
        return $this->messages;
    }
    public function clear(): void
    {
        $this->messages = [];
    }
}
