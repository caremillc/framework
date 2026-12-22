<?php

declare(strict_types=1);

namespace Careminate\Mail;

use Careminate\Mail\Exception\MailException;

final readonly class Address
{
    public function __construct(public string $email, public string $name = '')
    {
        if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || preg_match('/[\x00-\x1f\x7f]/', $email.$name) === 1 || strlen($name) > 200
            || preg_match('//u', $name) !== 1 || preg_match('/[\p{Cc}\p{Zl}\p{Zp}]/u', $name) !== 0) {
            throw new MailException('Invalid mail address.');
        }
    }
}
