<?php

declare(strict_types=1);

namespace Careminate\Mail\Queue;

use Careminate\Mail\Address;
use Careminate\Mail\Exception\MailException;
use Careminate\Mail\Message;
use Careminate\Queue\Contract\QueueInterface;

final readonly class QueuedMailer
{
    public function __construct(private QueueInterface $queue)
    {
    }
    public function dispatch(#[\SensitiveParameter] Message $message, int $delay = 0): string
    {
        if ($message->attachments !== []) {
            throw new MailException('Queued attachments are unsupported.');
        }
        $encode = static fn (Address $a): array => ['email' => $a->email, 'name' => $a->name];
        $payload = ['from' => $encode($message->from), 'to' => array_map($encode, $message->to), 'subject' => $message->subject, 'text' => $message->text, 'html' => $message->html];
        \Careminate\Queue\JobPayload::encode($payload);
        return $this->queue->dispatch('mail.send', $payload, $delay);
    }
}
