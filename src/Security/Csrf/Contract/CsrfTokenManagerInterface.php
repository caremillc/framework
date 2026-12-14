<?php

declare(strict_types=1);

namespace Careminate\Security\Csrf\Contract;

use Careminate\Session\Contract\SessionInterface;

interface CsrfTokenManagerInterface
{
    public function token(SessionInterface $session): string;
    public function regenerate(SessionInterface $session): string;
    public function verify(SessionInterface $session, #[\SensitiveParameter] mixed $candidate): bool;
}
