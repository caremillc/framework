<?php

declare(strict_types=1);

namespace Careminate\Mail\Queue;

use Careminate\Mail\Address;
use Careminate\Mail\Contract\MailerInterface;
use Careminate\Mail\Exception\MailException;
use Careminate\Mail\Message;
use Careminate\Queue\Contract\JobInterface;

final readonly class SendMailJob implements JobInterface
{
    public function __construct(private MailerInterface $mailer)
    {
    }
    /** @param array<string,mixed> $payload */
    public function handle(#[\SensitiveParameter] array $payload): void
    {
        if (count($payload) !== 5 || array_diff(['from', 'to', 'subject', 'text', 'html'], array_keys($payload)) !== []) {
            throw new MailException('Invalid queued mail payload.');
        }
        $to = $payload['to'] ?? null;
        $subject = $payload['subject'] ?? null;
        $text = $payload['text'] ?? null;
        $html = $payload['html'] ?? null;
        if (!is_array($to) || !array_is_list($to) || $to === [] || count($to) > 50 || !is_string($subject)
            || ($text !== null && !is_string($text)) || ($html !== null && !is_string($html))) {
            throw new MailException('Invalid queued mail payload.');
        }
        $recipients = array_map(self::address(...), $to);
        $this->mailer->send(new Message(self::address($payload['from'] ?? null), $recipients, $subject, $text, $html));
    }
    private static function address(mixed $data): Address
    {
        if (!is_array($data) || count($data) !== 2 || !is_string($data['email'] ?? null) || !is_string($data['name'] ?? null)) {
            throw new MailException('Invalid queued mail address.');
        }
        return new Address($data['email'], $data['name']);
    }
}
