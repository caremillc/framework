<?php

declare(strict_types=1);

namespace Careminate\Mail;

use Careminate\Mail\Contract\MailerInterface;
use Careminate\Mail\Contract\TransportInterface;
use Careminate\Mail\Exception\MailException;
use Careminate\Security\Communication\DeliveryThrottle;

final readonly class Mailer implements MailerInterface
{
    public function __construct(
        private TransportInterface $transport,
        private ?DeliveryThrottle $throttle = null,
        private ?Address $sender = null,
    ) {
    }

    public function send(#[\SensitiveParameter] Message $message): void
    {
        if ($this->sender !== null && ($message->from->email !== $this->sender->email
            || $message->from->name !== $this->sender->name)) {
            throw new MailException('Mail sender is not authorized.');
        }

        if ($this->throttle !== null) {
            foreach ($message->to as $recipient) {
                if (!$this->throttle->allow('mail', strtolower($recipient->email))) {
                    throw new MailException('Mail delivery limit exceeded or unavailable.');
                }
            }
        }

        try {
            $this->transport->send($message);
        } catch (\Throwable) {
            throw new MailException('Mail delivery failed.');
        }
    }
}
