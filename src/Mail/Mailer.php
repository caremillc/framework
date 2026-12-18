<?php

declare(strict_types=1);

namespace Careminate\Mail;

use Careminate\Mail\Contract\MailerInterface;
use Careminate\Mail\Contract\TransportInterface;

final readonly class Mailer implements MailerInterface
{
    public function __construct(private TransportInterface $transport)
    {
    }
    public function send(Message $message): void
    {
        $this->transport->send($message);
    }
}
