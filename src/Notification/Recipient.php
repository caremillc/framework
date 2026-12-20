<?php

declare(strict_types=1);

namespace Careminate\Notification;

use Careminate\Mail\Address;
use Careminate\Notification\Contract\NotifiableInterface;
use Careminate\Notification\Exception\NotificationException;

final readonly class Recipient implements NotifiableInterface
{
    public function __construct(private string $id, private ?Address $address = null)
    {
        if (preg_match('/\A[a-z0-9][a-z0-9._:-]{0,127}\z/', $id) !== 1) {
            throw new NotificationException('Invalid recipient identifier.');
        }
    }
    public function identifier(): string
    {
        return $this->id;
    }
    public function email(): ?Address
    {
        return $this->address;
    }
}
