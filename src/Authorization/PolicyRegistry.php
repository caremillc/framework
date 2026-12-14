<?php

declare(strict_types=1);

namespace Careminate\Authorization;

use Careminate\Authorization\Contract\PolicyInterface;

final class PolicyRegistry
{
    /** @var array<class-string, PolicyInterface> */
    private array $policies = [];
    /** @param class-string $resource */
    public function register(string $resource, PolicyInterface $policy): void
    {
        if (isset($this->policies[$resource])) {
            throw new \LogicException('Duplicate resource policy.');
        }
        $this->policies[$resource] = $policy;
    }
    public function resolve(object $resource): ?PolicyInterface
    {
        return $this->policies[$resource::class] ?? null;
    }
}
