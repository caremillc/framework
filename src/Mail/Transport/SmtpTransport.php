<?php

declare(strict_types=1);

namespace Careminate\Mail\Transport;

use Careminate\Mail\Contract\TransportInterface;
use Careminate\Mail\Exception\MailException;
use Careminate\Mail\Message;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mime\Address as MimeAddress;
use Symfony\Component\Mime\Email;

final readonly class SmtpTransport implements TransportInterface
{
    private EsmtpTransport $transport;
    public function __construct(string $host, int $port, string $username, #[\SensitiveParameter] string $password)
    {
        if (preg_match('/\A[A-Za-z0-9.-]{1,253}\z/', $host) !== 1 || $port < 1 || $port > 65535) {
            throw new MailException('Invalid SMTP configuration.');
        }
        // Implicit TLS only; never negotiate a plaintext connection.
        $this->transport = new EsmtpTransport($host, $port, true);
        $this->transport->setRequireTls(true);
        $this->transport->setUsername($username);
        $this->transport->setPassword($password);
    }
    public function send(Message $message): void
    {
        try {
            $email = (new Email())->from(new MimeAddress($message->from->email, $message->from->name))->subject($message->subject);
            foreach ($message->to as $recipient) {
                $email->addTo(new MimeAddress($recipient->email, $recipient->name));
            }
            if ($message->text !== null) {
                $email->text($message->text);
            }
            if ($message->html !== null) {
                $email->html($message->html);
            }
            foreach ($message->attachments as $attachment) {
                $email->attach($attachment->contents, $attachment->name, 'application/octet-stream');
            }
            $this->transport->send($email);
        } catch (\Throwable) {
            // Do not chain transport exceptions containing credentials or message data.
            throw new MailException('SMTP delivery failed.');
        }
    }
}
