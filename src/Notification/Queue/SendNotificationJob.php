<?php

declare(strict_types=1);

namespace Careminate\Notification\Queue;

use Careminate\Notification\Contract\RecipientResolverInterface;
use Careminate\Notification\Exception\NotificationException;
use Careminate\Notification\Notification;
use Careminate\Notification\NotificationManager;
use Careminate\Notification\Recipient;
use Careminate\Queue\Contract\JobInterface;

final readonly class SendNotificationJob implements JobInterface
{
    public function __construct(private RecipientResolverInterface $recipients, private NotificationManager $manager)
    {
    }
    /** @param array<string,mixed> $payload */
    public function handle(#[\SensitiveParameter] array $payload): void
    {
        if (count($payload) !== 5 || array_diff(['recipient', 'id', 'subject', 'body', 'channel'], array_keys($payload)) !== []) {
            throw new NotificationException('Invalid notification payload.');
        }
        $id = (new Recipient(self::field($payload, 'recipient')))->identifier();
        $notification = new Notification(self::field($payload, 'subject'), self::field($payload, 'body'), self::field($payload, 'id'));
        $channel = $this->manager->channel(self::field($payload, 'channel'));
        $recipient = $this->recipients->resolve($id);
        if ($recipient === null || $recipient->identifier() !== $id) {
            throw new NotificationException('Notification recipient unavailable.');
        }
        $channel->send($recipient, $notification);
    }
    /** @param array<string,mixed> $payload */
    private static function field(array $payload, string $key): string
    {
        $value = $payload[$key] ?? null;
        if (!is_string($value)) {
            throw new NotificationException('Invalid notification payload.');
        }
        return $value;
    }
}
