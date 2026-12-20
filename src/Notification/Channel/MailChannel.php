<?php

declare(strict_types=1);

namespace Careminate\Notification\Channel;

use Careminate\Mail\MailManager;
use Careminate\Notification\Contract\ChannelInterface;
use Careminate\Notification\Exception\NotificationException;
use Careminate\Notification\Notification;
use Careminate\Notification\Recipient;

final readonly class MailChannel implements ChannelInterface
{
    public function __construct(private MailManager $mail)
    {
    }
    public function send(Recipient $recipient, Notification $notification): void
    {
        $address = $recipient->email() ?? throw new NotificationException('Recipient email unavailable.');
        $message = $this->mail->builder()->to($address)->subject($notification->subject())->text($notification->body())->build();
        $this->mail->mailer()->send($message);
    }
}
