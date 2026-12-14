<?php

declare(strict_types=1);

namespace Careminate\Authentication\Contract;

use Careminate\Authentication\CredentialRecord;

interface UserProviderInterface
{
    public function retrieveByLogin(string $login): ?CredentialRecord;
}
