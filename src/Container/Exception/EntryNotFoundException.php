<?php

declare(strict_types=1);

namespace Careminate\Container\Exception;

use Psr\Container\NotFoundExceptionInterface;

final class EntryNotFoundException extends ContainerException implements NotFoundExceptionInterface
{
}
