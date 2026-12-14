<?php

declare(strict_types=1);

namespace Careminate\Cache\Exception;

final class InvalidCacheKeyException extends \InvalidArgumentException implements \Psr\SimpleCache\InvalidArgumentException
{
}
