<?php

declare(strict_types=1);

namespace Careminate\Database\ORM\Scope;

use Careminate\Database\ORM\Model;
use Careminate\Database\ORM\Scope\Contract\ScopeInterface;
use Careminate\Database\Schema\Identifier;

final class ScopeRegistry
{
    /**
     * @var array<class-string<Model>,
     *     array<string, ScopeInterface>>
     */
    private array $local = [];

    /**
     * @var array<class-string<Model>,
     *     array<string, ScopeInterface>>
     */
    private array $global = [];

    /**
     * @param class-string<Model> $model
     */
    public function register(
        string $model,
        string $name,
        ScopeInterface $scope,
        bool $global = false
    ): void {
        Identifier::validate($name);

        if ($global) {
            if (isset($this->global[$model][$name])) {
                throw new ScopeException(
                    'Duplicate global model scope: ' . $name
                );
            }

            $this->global[$model][$name] = $scope;

            return;
        }

        if (isset($this->local[$model][$name])) {
            throw new ScopeException(
                'Duplicate local model scope: ' . $name
            );
        }

        $this->local[$model][$name] = $scope;
    }

    /**
     * @param class-string<Model> $model
     */
    public function local(
        string $model,
        string $name
    ): ScopeInterface {
        return $this->local[$model][$name]
            ?? throw new ScopeException(
                'Unknown local model scope: ' . $name
            );
    }

    /**
     * @param class-string<Model> $model
     *
     * @return array<string, ScopeInterface>
     */
    public function globals(string $model): array
    {
        return $this->global[$model] ?? [];
    }
}
