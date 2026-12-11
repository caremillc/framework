<?php

declare(strict_types=1);

namespace Careminate\Database\ORM\Scope\Contract;

use Careminate\Database\ORM\ModelMetadata;
use Careminate\Database\Query\Contract\BuilderInterface;

interface ScopeInterface
{
    public function apply(
        BuilderInterface $query,
        ModelMetadata $metadata
    ): void;
}
