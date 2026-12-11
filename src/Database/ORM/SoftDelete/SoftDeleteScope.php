<?php

declare(strict_types=1);

namespace Careminate\Database\ORM\SoftDelete;

use Careminate\Database\ORM\ModelMetadata;
use Careminate\Database\ORM\Scope\Contract\ScopeInterface;
use Careminate\Database\Query\Contract\BuilderInterface;

final readonly class SoftDeleteScope implements ScopeInterface
{
    public function __construct(
        private SoftDeleteMode $mode =
            SoftDeleteMode::WithoutTrashed
    ) {
    }

    public function apply(
        BuilderInterface $query,
        ModelMetadata $metadata
    ): void {
        if (!$metadata->softDeletes) {
            return;
        }

        switch ($this->mode) {
            case SoftDeleteMode::WithoutTrashed:
                $query->whereNull(
                    $metadata->deletedAt
                );

                break;

            case SoftDeleteMode::OnlyTrashed:
                $query->whereNotNull(
                    $metadata->deletedAt
                );

                break;

            case SoftDeleteMode::WithTrashed:
                break;
        }
    }
}
