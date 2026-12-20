<?php

declare(strict_types=1);

namespace Careminate\Security\Logging;

enum SecurityEvent: string
{
    case UnhandledException = 'Unhandled application exception.';
    case InvalidCookie = 'Invalid encrypted cookie.';
    case AuthenticationRejected = 'Authentication rejected.';
    case KeyConfigurationRejected = 'Encryption configuration rejected.';
}
