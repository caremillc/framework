<?php

declare(strict_types=1);

namespace Careminate\Mail;

use Careminate\Config\Contract\RepositoryInterface;
use Careminate\Mail\Contract\MailerInterface;
use Careminate\Mail\Exception\MailException;
use Careminate\Mail\Transport\ArrayTransport;
use Careminate\Mail\Transport\LogTransport;
use Careminate\Mail\Transport\SmtpTransport;
use Careminate\Security\Communication\DeliveryThrottle;
use Psr\Log\LoggerInterface;

final class MailManager
{
    /** @var array<string, MailerInterface> */
    private array $mailers = [];
    public function __construct(private readonly RepositoryInterface $config, private readonly LoggerInterface $logger, private readonly ?DeliveryThrottle $throttle = null)
    {
    }
    public function mailer(?string $name = null): MailerInterface
    {
        $name ??= $this->string('mail.default', 'log');
        if (preg_match('/\A[a-z][a-z0-9_-]{0,63}\z/', $name) !== 1) {
            throw new MailException('Invalid mailer name.');
        }
        if (isset($this->mailers[$name])) {
            return $this->mailers[$name];
        }
        $prefix = 'mail.mailers.'.$name.'.';
        $driver = $this->string($prefix.'driver', '');
        $transport = match ($driver) {
            'array' => new ArrayTransport(),
            'log' => new LogTransport($this->logger),
            'smtp' => new SmtpTransport($this->string($prefix.'host', ''), $this->port($prefix.'port'), $this->string($prefix.'username', ''), $this->string($prefix.'password', '')),
            default => throw new MailException('Unknown mail transport.'),
        };
        return $this->mailers[$name] = new Mailer($transport, $this->throttle, $this->sender());
    }
    public function builder(): MessageBuilder
    {
        return new MessageBuilder($this->sender());
    }
    private function sender(): Address
    {
        return new Address($this->string('mail.from.address', 'no-reply@example.invalid'), $this->string('mail.from.name', 'Careminate'));
    }
    private function string(string $key, string $default): string
    {
        $value = $this->config->get($key, $default);
        if (!is_string($value)) {
            throw new MailException('Invalid mail configuration.');
        }
        return $value;
    }
    private function port(string $key): int
    {
        $port = $this->config->get($key, 465);
        if (!is_int($port)) {
            throw new MailException('Invalid SMTP port.');
        }
        return $port;
    }
}
